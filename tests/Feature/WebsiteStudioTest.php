<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\PublicPageReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_confirm_generate_edit_regenerate_and_publish_snapshot(): void
    {
        config(['studio.gemini_key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push($this->gemini(['sections' => ['hero' => ['heading' => 1]], 'theme' => 'forest']))
            ->push($this->gemini(['sections' => ['hero' => ['heading' => 2]], 'theme' => 'clay']))]);

        $site = $this->project();
        $this->get(route('site', $site->slug))->assertNotFound();
        $this->post(route('studio.facts', $site), [
            'revision' => 0, 'confirm' => 1,
            'values' => ['name' => 'Test Books', 'city' => 'Mumbai', 'offerings' => 'Poetry', 'phone' => '+91 2222 555 123'],
        ])->assertRedirect(route('studio.show', ['website' => $site, 'tab' => 'editor']));

        $this->post(route('studio.generate', $site), ['revision' => 1])->assertRedirect();
        $draft = $site->fresh()->draft;
        $this->assertSame('Gemini', $draft['ai']);
        $this->assertSame('forest', $draft['theme']);
        $this->assertSame('Welcome to Test Books', $draft['sections']['hero']['heading']);

        $this->post(route('studio.regenerate', [$site, 'hero']), ['revision' => 2, 'tone' => 'warm'])->assertRedirect();
        $revised = $site->fresh()->draft;
        $this->assertSame('Discover Test Books', $revised['sections']['hero']['heading']);
        $this->assertSame($draft['sections']['offerings'], $revised['sections']['offerings']);
        $this->assertSame('forest', $revised['theme']);

        $this->post(route('studio.publish', $site), ['revision' => 3, 'publish_confirm' => 1])->assertRedirect();
        $this->post(route('studio.section', [$site, 'hero']), [
            'revision' => 4, 'confirm' => 1, 'heading' => 'Books in Mumbai', 'body' => '<script>owner text</script>',
        ])->assertRedirect();
        $this->post(route('studio.publish', $site), ['revision' => 4, 'publish_confirm' => 1])->assertSessionHasErrors('revision');

        Auth::logout();
        $this->get(route('studio.preview', $site))->assertRedirect(route('login'));
        $this->get(route('site', $site->slug))->assertOk()
            ->assertSee('Discover Test Books')->assertSee('tel:+912222555123', false)->assertDontSee('owner text');
        $this->actingAs(User::factory()->create())->get(route('studio.show', $site))->assertNotFound();
        $this->actingAs(User::findOrFail($site->user_id))->get(route('studio.preview', $site))->assertSee('<script>owner text</script>');
    }

    public function test_search_and_extraction_keep_conflicting_quotes_and_drop_unproven_values(): void
    {
        config(['studio.brave_key' => 'test-key', 'studio.gemini_key' => 'test-key']);
        $site = $this->project();
        Http::preventStrayRequests();
        Http::fake([
            'api.search.brave.com/*' => Http::response(['web' => ['results' => [
                ['title' => 'Test Books, Bandra', 'url' => 'https://books.example.com/bandra', 'description' => 'Call +91 222 555 0123 for Bandra.'],
                ['title' => 'Test Books, Colaba', 'url' => 'https://books.example.com/colaba', 'description' => 'Call +91 222 555 0199 for Colaba.'],
            ]]]),
            'generativelanguage.googleapis.com/*' => function () use ($site) {
                [$first, $second] = $site->sources()->orderBy('id')->pluck('id')->all();

                return Http::response($this->gemini(['facts' => [
                    ['source' => $first, 'field' => 'phone', 'value' => '+91 222 555 0123', 'quote' => 'Call +91 222 555 0123 for Bandra.'],
                    ['source' => $second, 'field' => 'phone', 'value' => '+91 222 555 0199', 'quote' => 'Call +91 222 555 0199 for Colaba.'],
                    ['source' => $first, 'field' => 'address', 'value' => 'Fabricated street', 'quote' => 'Fabricated street'],
                ]]));
            },
        ]);

        $this->post(route('studio.search', $site), ['query' => 'Test Books Mumbai'])->assertRedirect();
        $ids = $site->sources()->orderBy('id')->pluck('id')->all();
        $this->assertCount(2, $ids);
        $this->assertFalse($site->sources()->first()->selected);
        $this->post(route('studio.review', $site), ['revision' => 0, 'analyse' => 1, 'source_ids' => $ids])->assertRedirect();
        $this->get(route('studio.show', ['website' => $site, 'tab' => 'facts']))
            ->assertOk()->assertSee('Sources list different values.')->assertDontSee('Fabricated street');

        $this->post(route('studio.facts', $site), [
            'revision' => 1, 'confirm' => 1,
            'values' => ['name' => 'Test Books', 'phone' => '+91 222 555 0123'],
            'evidence' => ['phone' => $ids[0].':0'],
        ])->assertRedirect();
        $this->assertSame($ids[0], $site->fresh()->approved['origins']['phone']['id']);
        $this->assertArrayNotHasKey('address', $site->fresh()->approved['values']);
    }

    public function test_blocked_social_link_note_and_photo_approval(): void
    {
        $site = $this->project();
        $this->post(route('studio.sources', $site), [
            'links' => 'https://instagram.com/example',
            'note' => 'A verified note from the business.',
            'files' => [
                UploadedFile::fake()->createWithContent('prices.csv', "Item,Price\nNotebook,100"),
                UploadedFile::fake()->image('photo.png', 40, 30),
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('sources', ['kind' => 'link', 'status' => 'blocked']);
        $this->assertDatabaseHas('sources', ['kind' => 'file', 'body' => 'Item,Price Notebook,100']);
        $photo = $site->sources()->where('kind', 'photo')->firstOrFail();
        $this->assertSame('image/webp', $photo->mime);
        $this->post(route('studio.facts', $site), [
            'revision' => 0, 'confirm' => 1, 'values' => ['name' => 'Test Books'], 'photos' => [$photo->id],
        ])->assertRedirect();
        $this->post(route('studio.generate', $site), ['revision' => 1])->assertRedirect();
        $this->post(route('studio.publish', $site), ['revision' => 2, 'publish_confirm' => 1])->assertRedirect();
        $this->get(route('site.photo', [$site->slug, $photo->id]))->assertOk();
        $this->get(route('site.photo', [$site->slug, $photo->id + 1]))->assertNotFound();
        $this->post(route('studio.unpublish', $site), ['revision' => 3])->assertRedirect();
        $this->get(route('site.photo', [$site->slug, $photo->id]))->assertNotFound();
    }

    public function test_only_public_http_url_shapes_are_allowed(): void
    {
        $this->assertTrue(PublicPageReader::link('https://example.com/site'));
        $this->assertFalse(PublicPageReader::link('file:///private/example.pdf'));
        $this->assertFalse(PublicPageReader::link('http://localhost'));
        $this->assertFalse(PublicPageReader::link('http://127.0.0.1'));
        $this->assertFalse(PublicPageReader::link('https://example.com:8443'));
    }

    private function project(): Website
    {
        $this->actingAs($user = User::factory()->create());
        $this->post(route('studio.create'), ['name' => 'Test Books', 'city' => 'Mumbai'])->assertRedirect();

        return Website::where('user_id', $user->id)->sole();
    }

    private function gemini(array $value): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($value)]]]]]];
    }
}
