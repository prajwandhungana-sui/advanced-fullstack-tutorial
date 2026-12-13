<x-layouts.app title="Register">
    <section class="auth-page">
        <div class="auth-brand"><span class="auth-brand-mark">T</span> Task Manager</div>
        <x-page-header title="Create your account" description="A clearer way to plan, track, and finish your work." />
        <div class="card auth-card">
            <form action="{{ route('register') }}" method="POST">
                @csrf
                <x-form.input label="Your name" name="name" autocomplete="name" />
                <x-form.input label="Email address" name="email" type="email" autocomplete="email" />
                <x-form.input label="Password" name="password" type="password" autocomplete="new-password" />
                <x-form.input label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" />
                <x-button type="submit" class="auth-submit">Create account</x-button>
                <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
            </form>
        </div>
        <p class="auth-footnote">New accounts start as User. To grant admin access, run <code>php artisan app:make-admin your-email@example.com</code> in the project terminal.</p>
    </section>
</x-layouts.app>
