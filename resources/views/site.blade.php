@php
    $facts = $page['facts'];
    $hero = $page['sections']['hero'];
    $has = fn ($key) => isset($page['sections'][$key]);
    $phone = isset($facts['phone']) ? preg_replace('/[^0-9+]/', '', $facts['phone']) : null;
    $photoUrl = fn ($id) => $preview ? route('studio.photo', [$website, $id]) : route('site.photo', [$website->slug, $id]);
    $leadPhoto = $page['photos'][0] ?? null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $facts['name'] }}{{ isset($facts['city']) ? ' · '.$facts['city'] : '' }}</title>
    @if ($preview)<meta name="robots" content="noindex,nofollow">@endif
    @if (filled($hero['body']))<meta name="description" content="{{ str($hero['body'])->limit(155) }}">@endif
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="theme-{{ $page['theme'] }}">
@if ($preview)<div class="preview-strip">Private preview <a href="{{ route('studio.show', ['website' => $website, 'tab' => 'editor']) }}">Back to editor</a></div>@endif
<header class="site-header">
    <a class="site-brand" href="#top">{{ $facts['name'] }}</a>
    <nav aria-label="Website navigation">
        @foreach (['about' => 'About', 'offerings' => 'Offerings', 'gallery' => 'Gallery', 'contact' => 'Contact'] as $key => $label)
            @if ($has($key))<a href="#{{ $key }}">{{ $label }}</a>@endif
        @endforeach
    </nav>
</header>
<main id="top">
    <section @class(['site-hero', 'with-photo' => $leadPhoto])>
        <div class="hero-inner">
            <div class="hero-copy">
                @if (!empty($facts['category']) || !empty($facts['city']))
                    <p class="hero-label">{{ implode(' / ', array_filter([$facts['category'] ?? null, $facts['city'] ?? null])) }}</p>
                @endif
                <h1>{{ $hero['heading'] }}</h1>
                @if (filled($hero['body']) && $hero['body'] !== ($facts['city'] ?? null) && $hero['body'] !== ($facts['category'] ?? null)
                    && $hero['body'] !== implode(' · ', array_filter([$facts['category'] ?? null, $facts['city'] ?? null]))
                    && $hero['body'] !== implode(' · ', array_filter([$facts['city'] ?? null, $facts['category'] ?? null])))
                    <p class="hero-body">{{ $hero['body'] }}</p>
                @endif
                @if ($has('contact'))<a class="site-button" href="#contact">Get in touch <span aria-hidden="true">↗</span></a>
                @elseif ($has('offerings'))<a class="site-button" href="#offerings">Explore offerings <span aria-hidden="true">↓</span></a>@endif
            </div>
            @if ($leadPhoto)<img class="feature-photo" src="{{ $photoUrl($leadPhoto) }}" alt="">
            @else <div class="hero-art" aria-hidden="true"><i></i><i></i><i></i><i></i></div>@endif
        </div>
    </section>
    @foreach ($page['order'] as $key)
        @continue($key === 'hero')
        @php($section = $page['sections'][$key])
        <section class="site-section {{ $key }}-section" id="{{ $key }}">
            <div class="section-inner">
                <h2>{{ $section['heading'] }}</h2>
                @if (filled($section['body']))<div class="section-copy">{{ $section['body'] }}</div>@endif
                @if ($key === 'gallery')
                    <div class="gallery">
                        @foreach ($page['photos'] as $id)
                            <img src="{{ $photoUrl($id) }}" loading="lazy" alt="Photo from {{ $facts['name'] }}">
                        @endforeach
                    </div>
                @endif
                @if ($key === 'contact')
                    <div class="contact-links">
                        @if ($phone)<a class="site-button" href="tel:{{ $phone }}">Call {{ $facts['phone'] }} ↗</a>@endif
                        @if (!empty($facts['email']))<a class="site-button" href="mailto:{{ $facts['email'] }}">Email {{ $facts['email'] }} ↗</a>@endif
                        @if (!empty($facts['address']))<a class="site-button" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($facts['address']) }}" target="_blank" rel="noopener noreferrer">Get directions ↗</a>@endif
                        @if (!empty($facts['link']))<a class="site-button" href="{{ $facts['link'] }}" target="_blank" rel="noopener noreferrer">Visit our link ↗</a>@endif
                    </div>
                @endif
            </div>
        </section>
    @endforeach
</main>
<footer class="site-footer"><span>{{ $facts['name'] }}</span><a href="#top">Back to top ↑</a></footer>
</body>
</html>
