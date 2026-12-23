@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · CineMatch</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="cinema">
    <a class="skip" href="#main">Skip to content</a>
    <header class="mast page-width">
        <x-brand />
        <nav aria-label="Main" id="main-nav">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            @foreach(config('cinema.sections') as $key => $label)
                <a href="{{ route($key) }}" @if(request()->route('section') === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <a href="{{ route('discover') }}" @if(request()->routeIs('discover')) aria-current="page" @endif>Discover</a>
        </nav>
        <a class="shuffle" href="{{ route('surprise', ['type' => request()->route('section')]) }}" aria-label="Surprise me" title="Surprise me">
            <x-icon name="shuffle" /><span>Surprise me</span>
        </a>
        @unless(request()->routeIs('discover'))
            <form class="quick-search searchbox" role="search" action="{{ route('discover') }}">
                <button aria-label="Search titles"><x-icon name="search" /></button>
                <input type="search" name="q" placeholder="Search titles" aria-label="Search titles" maxlength="100">
            </form>
            <a class="compact-search" href="{{ route('discover') }}#query" aria-label="Search titles"><x-icon name="search" /></a>
        @endunless
        <div class="user-actions">
            @auth
                <a class="sign-link" href="{{ route('account') }}">My account</a>
            @else
                <a class="sign-link" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </header>
    <main id="main">{{ $slot }}</main>
    <footer class="page-width">
        <x-brand />
        <p>Artwork from <a href="https://images.metahub.space/">MetaHub</a> · Data from <a href="https://www.strem.io/">Cinemeta</a></p>
    </footer>
    <dialog id="trailer" aria-labelledby="trailer-title">
        <div class="player-bar">
            <h2 id="trailer-title">Trailer</h2>
            <form method="dialog"><button aria-label="Close trailer"><x-icon name="close" /></button></form>
        </div>
        <div class="player"></div>
        <a class="external" target="_blank" rel="noopener noreferrer">Watch on YouTube ↗</a>
    </dialog>
</body>
</html>
