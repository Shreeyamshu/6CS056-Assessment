<x-layout title="Sign in">
    <h1 id="heading">Welcome back</h1>
    <p class="intro">Sign in to your CineMatch account.</p>
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <x-field name="email" label="Email address" type="email" autocomplete="email" placeholder="you@example.com" maxlength="255" />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" placeholder="Enter your password" />
        <button class="primary" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>
    <p class="switch">New to CineMatch? <a href="{{ route('register') }}">Create an account</a></p>
</x-layout>
