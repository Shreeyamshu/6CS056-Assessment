<x-cinema :title="$film['title']">
    <article class="feature details page-width">
        <img class="still" src="https://images.metahub.space/background/medium/{{ $id }}/img" alt="" fetchpriority="high">
        <div class="feature-copy">
            <p class="eyebrow">Film details</p>
            <h1 @class(['long' => mb_strlen($film['title']) > 20])>{{ $film['title'] }}</h1>
            <x-film-meta :film="$film" />
            <p class="synopsis">{{ $film['summary'] }}</p>
            <p class="director">Directed by <strong>{{ $film['director'] }}</strong></p>
            <div class="actions">
                <x-trailer :film="$film" />
                <a class="action secondary" href="{{ route('discover') }}">Browse films</a>
            </div>
        </div>
    </article>
    <section class="page-width picks">
        <h2>More like this</h2>
        <div class="movies">
            @foreach($related as $otherId => $other)
                <x-movie-card :id="$otherId" :film="$other" />
            @endforeach
        </div>
    </section>
</x-cinema>
