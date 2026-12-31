<x-cinema :title="$movie->title">
    <section class="page-width browse library">
        <p class="eyebrow">From your watchlist · {{ config('cinema.sections.'.$movie->section) }}</p>
        <h1 class="break-words">{{ $movie->title }}</h1>
        @if($movie->year)<p class="quantity">{{ $movie->year }}</p>@endif
        <p class="synopsis" role="status">Live details are temporarily unavailable. You’re seeing the information saved to your watchlist.</p>
        <div class="admin-tools mt-6">
            <a class="action" href="{{ request()->fullUrl() }}">Try again</a>
            <a class="action secondary" href="{{ route('watchlist.index') }}">My watchlist</a>
            <form method="post" action="{{ route('watchlist.destroy', [$movie->section, $movie->catalogue_id]) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to_watchlist" value="1">
                <button class="action secondary">Remove from watchlist</button>
            </form>
        </div>
    </section>
</x-cinema>
