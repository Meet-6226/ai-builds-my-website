<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Website Studio') · AI Builds My Website</title>
    <link rel="stylesheet" href="{{ asset('studio.css') }}">
    <script src="{{ asset('studio.js') }}" defer></script>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('studio.index') }}"><span class="brand-mark" aria-hidden="true">✦</span> Website Studio</a>
        @auth
            <div class="account"><span>{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="bare" type="submit">Sign out</button></form>
            </div>
        @endauth
    </div>
</header>
<main class="shell">
    @if (session('notice')) <div class="notice" role="status">{{ session('notice') }}</div> @endif
    @if ($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
