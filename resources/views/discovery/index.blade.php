<x-cinema title="Home">
    <section class="spotlight" aria-label="Featured movies" aria-roledescription="carousel">
        <div aria-live="polite">
            @foreach ($spotlight as $id => $film)
                <article class="feature page-width" @if(!$loop->first) hidden @endif>
                    <img class="still" src="https://images.metahub.space/background/medium/{{ $id }}/img" alt="" fetchpriority="{{ $loop->first ? 'high' : 'low' }}">
                    <div class="feature-copy">
                        <p class="eyebrow">Featured film</p>
                        <h1 @class(['long' => mb_strlen($film['title']) > 20])>{{ $film['title'] }}</h1>
                        <x-film-meta :film="$film" />
                        <p class="synopsis">{{ $film['summary'] }}</p>
                        <div class="actions">
                            <x-trailer :film="$film" />
                            <a class="action secondary" href="{{ route('movies.show', $id) }}"><x-icon name="info" /> More info</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="controls" hidden>
            <button data-step="-1" aria-label="Previous film"><x-icon name="prev" /></button>
            @foreach ($spotlight as $film)
                <button class="dot" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="Show {{ $film['title'] }}"></button>
            @endforeach
            <button data-step="1" aria-label="Next film"><x-icon name="next" /></button>
        </div>
    </section>
    <section class="page-width mood-section">
        <h2>What’s your mood?</h2>
        <div class="moods">
            @foreach ($moods as $mood)
                <a href="{{ route('discover', ['mood' => $mood]) }}"><x-icon :name="$mood" />{{ $mood }}</a>
            @endforeach
        </div>
    </section>
    <section class="page-width picks">
        <div class="row-heading">
            <h2>Handpicked movies</h2>
            <a href="{{ route('discover') }}">View all <x-icon name="next" /></a>
        </div>
        <div class="movies">
            @foreach($picks as $id => $film)
                <x-movie-card :id="$id" :film="$film" />
            @endforeach
        </div>
    </section>
</x-cinema>
