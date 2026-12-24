<x-cinema :title="$film['title']">
    <article class="feature details page-width">
        @if(! isset($film['source']) || $film['backdrop'] || $film['poster'])
            <img @class(['still', 'subject-left' => $film['subject_left'] ?? false]) src="{{ $film['backdrop'] ?? $film['poster'] ?? 'https://images.metahub.space/background/medium/'.$id.'/img' }}" alt="" fetchpriority="high">
        @endif
        <div class="feature-copy">
            <p class="eyebrow">{{ $section === 'movies' ? 'Film' : config('cinema.sections.'.$section) }} details</p>
            <h1 @class(['long' => mb_strlen($film['title']) > 20])>{{ $film['title'] }}</h1>
            <x-film-meta :film="$film" />
            <a class="rating-link" href="#reviews">
                <x-icon name="star" />
                @if($movie?->public_reviews_count)
                    {{ number_format($movie->public_reviews_avg_rating, 1) }}/10 · {{ $movie->public_reviews_count }} {{ $movie->public_reviews_count === 1 ? 'rating' : 'ratings' }}
                @else
                    Rate this title
                @endif
            </a>
            <p class="synopsis">{{ $film['summary'] ?: 'No synopsis available.' }}</p>
            @isset($film['director'])
                <p class="director">Directed by <strong>{{ $film['director'] }}</strong></p>
            @endisset
            <div class="actions">
                @if($film['trailer'])
                    <x-trailer :film="$film" />
                @else
                    <span class="quantity">Trailer unavailable</span>
                @endif
                <x-watchlist-button :section="$section" :id="$id" :title="$film['title']" :saved="$saved" />
                <a class="action secondary all-titles" href="{{ route($section) }}">All {{ config('cinema.sections.'.$section) }}</a>
            </div>
            <p class="watch-status" role="status">{{ session('watchlist_status') }}</p>
        </div>
    </article>
    <section class="page-width picks availability">
        <div class="row-heading">
            <h2>Where to watch</h2>
            <form method="get">
                <select name="region" aria-label="Country">
                    @foreach(config('cinema.regions') as $code => $country)
                        <option value="{{ $code }}" @selected($region === $code)>{{ $country }}</option>
                    @endforeach
                </select>
                <button class="action">Check</button>
            </form>
        </div>
        @php
            $availability = $film['providers'][$region] ?? [];
            $options = array_intersect_key([
                'flatrate' => 'Subscription', 'free' => 'Free', 'ads' => 'With ads', 'rent' => 'Rent', 'buy' => 'Buy',
            ], array_filter($availability));
        @endphp
        @forelse($options as $key => $label)
            <div class="provider-group">
                <strong>{{ $label }}</strong>
                <ul>
                    @foreach($availability[$key] as $provider)
                        <li>
                            @if(! empty($provider['logo_path']))
                                <img width="28" height="28" alt="" src="https://image.tmdb.org/t/p/w92{{ $provider['logo_path'] }}">
                            @endif
                            {{ $provider['provider_name'] }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p>Availability is unknown for this country.</p>
        @endforelse
        <p class="quantity">Availability data from JustWatch
            @if(str_starts_with($availability['link'] ?? '', 'https://www.themoviedb.org/'))
                · <a href="{{ $availability['link'] }}" rel="noopener noreferrer" target="_blank">View on TMDB ↗</a>
            @endif
        </p>
    </section>
    <x-reviews :section="$section" :id="$id" :movie="$movie" :mine="$mine" :reviews="$reviews" />
    <section class="page-width picks">
        <h2>More like this</h2>
        <div class="movies">
            @foreach($related as $otherId => $other)
                <x-movie-card :id="$otherId" :film="$other" />
            @endforeach
        </div>
    </section>
</x-cinema>
