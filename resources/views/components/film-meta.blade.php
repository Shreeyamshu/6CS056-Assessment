@props(['film'])
<p class="film-meta">
    @if($film['year'])<span>{{ $film['year'] }}</span>@endif
    @if(! $film['minutes'])
        <span>Runtime unknown</span>
    @elseif($film['movie'] ?? ($film['section'] === 'movies'))
        <span>{{ intdiv($film['minutes'], 60) }}h {{ $film['minutes'] % 60 }}m</span>
    @else
        <span>~{{ $film['minutes'] }} min / ep</span>
    @endif
    @if(! empty($film['episodes']) && ! $film['movie'])
        <span>{{ $film['episodes'] }} episodes</span>
    @endif
    @if($film['genres'])<span>{{ implode(' / ', $film['genres']) }}</span>@endif
</p>
