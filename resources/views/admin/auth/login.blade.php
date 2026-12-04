<x-admin.layout title="FLOREX admin sign-in">
    <h1>FLOREX admin</h1>
    <p class="sub">Staff sign-in. Customers sign in with a phone number on the storefront.</p>

    <form method="POST" action="{{ route('admin.login.attempt') }}" style="max-width:380px">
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
            <label><input type="checkbox" name="remember" value="1" style="width:auto"> Remember me</label>
        </p>

        <button type="submit" class="go">Sign in</button>
    </form>
</x-admin.layout>
