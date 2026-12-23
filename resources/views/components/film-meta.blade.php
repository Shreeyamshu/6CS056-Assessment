@props(['film'])
<p class="film-meta">
    <span>{{ $film['year'] }}</span>
    <span>{{ intdiv($film['minutes'], 60) }}h {{ $film['minutes'] % 60 }}m</span>
    <span>{{ implode(' / ', $film['genres']) }}</span>
</p>
