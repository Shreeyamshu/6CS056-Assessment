@foreach($liveSections as $key)
    <section class="picks" data-live="{{ route('catalogue', ['section' => $key, 'q' => $selected['q']]) }}">
        <p class="quantity" data-count>Searching {{ config('cinema.sections.'.$key) }}…</p>
    </section>
@endforeach
<div data-picks>
@if($liveSections && count($films))
    <h2 class="picks">CineMatch picks</h2>
@endif
@php
    $filmCount = $films->where('section', 'movies')->count();
    $seriesCount = $films->count() - $filmCount;
@endphp
<p class="quantity" data-count>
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
@elseif($liveSections)
    <p class="quantity picks">No titles match in CineMatch picks. <a href="{{ route('discover') }}">Show all titles</a></p>
@else
    <div class="empty">
        <h2>No titles match your search</h2>
        <p>Try a different title or adjust your filters.</p>
        <a href="{{ route('discover') }}">Show all titles</a>
    </div>
@endif
</div>
