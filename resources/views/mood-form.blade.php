<x-admin-panel :title="$mood->exists ? 'Edit mood' : 'New mood'">
    <form class="admin-editor" method="post" action="{{ $mood->exists ? route('admin.moods.update', $mood) : route('admin.moods.store') }}">
        @csrf
        @if($mood->exists)
            @method('PUT')
        @endif
        <label>Name
            <input type="text" name="name" value="{{ old('name', $mood->name) }}" maxlength="40" required>
        </label>
        <label>Description (optional)
            <input type="text" name="description" value="{{ old('description', $mood->description) }}" maxlength="255">
        </label>
        <fieldset>
            <legend>Match any of these genres</legend>
            <p class="quantity">{{ $mood->original_tag ? 'Leave all unchecked to keep the original picks.' : 'Choose at least one genre.' }}</p>
            @php
                $chosen = $errors->any() ? (array) old('genres', []) : $mood->genres->modelKeys();
            @endphp
            <div class="genre-options">
                @foreach($genres as $genre)
                    <label><input type="checkbox" name="genres[]" value="{{ $genre->id }}" @checked(in_array($genre->id, $chosen))> {{ $genre->name }}</label>
                @endforeach
            </div>
        </fieldset>
        <input type="hidden" name="active" value="0">
        <label><input type="checkbox" name="active" value="1" @checked(old('active', $mood->active ?? true))> Show on the homepage and in Discover</label>
        <div class="admin-tools">
            <button class="action">Save mood</button>
            <a href="{{ route('admin.moods.index') }}">Cancel</a>
        </div>
    </form>
    @if($mood->exists)
        <details class="review-delete">
            <summary>Delete mood</summary>
            <form method="post" action="{{ route('admin.moods.destroy', $mood) }}">
                @csrf
                @method('DELETE')
                <p>Delete “{{ $mood->name }}” and its genre links? All titles will stay in the catalogue.</p>
                <button class="action secondary mt-4">Confirm deletion</button>
            </form>
        </details>
    @endif
</x-admin-panel>
