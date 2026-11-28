<x-auth.layout title="Login" heading="Welcome Back" subtitle="Login to continue playing & win real rewards">
    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-auth.field icon="user" name="login" placeholder="Mobile Number or Email" autocomplete="username" required maxlength="255" autofocus />

        <x-auth.field icon="lock" name="password" type="password" placeholder="Password" autocomplete="current-password" required />

        <label class="remember">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Remember me</span>
        </label>

        <button type="submit" class="btn-gold">
            <x-auth.icon name="log-in" />
            <span>Login</span>
        </button>
    </form>

    <p class="switch-link">
        Don't have an account?<a href="{{ route('register') }}">Register</a>
    </p>
</x-auth.layout>
