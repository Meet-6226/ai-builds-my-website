@php
    $approved = $website->approved;
    $fallback = $approved['values'] ?? ['name' => $website->label === 'Untitled business' ? '' : $website->label, 'city' => $website->city];
@endphp
<div class="workspace">
    <section class="panel">
        <h2>Confirm what belongs on the site</h2>
        <p>Pick a supported detail or type what you know. Leave a field blank to omit it. Only the business name is required.</p>
        <form class="stack" action="{{ route('studio.facts', $website) }}" method="post">
            @csrf
            <input type="hidden" name="revision" value="{{ $website->revision }}">
            @foreach (\App\Services\SiteComposer::FIELDS as $field => [$label, $length])
                @php
                    $choices = $suggestions->get($field, collect());
                    $stored = $approved['origins'][$field] ?? [];
                    $matching = $choices->first(fn ($item) => ($stored['id'] ?? null) === $item['source']->id && $item['value'] === ($fallback[$field] ?? null));
                    $conflict = !in_array($field, ['about', 'offerings', 'hours'], true) && $choices->map(fn ($item) => $field === 'phone' ? preg_replace('/\D/', '', $item['value']) : mb_strtolower(trim($item['value'])))->unique()->count() > 1;
                @endphp
                <div class="fact-field">
                    <label for="fact-{{ $field }}">{{ $label }} @if ($field === 'name')<span class="required">*</span>@endif</label>
                    @if ($length >= 500 && $field !== 'link')
                        <textarea id="fact-{{ $field }}" name="values[{{ $field }}]" rows="{{ $field === 'offerings' ? 4 : 3 }}" maxlength="{{ $length }}" data-fact="{{ $field }}">{{ old('values.'.$field, $fallback[$field] ?? '') }}</textarea>
                    @else
                        <input id="fact-{{ $field }}" name="values[{{ $field }}]" value="{{ old('values.'.$field, $fallback[$field] ?? '') }}" maxlength="{{ $length }}" data-fact="{{ $field }}" @required($field === 'name') @if($field === 'email') type="email" @elseif($field === 'link') type="url" @elseif($field === 'phone') type="tel" @endif>
                    @endif
                    <input type="hidden" name="evidence[{{ $field }}]" id="evidence-{{ $field }}" value="{{ old('evidence.'.$field, $matching['token'] ?? '') }}">
                    @if ($conflict)<div class="field-warning">Which {{ strtolower($label) }} is correct? Sources list different values.</div>@endif
                    @if ($choices->isNotEmpty())
                        <div class="choices">
                            @foreach ($choices as $item)
                                <div class="choice">
                                    <button class="choice-button" type="button" data-use="{{ $field }}" data-value="{{ $item['value'] }}" data-token="{{ $item['token'] }}">Use {{ $item['value'] }}</button>
                                    <small>{{ $item['source']->label }}{{ $item['transcribed'] ? ' · AI transcription, check original' : '' }}</small>
                                    <details><summary>Evidence</summary><q>{{ $item['quote'] }}</q></details>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
            @if ($sources->contains('kind', 'photo'))
                <fieldset class="photo-picker">
                    <legend>Photos cleared for publication</legend>
                    @foreach ($sources->where('kind', 'photo') as $photo)
                        <label class="check">
                            <input type="checkbox" name="photos[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('photos', $approved['photos'] ?? [])))>
                            <img class="thumb" src="{{ route('studio.photo', [$website, $photo->id]) }}" alt="" loading="lazy">
                            <span>{{ $photo->label }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @endif
            <label class="check"><input type="checkbox" name="confirm" value="1" required> I confirm these details are accurate and I can use the selected photos.</label>
            <button class="button" type="submit">Confirm facts <span aria-hidden="true">→</span></button>
        </form>
    </section>
    <aside class="panel">
        <h2>Source references</h2>
        @forelse ($selected as $source)
            <div class="source">
                <strong>{{ $source->label }}</strong>
                @if ($source->body)<details class="source-text"><summary>Read source text</summary><div>{{ $source->body }}</div></details>@endif
                @if ($source->url)<a class="source-url" href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">Open source ↗</a>@endif
                @if ($source->kind === 'photo')<a class="source-url" href="{{ route('studio.photo', [$website, $source->id]) }}" target="_blank" rel="noopener">View photo ↗</a>@endif
            </div>
        @empty
            <p>Enter facts you can verify or return to sources to review business matches and files.</p>
        @endforelse
        <a class="button secondary" href="{{ route('studio.show', ['website' => $website, 'tab' => 'sources']) }}">Back to sources</a>
    </aside>
</div>
