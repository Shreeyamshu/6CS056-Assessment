<x-layout title="Edit profile">
    <h1 id="heading">Edit profile</h1>
    <p class="intro">Your display name appears on your reviews.</p>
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
