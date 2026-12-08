<x-admin.layout title="FLOREX admin sign-in">
    {{-- The lockup carries the wordmark and tagline, so it is the heading itself. --}}
    <h1 class="florex-login-logo">
        <img src="{{ asset(setting('brand.logo') ?: 'images/florex/florex-logo.webp') }}" alt="{{ setting('brand.name') ?: 'FLOREX' }} admin">
    </h1>
    <p class="sub">Staff sign-in. Customers sign in with a phone number on the storefront.</p>

    <form method="POST" action="{{ route('admin.login.attempt') }}" class="card">
        @csrf

        <p>
            <label for="email">Email <span class="req">*</span></label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
        </p>

        <p>
            <label for="password">Password <span class="req">*</span></label>
            <input id="password" name="password" type="password" required>
        </p>

        <p>
            <label><input type="checkbox" name="remember" value="1"> Remember me</label>
        </p>

        <button type="submit" class="go">Sign in</button>
    </form>
</x-admin.layout>
