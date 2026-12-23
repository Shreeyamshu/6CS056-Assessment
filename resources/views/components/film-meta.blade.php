@props(['film'])
<p class="film-meta">
    <span>{{ $film['year'] }}</span>
    @if($film['section'] === 'movies')
        <span>{{ intdiv($film['minutes'], 60) }}h {{ $film['minutes'] % 60 }}m</span>
    @else
        <span>~{{ $film['minutes'] }} min / ep</span>
    @endif
    <span>{{ implode(' / ', $film['genres']) }}</span>
</p>
