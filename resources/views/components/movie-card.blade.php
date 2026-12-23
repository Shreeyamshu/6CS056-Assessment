@props(['film', 'id'])
<a class="movie" href="{{ route($film['section'].'.show', $id) }}">
    <div class="cover">
        <img src="https://images.metahub.space/poster/medium/{{ $id }}/img" width="320" height="480" alt="" loading="lazy">
    </div>
    <h3>{{ $film['title'] }}</h3>
    <p>
        {{ $film['year'] }} <span>·</span>
        @if(request()->routeIs('discover') || (request()->route('section') === 'anime' && $film['section'] === 'movies'))
            {{ $film['section'] === 'movies' ? 'Movie' : config('cinema.sections.'.$film['section']) }}
        @else
            {{ $film['genres'][0] }}
        @endif
    </p>
</a>
