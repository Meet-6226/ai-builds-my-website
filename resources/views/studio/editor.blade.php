@if (!$website->approved)
    <section class="panel empty-editor">
        <h2>Confirm your business details first</h2>
        <p>The website builder uses the details you approve in fact review.</p>
        <a class="button" href="{{ route('studio.show', ['website' => $website, 'tab' => 'facts']) }}">Review facts <span aria-hidden="true">→</span></a>
    </section>
@elseif (!$website->draft)
    <section class="panel empty-editor">
        <h2>Build your website</h2>
        <p>Your confirmed facts are ready to turn into a website draft.</p>
        <form method="post" action="{{ route('studio.generate', $website) }}" data-pending>
            @csrf
            <input type="hidden" name="revision" value="{{ $website->revision }}">
            <button class="button" type="submit">✦ Generate website</button>
        </form>
    </section>
@else
    @php($draft = $website->draft)
    <div class="workspace editor-workspace">
        <div class="stack">
            @foreach ($draft['order'] as $key)
                @php($section = $draft['sections'][$key])
                <section class="panel edit-card" id="edit-{{ $key }}">
                    <div class="panel-title"><h2>{{ \App\Services\SiteComposer::SECTIONS[$key][0] }}</h2></div>
                    <form class="stack" method="post" action="{{ route('studio.section', [$website, $key]) }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $website->revision }}">
                        <label>Heading<input name="heading" value="{{ $section['heading'] }}" maxlength="160" required></label>
                        <label>Body<textarea name="body" rows="3" maxlength="2400">{{ $section['body'] }}</textarea></label>
                        @if ($key === 'hero')
                            <label>Site theme<select name="theme">
                                @foreach (\App\Services\SiteComposer::THEMES as $theme)
                                    <option value="{{ $theme }}" @selected($draft['theme'] === $theme)>{{ ucfirst($theme) }}</option>
                                @endforeach
                            </select></label>
                        @endif
                        <label class="check"><input type="checkbox" name="confirm" value="1" required> I confirm this copy is accurate.</label>
                        <button class="button secondary" type="submit">Save section</button>
                    </form>
                    <form class="regenerate" method="post" action="{{ route('studio.regenerate', [$website, $key]) }}" data-pending>
                        @csrf
                        <input type="hidden" name="revision" value="{{ $website->revision }}">
                        <label class="sr-only" for="tone-{{ $key }}">Regeneration tone</label>
                        <select id="tone-{{ $key }}" name="tone"><option value="clear">Clear</option><option value="warm">Warm</option><option value="concise">Concise</option></select>
                        <button class="button ghost" type="submit">✦ Regenerate section</button>
                    </form>
                </section>
            @endforeach
        </div>
        <aside class="stack publish-side">
            <section class="panel">
                <div class="panel-title">
                    <h2>Publish</h2>
                    <span @class(['pill', 'success' => $website->published_at])>{{ $website->published_at ? ($website->published === $draft ? 'Live' : 'Unpublished edits') : 'Draft only' }}</span>
                </div>
                <p>Preview the saved draft. Publishing makes this version available at its share link.</p>
                <div class="stack">
                    <a class="button secondary" href="{{ route('studio.preview', $website) }}" target="_blank" rel="noopener">Preview site ↗</a>
                    <form class="stack" method="post" action="{{ route('studio.publish', $website) }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $website->revision }}">
                        <label class="check"><input type="checkbox" name="publish_confirm" value="1" required> I reviewed this version and am authorized to publish it.</label>
                        <button class="button" type="submit">{{ $website->published_at ? 'Publish update' : 'Publish website' }}</button>
                    </form>
                </div>
                @if ($website->published_at)
                    <div class="live-url">
                        <label for="live-url">Share link</label>
                        <input id="live-url" readonly value="{{ route('site', $website->slug) }}">
                        <form method="post" action="{{ route('studio.unpublish', $website) }}">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $website->revision }}">
                            <button class="bare" type="submit">Take site offline</button>
                        </form>
                    </div>
                @endif
            </section>
            <section class="panel">
                <h2>Business details</h2>
                <p>Update the confirmed facts to change contact links, addresses or photos. Changing facts clears the current draft.</p>
                <a href="{{ route('studio.show', ['website' => $website, 'tab' => 'facts']) }}">Review business facts →</a>
            </section>
        </aside>
    </div>
@endif
