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
<body class="cinema" @auth data-member="{{ auth()->id() }}" data-base="{{ request()->getBaseUrl() }}"
    data-session-url="{{ route('account.session') }}" data-login-url="{{ route('login') }}" @endauth>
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
                @if(request()->route('section'))
                    <input type="hidden" name="type" value="{{ request()->route('section') }}">
                @endif
                <button aria-label="Search titles"><x-icon name="search" /></button>
                <input type="search" name="q" placeholder="Search {{ config('cinema.sections.'.request()->route('section'), 'titles') }}" aria-label="Search titles" maxlength="100">
            </form>
            <a class="compact-search" href="{{ route('discover', ['type' => request()->route('section')]) }}#query" aria-label="Search titles"><x-icon name="search" /></a>
        @endunless
        <div class="user-actions">
            @auth
                <a class="watch-link" href="{{ route('watchlist.index') }}" aria-label="My watchlist" title="My watchlist"
                    @if(request()->routeIs('watchlist.index')) aria-current="page" @endif><x-icon name="bookmark" /></a>
                <a class="sign-link" href="{{ route('account') }}">My account</a>
            @else
                <a class="sign-link" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </header>
    <main id="main">{{ $slot }}</main>
    <footer class="page-width">
        <x-brand />
        <div class="credits" aria-label="Credits">
            <p>Artwork from <a href="https://images.metahub.space/">MetaHub</a> · Data from <a href="https://www.strem.io/">Cinemeta</a> and <a href="https://anilist.co/">AniList</a></p>
            @if(filled(config('services.tmdb.token')))
                <p><a href="https://www.themoviedb.org/"><img width="80" alt="TMDB" src="https://www.themoviedb.org/assets/v4/logos/v2/blue_short-8e7b30f73a4020692ccca9c88bafe5dcb6f8a62a4c6bc55cd9ba82bb2cd95f6c.svg"></a>
                    This product uses the TMDB API but is not endorsed or certified by TMDB.</p>
            @endif
        </div>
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
