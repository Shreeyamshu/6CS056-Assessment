@props(['film', 'id'])
<a class="movie" href="{{ route('movies.show', $id) }}">
    <div class="cover">
        <img src="https://images.metahub.space/poster/medium/{{ $id }}/img" width="320" height="480" alt="" loading="lazy">
    </div>
    <h3>{{ $film['title'] }}</h3>
    <p>{{ $film['year'] }} <span>·</span> {{ $film['genres'][0] }}</p>
</a>
