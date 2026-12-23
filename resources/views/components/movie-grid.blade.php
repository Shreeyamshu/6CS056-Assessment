@php
    $filmCount = $films->where('section', 'movies')->count();
    $seriesCount = $films->count() - $filmCount;
@endphp
<p class="quantity">
    @if($filmCount){{ $filmCount }} {{ $filmCount === 1 ? 'film' : 'films' }}@endif
    @if($filmCount && $seriesCount) · @endif
    @if($seriesCount){{ $seriesCount }} series @endif
</p>
@if(count($films))
    <div class="movies">
        @foreach($films as $id => $film)
            <x-movie-card :id="$id" :film="$film" />
        @endforeach
    </div>
@else
    <div class="empty">
        <h2>No titles match your search</h2>
        <p>Try a different title or adjust your filters.</p>
        <a href="{{ route('discover') }}">Show all titles</a>
    </div>
@endif
