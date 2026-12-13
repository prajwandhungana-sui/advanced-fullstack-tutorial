<aside class="sidebar">
    <div class="logo">
        Task Manager
    </div>
    <nav>
        @auth
        <a href="{{ route('tasks.index') }}"
            class="nav-link {{ request()->routeIs('tasks.index') ? 'active' : '' }}">
            Tasks
        </a>

        @can('manage-all-tasks')
        <a href="{{ route('tasks.create') }}"
            class="nav-link {{ request()->routeIs('tasks.create') ? 'active' : '' }}">
            Create Task
        </a>
        @endcan
        <div class="nav-link">{{ auth()->user()->name }}</div>
        <span class="role-badge role-badge-{{ auth()->user()->isAdmin() ? 'admin' : 'user' }}">
            {{ auth()->user()->isAdmin() ? 'Admin' : 'User' }}
        </span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <x-button type="submit" variant="outline">Log out</x-button>
        </form>
        @endauth

        @guest
        <a href="{{ route('login') }}" class="nav-link">Log in</a>
        <a href="{{ route('register') }}" class="nav-link">Register</a>
        @endguest
    </nav>

</aside>