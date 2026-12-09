@extends('layout')
@section('title', $website->label)
@section('content')
<a class="back" href="{{ route('studio.index') }}">← Your websites</a>
<div class="workspace-head project-head">
    <div>
        <h1>{{ $website->label }}</h1>
        <p>{{ $website->city ?: 'Business website' }}</p>
    </div>
    @if ($website->published_at)
        <a class="button secondary" href="{{ route('site', $website->slug) }}" target="_blank" rel="noopener">Open public site ↗</a>
    @endif
</div>
<nav class="steps" aria-label="Project workflow">
    @foreach (['sources' => 'Collect sources', 'facts' => 'Confirm facts', 'editor' => 'Edit & publish'] as $key => $label)
        <a href="{{ route('studio.show', ['website' => $website, 'tab' => $key]) }}" @class(['step', 'active' => $key === $tab]) @if ($key === $tab) aria-current="page" @endif>
            <span class="step-number">{{ $loop->iteration }}</span>{{ $label }}
        </a>
    @endforeach
</nav>
@include('studio.'.$tab)
@endsection
