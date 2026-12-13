<x-layouts.app title="Log in">
    <section class="auth-page">
        <div class="auth-brand"><span class="auth-brand-mark">T</span> Task Manager</div>
        <x-page-header title="Welcome back" description="Admins and users sign in here with their own account." />
        <div class="card auth-card">
            <form action="{{ route('login') }}" method="POST">
                @csrf
                <x-form.input label="Email address" name="email" type="email" autocomplete="email" autofocus />
                <x-form.input label="Password" name="password" type="password" autocomplete="current-password" />
                <div class="remember-row">
                    <label class="remember-label">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>Remember me</span>
                    </label>
                    <span class="secure-note">Secure sign in</span>
                </div>
                <x-button type="submit" class="auth-submit">Sign in</x-button>
                <p class="auth-switch">New to Task Manager? <a href="{{ route('register') }}">Create an account</a></p>
            </form>
        </div>
        <p class="auth-footnote">Your role and available task actions appear after you sign in.</p>
    </section>
</x-layouts.app>
