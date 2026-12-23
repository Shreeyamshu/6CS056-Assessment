<p class="quantity">{{ count($films) }} {{ count($films) === 1 ? 'film' : 'films' }}</p>
@if(count($films))
    <div class="movies">
        @foreach($films as $id => $film)
            <x-movie-card :id="$id" :film="$film" />
        @endforeach
    </div>
@else
    <div class="empty">
        <h2>No films match your search</h2>
        <p>Try a different title or adjust your filters.</p>
        <a href="{{ route('discover') }}">Show all films</a>
    </div>
@endif
