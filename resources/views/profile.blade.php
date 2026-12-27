<x-layout title="Edit profile">
    <h1 id="heading">Edit profile</h1>
    <p class="intro">Your display name appears on your reviews.</p>
    <section class="photo-editor" aria-label="Profile photo">
        <div class="photo-summary">
            @if(auth()->user()->avatar_path)
                <img class="profile-photo" src="{{ route('avatar.show') }}" alt="Current profile photo">
            @else
                <span class="profile-photo" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            @endif
            <div>
                <h2>Profile photo</h2>
                <p>Private to you · JPEG, PNG or WebP up to 2 MB</p>
                @if(auth()->user()->avatar_path)
                    <form method="post" action="{{ route('avatar.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button class="photo-remove">Remove photo</button>
                    </form>
                @endif
            </div>
        </div>
        <form id="photo-form" method="post" action="{{ route('avatar.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" aria-label="Choose photo" required>
            @error('avatar')<p class="error" role="alert">{{ $message }}</p>@enderror
            <video class="photo-frame" muted playsinline hidden></video>
            <img class="photo-frame" data-preview alt="New profile photo preview" hidden>
            <button class="photo-button" type="button" data-camera hidden>Use camera</button>
            <button class="photo-button" type="button" data-capture hidden>Take photo</button>
            <button class="photo-button" type="button" data-cancel hidden>Cancel camera</button>
            <button class="photo-button photo-save" type="submit">Save photo</button>
            <p role="status">{{ session('photo_status') }}</p>
        </form>
    </section>
    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')
        <x-field name="name" label="Display name" autocomplete="name" placeholder="Your name" maxlength="255" :value="auth()->user()->name" />
        <x-field name="email" label="Email address" type="email" autocomplete="email" placeholder="you@example.com" maxlength="255" :value="auth()->user()->email" />
        <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" placeholder="Only needed to change email" :required="false" />
        <button class="primary" type="submit">Save changes</button>
    </form>
    <p class="switch"><a href="{{ route('account') }}">Cancel</a></p>
</x-layout>
