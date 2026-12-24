@props(['film', 'id', 'alias' => null])
@php
    $format = ($film['movie'] ?? ($film['section'] === 'movies')) ? 'movie' : 'series';
@endphp
<a class="movie" href="{{ route(($alias['section'] ?? $film['section']).'.show', $alias['id'] ?? $id) }}"
    data-format="{{ $format }}" data-source="{{ $film['source'] ?? 'CineMatch' }}"
    data-match="{{ $film['year'] ? $format.'-'.$film['year'].'-'.mb_strtolower($film['title']) : '' }}">
    <div class="cover">
        @if(! isset($film['source']) || $film['poster'])
            <img src="{{ $film['poster'] ?? 'https://images.metahub.space/poster/medium/'.$id.'/img' }}" width="320" height="480" alt="" loading="lazy">
        @else
            <span>Poster unavailable</span>
        @endif
    </div>
    <h3>{{ $film['title'] }}</h3>
    <p>
        @if($film['year']){{ $film['year'] }} <span>·</span>@endif
        @if(request()->routeIs('discover', 'catalogue', 'watchlist.index') || (request()->route('section') === 'anime' && $film['section'] === 'movies'))
            {{ ($film['movie'] ?? ($film['section'] === 'movies')) ? 'Movie' : config('cinema.sections.'.$film['section']) }}
        @else
            {{ $film['genres'][0] ?? '' }}
        @endif
    </p>
</a>
