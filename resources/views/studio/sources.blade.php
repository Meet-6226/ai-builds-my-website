<div class="workspace">
    <div class="stack">
        <section class="panel">
            <h2>Add business sources</h2>
            <p>Use the information you already have. Every field is optional.</p>
            <form class="stack" method="post" action="{{ route('studio.sources', $website) }}" enctype="multipart/form-data" data-pending>
                @csrf
                <label>Public website or social links
                    <textarea name="links" rows="2" maxlength="2500" placeholder="One URL per line">{{ old('links') }}</textarea>
                </label>
                <label>Google Business listing
                    <input type="url" name="listing" maxlength="500" placeholder="https://maps.app.goo.gl/…" value="{{ old('listing') }}">
                </label>
                <label>PDF, price list or photos
                    <input type="file" name="files[]" multiple accept=".pdf,.csv,.tsv,.txt,.jpg,.jpeg,.png,.webp">
                    <small>Up to 3 files of 3 MB each.</small>
                </label>
                <label>Notes from the business
                    <textarea name="note" rows="3" maxlength="10000" placeholder="Paste a bio, opening hours, prices or details from a blocked page.">{{ old('note') }}</textarea>
                </label>
                <button class="button" type="submit">Add sources</button>
            </form>
        </section>
        <section class="panel">
            <h2>Search the web</h2>
            <p>Include a neighborhood, street or branch if businesses share a name.</p>
            <form class="stack" method="post" action="{{ route('studio.search', $website) }}" data-pending>
                @csrf
                <label>Business to find
                    <input name="query" value="{{ old('query', trim(($website->label === 'Untitled business' ? '' : $website->label).' '.$website->city)) }}" required minlength="3" maxlength="250">
                </label>
                @if (!config('studio.brave_key')) <small class="hint">Live search is awaiting a Brave Search API key.</small> @endif
                <button class="button secondary" type="submit">Find web matches</button>
            </form>
        </section>
    </div>
    <section class="panel">
        <div class="panel-title"><h2>Source review</h2><span class="pill">{{ $sources->count() }} collected</span></div>
        <p>Select up to eight sources for this business and branch. Check the address or domain if search results show a similar name.</p>
        <form class="stack" method="post" action="{{ route('studio.review', $website) }}" data-pending>
            @csrf
            <input type="hidden" name="revision" value="{{ $website->revision }}">
            <div class="source-list">
                @forelse ($sources as $source)
                    <article class="source">
                        <div class="source-top">
                            @if ($source->status === 'ready')
                                <input type="checkbox" name="source_ids[]" value="{{ $source->id }}" id="source-{{ $source->id }}" @checked($source->selected)>
                                <label for="source-{{ $source->id }}">{{ $source->label }}</label>
                            @else
                                <strong>{{ $source->label }}</strong>
                            @endif
                            <span @class(['pill', 'warning' => $source->status === 'blocked'])>{{ $source->status === 'blocked' ? 'Needs input' : str($source->kind)->headline() }}</span>
                        </div>
                        @if ($source->url)<a href="{{ $source->url }}" class="source-url" target="_blank" rel="noopener noreferrer">{{ $source->url }}</a>@endif
                        @if ($source->message)<p>{{ $source->message }}</p>@endif
                        @if ($source->body)
                            <details class="source-text"><summary>Read source text</summary><div>{{ $source->body }}</div></details>
                        @endif
                        @if ($source->kind === 'photo')
                            <img class="thumb" src="{{ route('studio.photo', [$website, $source->id]) }}" alt="" loading="lazy">
                        @endif
                    </article>
                @empty
                    <div class="empty"><span aria-hidden="true">⌕</span><p>Search results and uploaded sources will appear here.</p></div>
                @endforelse
            </div>
            @if ($sources->contains('status', 'ready'))
                <p class="hint">{{ config('studio.ai_provider') === 'ollama' ? 'Analyse uses the local Ollama model on selected source text.' : 'Analyse sends selected text and up to three attachments to Gemini. Send only information you can share.' }}</p>
                <button class="button" name="analyse" value="1" type="submit"><span aria-hidden="true">✦</span> Analyse selected sources</button>
            @endif
            <button class="button secondary" type="submit">Continue to fact review <span aria-hidden="true">→</span></button>
        </form>
    </section>
</div>
