<x-admin-panel title="Moods">
    <div class="row-heading">
        <p class="quantity">Choose which handpicked titles appear when someone selects a mood.</p>
        <a href="{{ route('admin.moods.create') }}">+ New mood</a>
    </div>
    <details class="mb-6" @if($errors->any()) open @endif>
        <summary class="cursor-pointer">Manage genre filters</summary>
        <form class="admin-editor mt-4" method="post" action="{{ route('admin.genres.update') }}">
            @csrf
            @method('PUT')
            <fieldset>
                <legend>Genres shown in Discover</legend>
                <p class="quantity">Hiding a filter keeps its titles and mood matches available.</p>
                <div class="genre-options">
                    @foreach($genres as $genre)
                        <label><input type="checkbox" name="visible[]" value="{{ $genre->id }}" @checked($genre->visible)> {{ $genre->name }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div><button class="action">Save filters</button></div>
        </form>
    </details>
    @forelse($moods as $mood)
        <div class="admin-row">
            <div>
                <strong>{{ $mood->name }}</strong>
                @unless($mood->active)<span class="review-points">Hidden</span>@endunless
                <p class="quantity">{{ $mood->genres->isEmpty() ? 'Original picks' : $mood->genres->pluck('name')->join(' · ') }}</p>
            </div>
            <div class="admin-tools">
                @if($mood->active)
                    <a href="{{ route('discover', ['mood' => $mood->name]) }}">Preview</a>
                @endif
                <a class="action secondary" href="{{ route('admin.moods.edit', $mood) }}" aria-label="Edit {{ $mood->name }}">Edit</a>
            </div>
        </div>
    @empty
        <p>No moods yet. Create a mood to show it on the homepage.</p>
    @endforelse
</x-admin-panel>
