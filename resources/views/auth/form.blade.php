@extends('layout')
@section('title', $register ? 'Create account' : 'Sign in')
@section('content')
<div class="auth-layout">
    <section class="promo">
        <div class="promo-text">
            <h1>AI Builds My Website</h1>
            <p>Turn your business details, links and files into a website you can edit, preview and publish.</p>
        </div>
        <div class="art" aria-hidden="true">
            <div class="art-window"><i></i><i></i><i></i><div class="art-content"><span></span><span></span><span></span></div></div>
            <span class="art-sparkle">✦</span>
        </div>
    </section>
    <section class="panel auth-panel">
        <h2>{{ $register ? 'Create your workspace' : 'Sign in to your workspace' }}</h2>
        <form method="post" action="{{ route($register ? 'register' : 'login') }}" class="stack">
            @csrf
            @if ($register)
                <label>Name<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="100"></label>
            @endif
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>Password<input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required @if ($register) minlength="10" maxlength="72" @endif></label>
            @if ($register)
                <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="10" maxlength="72"></label>
            @endif
            <button class="button" type="submit">{{ $register ? 'Create account' : 'Sign in' }} <span aria-hidden="true">→</span></button>
        </form>
        @if ($register || config('studio.registration'))
            <p class="auth-switch"><a href="{{ route($register ? 'login' : 'register') }}">{{ $register ? 'Already have an account? Sign in' : 'New here? Create an account' }}</a></p>
        @endif
    </section>
</div>
@endsection
