<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Models\Website;
use App\Services\PublicPageReader;
use App\Services\SiteComposer;
use App\Services\SourceDesk;
use App\Services\StudioAi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class StudioController extends Controller
{
    public function index(Request $request)
    {
        $websites = Website::where('user_id', $request->user()->id)
            ->select(['id', 'slug', 'label', 'city', 'published_at', 'draft', 'updated_at'])
            ->latest('updated_at')->paginate(12);

        return view('studio.index', compact('websites'));
    }

    public function create(Request $request)
    {
        $data = $request->validate(['name' => 'nullable|string|max:120', 'city' => 'nullable|string|max:120']);
        $label = $data['name'] ?? 'Untitled business';
        $site = Website::create([
            'user_id' => $request->user()->id, 'label' => $label, 'city' => $data['city'] ?? null,
            'slug' => (Str::slug($label) ?: 'business').'-'.Str::lower(Str::random(10)),
        ]);

        return $this->go($site, 'sources');
    }

    public function show(Request $request, Website $website)
    {
        $this->owner($request, $website);
        $sources = $website->sources()->select([
            'id', 'website_id', 'kind', 'label', 'url', 'status', 'message', 'body', 'mime', 'suggestions', 'selected',
        ])->orderBy('id')->get();
        $selected = $sources->where('selected', true);
        $suggestions = $selected->flatMap(fn (Source $source) => collect($source->suggestions ?? [])->map(
            fn ($item, $index) => $item + ['source' => $source, 'token' => "{$source->id}:{$index}"],
        ))->groupBy('field');
        $tab = $request->query('tab', 'sources');
        if (! is_string($tab) || ! in_array($tab, ['sources', 'facts', 'editor'], true)) {
            $tab = 'sources';
        }

        return view('studio.show', compact('website', 'sources', 'selected', 'suggestions', 'tab'));
    }

    public function addSources(Request $request, Website $website, SourceDesk $desk)
    {
        $this->owner($request, $website);
        $data = $request->validate([
            'links' => 'nullable|string|max:2500',
            'listing' => 'nullable|string|max:500',
            'note' => 'nullable|string|max:10000',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:3072|mimes:pdf,jpg,jpeg,png,webp,csv,txt,tsv',
        ]);

        $links = array_values(array_unique(preg_split('/\s+/u', trim($data['links'] ?? ''), -1, PREG_SPLIT_NO_EMPTY)));
        $listing = $data['listing'] ?? null;
        $files = $request->file('files', []);
        $note = $data['note'] ?? null;
        $newCount = count($links) + count($files) + (int) filled($note) + (int) filled($listing);
        if (! $newCount || count($links) > 3 || $website->sources()->count() + $newCount > 40) {
            throw ValidationException::withMessages(['links' => 'Add at least one input, up to three links at a time and forty sources per website.']);
        }
        foreach (array_merge($links, $listing ? [$listing] : []) as $link) {
            if (strlen($link) > 500 || ! PublicPageReader::link($link)) {
                throw ValidationException::withMessages(['links' => 'Each link must be a public HTTP or HTTPS URL of at most 500 characters.']);
            }
        }

        if ($note) {
            $website->sources()->create(['kind' => 'note', 'label' => 'Owner note', 'status' => 'ready', 'body' => $note]);
        }
        foreach ($files as $file) {
            $desk->upload($website, $file);
        }
        if ($listing) {
            $desk->link($website, $listing, 'listing');
        }
        foreach ($links as $link) {
            $desk->link($website, $link);
        }

        return $this->go($website, 'sources', 'Sources added. Select the ones that belong to this business.');
    }

    public function search(Request $request, Website $website, SourceDesk $desk)
    {
        $this->owner($request, $website);
        $data = $request->validate(['query' => 'required|string|min:3|max:250']);
        if ($website->sources()->count() > 34) {
            return $this->go($website, 'sources')->withErrors(['query' => 'This project has reached its web search source limit.']);
        }
        try {
            $count = $desk->search($website, $data['query']);
        } catch (Throwable) {
            return $this->go($website, 'sources')->withErrors(['query' => config('studio.brave_key')
                ? 'Search could not run. Retry or add an official link.'
                : 'Set BRAVE_SEARCH_API_KEY to enable live search, or add public links and notes.']);
        }

        return $this->go($website, 'sources', $count ? "Added {$count} search results. Check the branch and address before selecting a match." : 'No new matches. Try the business name with its neighborhood or street.');
    }

    public function review(Request $request, Website $website, SourceDesk $desk, StudioAi $ai)
    {
        $this->owner($request, $website);
        $data = $request->validate([
            'source_ids' => 'nullable|array|max:8',
            'source_ids.*' => 'integer|distinct',
            'revision' => 'required|integer|min:0',
        ]);
        $ids = $data['source_ids'] ?? [];
        $sources = $website->sources()->whereIn('id', $ids)->where('status', 'ready')->get();
        abort_unless($sources->count() === count($ids), 422);
        $binary = $sources->filter(fn ($source) => ! $source->body && $source->data);
        if ($request->boolean('analyse') && $ai->readsAttachments() && $binary->count() > 3) {
            throw ValidationException::withMessages(['sources' => 'Select up to three photos or scanned PDFs for transcription at a time.']);
        }

        $notice = 'Confirm the facts before building. Blank details will be omitted.';
        $extracted = null;
        if ($request->boolean('analyse') && $ai->available()) {
            try {
                $extracted = $desk->extract($website, $sources);
                if (! $extracted) {
                    $notice = 'No verifiable suggestions were extracted. Review source text and enter the details you can confirm.';
                }
            } catch (Throwable) {
                $notice = 'The AI provider could not analyse the sources. Retry later or enter the details you can confirm.';
            }
        } elseif ($request->boolean('analyse')) {
            $notice = 'AI is unconfigured. Review the source text and enter the facts manually.';
        }

        DB::transaction(function () use ($website, $data, $ids, $extracted, $sources) {
            $site = Website::whereKey($website->id)->lockForUpdate()->firstOrFail();
            $this->checkRevision($site, $data['revision']);
            $site->sources()->where('selected', true)->update(['selected' => false]);
            $site->sources()->whereIn('id', $ids)->update(['selected' => true]);
            if ($extracted !== null) {
                foreach ($sources as $source) {
                    $source->update(['suggestions' => $extracted[$source->id] ?? []]);
                }
            }
            $site->increment('revision');
        });

        return $this->go($website, 'facts', $notice);
    }

    public function facts(Request $request, Website $website)
    {
        $this->owner($request, $website);
        $rules = [
            'revision' => 'required|integer|min:0', 'confirm' => 'accepted',
            'photos' => 'nullable|array|max:8', 'photos.*' => 'integer|distinct',
            'evidence' => 'nullable|array', 'evidence.*' => 'nullable|string|max:40',
        ];
        foreach (SiteComposer::FIELDS as $field => [, $max]) {
            $rules["values.{$field}"] = ($field === 'name' ? 'required' : 'nullable')."|string|max:{$max}";
        }
        $rules['values.email'] .= '|email';
        $data = $request->validate($rules);
        $values = array_filter(array_intersect_key($data['values'], SiteComposer::FIELDS), fn ($value) => filled($value));
        if (! empty($values['link']) && ! PublicPageReader::link($values['link'])) {
            throw ValidationException::withMessages(['values.link' => 'Provide a public HTTP or HTTPS URL.']);
        }
        if (! empty($values['phone']) && (! preg_match('~^\+?[0-9 ()-]+$~D', $values['phone']) || strlen(preg_replace('/\D/', '', $values['phone'])) < 7)) {
            throw ValidationException::withMessages(['values.phone' => 'Provide one phone number, including its area code.']);
        }

        $photos = array_map('intval', $data['photos'] ?? []);
        abort_unless($website->sources()->whereIn('id', $photos)->where('kind', 'photo')->count() === count($photos), 422);
        $records = $website->sources()->where('selected', true)->get(['id', 'label', 'url', 'suggestions'])->keyBy('id');
        $origins = [];
        foreach ($values as $field => $value) {
            $origins[$field] = ['type' => 'owner'];
            $token = $data['evidence'][$field] ?? '';
            if (! preg_match('/^(\d+):(\d+)$/D', $token, $parts)) {
                continue;
            }

            $record = $records->get((int) $parts[1]);
            $candidate = $record?->suggestions[(int) $parts[2]] ?? null;
            if ($candidate && $candidate['field'] === $field && $candidate['value'] === $value) {
                $origins[$field] = ['type' => 'confirmed_source', 'id' => $record->id, 'label' => $record->label, 'url' => $record->url, 'quote' => $candidate['quote']];
            }
        }

        $approval = ['values' => $values, 'origins' => $origins, 'photos' => $photos];
        $this->mutate($website, $data['revision'], [
            'approved' => $approval, 'label' => $values['name'], 'city' => $values['city'] ?? $website->city,
            'draft' => ($website->approved['values'] ?? null) === $values && ($website->approved['photos'] ?? null) === $photos ? $website->draft : null,
        ]);

        return $this->go($website, 'editor', 'Facts confirmed. You can now build a draft from them.');
    }

    public function generate(Request $request, Website $website, SiteComposer $composer)
    {
        $this->owner($request, $website);
        abort_unless($website->approved, 409, 'Confirm facts first.');
        $data = $request->validate(['revision' => 'required|integer|min:0']);
        $draft = $composer->build($website->approved);
        $this->mutate($website, $data['revision'], ['draft' => $draft]);

        return $this->go($website, 'editor', $draft['ai'] ? $draft['ai'].' composed your draft from the confirmed facts.' : 'Built a template draft from your confirmed facts. AI is unconfigured or unavailable.');
    }

    public function section(Request $request, Website $website, string $section)
    {
        $this->owner($request, $website);
        $draft = $website->draft;
        abort_unless(isset($draft['sections'][$section]), 404);
        $data = $request->validate([
            'revision' => 'required|integer|min:0',
            'heading' => 'required|string|max:160',
            'body' => 'nullable|string|max:2400',
            'theme' => ['nullable', Rule::in(SiteComposer::THEMES)],
            'confirm' => 'accepted',
        ]);

        $draft['sections'][$section]['heading'] = $data['heading'];
        $draft['sections'][$section]['body'] = $data['body'] ?? '';
        if ($section === 'hero' && isset($data['theme'])) {
            $draft['theme'] = $data['theme'];
        }
        $this->mutate($website, $data['revision'], ['draft' => $draft]);

        return redirect($this->go($website, 'editor', 'Section saved.')->getTargetUrl().'#edit-'.$section);
    }

    public function regenerate(Request $request, Website $website, string $section, SiteComposer $composer)
    {
        $this->owner($request, $website);
        $draft = $website->draft;
        abort_unless($website->approved && isset($draft['sections'][$section]), 404);
        $data = $request->validate([
            'revision' => 'required|integer|min:0', 'tone' => ['required', Rule::in(['clear', 'warm', 'concise'])],
        ]);
        $revised = $composer->build($website->approved, $section, $draft['sections'][$section], $data['tone']);
        $draft['sections'][$section] = $revised['sections'][$section];
        $this->mutate($website, $data['revision'], ['draft' => $draft]);

        $notice = $revised['ai'] ? $revised['ai'].' recomposed this section from confirmed facts.' : 'This section was rebuilt with a template variation. AI is unconfigured or unavailable.';

        return redirect($this->go($website, 'editor', $notice)->getTargetUrl().'#edit-'.$section);
    }

    public function publish(Request $request, Website $website)
    {
        $this->owner($request, $website);
        abort_unless($website->draft, 409, 'Build a draft first.');
        $data = $request->validate(['revision' => 'required|integer|min:0', 'publish_confirm' => 'accepted']);
        $this->mutate($website, $data['revision'], ['published' => $website->draft, 'published_at' => now()]);

        return $this->go($website, 'editor', 'Published. Your share link is now open to visitors.');
    }

    public function unpublish(Request $request, Website $website)
    {
        $this->owner($request, $website);
        $data = $request->validate(['revision' => 'required|integer|min:0']);
        $this->mutate($website, $data['revision'], ['published' => null, 'published_at' => null]);

        return $this->go($website, 'editor', 'The public link is offline.');
    }

    public function preview(Request $request, Website $website)
    {
        $this->owner($request, $website);
        abort_unless($website->draft, 404);

        return $this->renderPage($website, $website->draft, true);
    }

    public function publicPage(string $slug)
    {
        $website = $this->published($slug);

        return $this->renderPage($website, $website->published, false);
    }

    public function privatePhoto(Request $request, Website $website, int $source)
    {
        $this->owner($request, $website);

        return $this->photo($website, $source);
    }

    public function publicPhoto(string $slug, int $source)
    {
        $website = $this->published($slug);
        abort_unless(in_array($source, $website->published['photos'], true), 404);

        return $this->photo($website, $source);
    }

    private function photo(Website $website, int $id)
    {
        $source = $website->sources()->where('kind', 'photo')->findOrFail($id);

        return response(base64_decode($source->data, true), 200, [
            'Content-Type' => $source->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store',
        ]);
    }

    private function renderPage(Website $website, array $page, bool $preview)
    {
        return response()->view('site', compact('website', 'page', 'preview'))
            ->header('Cache-Control', 'no-store');
    }

    private function published(string $slug): Website
    {
        return Website::whereSlug($slug)->whereNotNull('published_at')->firstOrFail();
    }

    private function owner(Request $request, Website $website): void
    {
        abort_unless((int) $website->user_id === (int) $request->user()->id, 404);
    }

    private function mutate(Website $website, int $revision, array $changes): void
    {
        $this->checkRevision($website, $revision);
        // Eloquent needs a model to apply JSON casts before the conditional update.
        $website->fill($changes);
        $writes = array_intersect_key($website->getAttributes(), $changes);
        $updated = Website::whereKey($website->id)->where('revision', $revision)->update($writes + ['revision' => $revision + 1]);
        if ($updated !== 1) {
            $this->stale();
        }
    }

    private function checkRevision(Website $website, int $revision): void
    {
        if ($website->revision !== $revision) {
            $this->stale();
        }
    }

    private function stale(): never
    {
        throw ValidationException::withMessages(['revision' => 'A newer version was saved. Reload this tab and try again.']);
    }

    private function go(Website $website, string $tab, ?string $notice = null)
    {
        $response = to_route('studio.show', ['website' => $website, 'tab' => $tab]);

        return $notice ? $response->with('notice', $notice) : $response;
    }
}
