<x-layout title="Create account">
    <h1 id="heading">Create an account</h1>
    <p class="intro">Join CineMatch to get started.</p>
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        <x-field name="name" label="Name" autocomplete="name" placeholder="Your name" maxlength="255" />
        <x-field name="email" label="Email address" type="email" autocomplete="email" placeholder="you@example.com" maxlength="255" />
        <x-field name="password" label="Password" type="password" autocomplete="new-password" placeholder="At least 8 characters" minlength="8" maxlength="72" />
        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" placeholder="Repeat your password" minlength="8" maxlength="72" />
        <button class="primary" type="submit">Create account <span aria-hidden="true">→</span></button>
    </form>
    <p class="switch">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
</x-layout>
