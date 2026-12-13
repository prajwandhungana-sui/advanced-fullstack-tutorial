<x-layouts.app title="All Tasks">

    <x-page-header
        title="All Tasks"
        description="Manage and track your tasks">
        @can('manage-all-tasks')
        <a href="{{ route('tasks.create') }}"
            class="btn btn-primary">
            + Create Task
        </a>
        @endcan
    </x-page-header>

    @if(session('success'))
    <x-alert>
        {{ session('success') }}
    </x-alert>
    @endif

    @if(session('error'))
    <x-alert>
        {{ session('error') }}
    </x-alert>
    @endif

    <div class="card">

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Owner</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($tasks as $task)

                    <tr>
                        <td>
                            <strong>{{ $task->title }}</strong>
                        </td>

                        <td>{{ $task->user?->name ?? 'Unknown' }}</td>

                        <td>
                            <span class="badge badge-{{ $task->status }}">
                                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                            </span>
                        </td>

                        <td>
                            {{ $task->due_date?->format('M d, Y') ?? 'Not set' }}
                        </td>

                        <td>
                            <div class="actions">

                                <a href="{{ route('tasks.show', $task) }}"
                                    class="btn btn-outline">
                                    View
                                </a>

                                @can('manage-task', $task)
                                <a href="{{ route('tasks.edit', $task) }}"
                                    class="btn btn-secondary">
                                    Edit
                                </a>

                                <form action="{{ route('tasks.destroy', $task) }}"
                                    method="POST"
                                    onsubmit="return confirm('Delete this task?')">

                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-danger">
                                        Delete
                                    </button>

                                </form>
                                @endcan

                            </div>
                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <h3>No tasks found</h3>
                                @can('manage-all-tasks')
                                <p>Create your first task to get started.</p>
                                @else
                                <p>There are no tasks to view yet.</p>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</x-layouts.app>