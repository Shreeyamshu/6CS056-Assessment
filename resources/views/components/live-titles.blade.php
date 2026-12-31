<div class="row-heading">
    <h2>{{ $search === '' ? 'Trending now' : config('cinema.sections.'.$section) }}</h2>
    @if($results)
        <span class="quantity">{{ $results['source'] }}</span>
    @endif
</div>
@if(! $results)
    <p class="quantity">Live results are temporarily unavailable. <button data-retry data-page="{{ $page }}">Try again</button></p>
@elseif(! $results['titles'])
    <p class="quantity">No matching titles found.</p>
@else
    <div class="movies">
        @foreach($results['titles'] as $id => $film)
            <x-movie-card :id="$id" :film="$film" :alias="$aliases[$section.'/'.$id] ?? null" />
        @endforeach
    </div>
@endif
@if($results && ($page > 1 || $results['more']))
    <div class="live-pages">
        <button class="action secondary" data-page="{{ $page - 1 }}" @disabled($page === 1)>Previous</button>
        <span>Page {{ $page }}</span>
        <button class="action secondary" data-page="{{ $page + 1 }}" @disabled(! $results['more'])>Next</button>
    </div>
@endif
