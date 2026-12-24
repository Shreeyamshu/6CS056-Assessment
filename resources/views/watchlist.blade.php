<x-cinema title="My watchlist">
    <section class="page-width browse library">
        <p class="eyebrow">Private collection</p>
        <div class="row-heading">
            <h1>My watchlist</h1>
            <a href="{{ route('discover') }}">Discover <x-icon name="next" /></a>
        </div>
        <p class="quantity" data-list-count>{{ $movies->count() }} {{ $movies->count() === 1 ? 'title' : 'titles' }}</p>
        <p class="watch-status" role="status">{{ session('watchlist_status') }}</p>
        <div class="movies" data-saved-grid>
            @foreach($movies as $movie)
                <article class="saved-title">
                    <x-movie-card :id="$movie->catalogue_id" :film="$movie->toArray() + ['source' => 'Watchlist']" />
                    <x-watchlist-button :section="$movie->section" :id="$movie->catalogue_id" :title="$movie->title" :saved="true" compact />
                </article>
            @endforeach
        </div>
        <div class="empty" data-list-empty @if($movies->isNotEmpty()) hidden @endif>
            <x-icon name="bookmark" />
            <h2>Your watchlist is empty</h2>
            <p>Open a movie, TV series or anime and select Watchlist to save it here.</p>
            <a href="{{ route('home') }}">Explore CineMatch</a>
        </div>
    </section>
</x-cinema>
