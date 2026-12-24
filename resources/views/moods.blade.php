<x-admin-panel title="Moods">
    <div class="row-heading">
        <p class="quantity">Choose which handpicked titles appear when someone selects a mood.</p>
        <a href="{{ route('admin.moods.create') }}">+ New mood</a>
    </div>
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
