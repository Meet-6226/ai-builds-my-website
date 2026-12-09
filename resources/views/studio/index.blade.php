@extends('layout')
@section('title', 'Your websites')
@section('content')
<div class="workspace-head"><h1>Your websites</h1><p>Build and publish one-page sites from real business information.</p></div>
<div class="dashboard">
    <section class="panel project-list">
        <h2>Projects</h2>
        @forelse ($websites as $website)
            <a class="project-row" href="{{ route('studio.show', ['website' => $website, 'tab' => $website->draft ? 'editor' : 'sources']) }}">
                <span class="project-icon" aria-hidden="true">▧</span>
                <span class="project-name"><strong>{{ $website->label }}</strong><small>{{ $website->city ?: 'City pending' }}</small></span>
                <span @class(['pill', 'success' => $website->published_at])>{{ $website->published_at ? 'Live' : ($website->draft ? 'Draft' : 'Collecting sources') }}</span>
                <span aria-hidden="true">→</span>
            </a>
        @empty
            <div class="empty"><span aria-hidden="true">▧</span><p>Your first project will appear here.</p></div>
        @endforelse
        {{ $websites->links('pagination') }}
    </section>
    <section class="panel new-project">
        <span class="brand-mark" aria-hidden="true">+</span>
        <h2>New website</h2>
        <p>Start with a name and city, or add links and files in the next step.</p>
        <form class="stack" action="{{ route('studio.create') }}" method="post">
            @csrf
            <label>Business name<input name="name" placeholder="e.g. Paper Boat Books" maxlength="120" value="{{ old('name') }}"></label>
            <label>City or area<input name="city" placeholder="e.g. Bandra, Mumbai" maxlength="120" value="{{ old('city') }}"></label>
            <button class="button" type="submit">Create project <span aria-hidden="true">→</span></button>
        </form>
    </section>
</div>
@endsection
