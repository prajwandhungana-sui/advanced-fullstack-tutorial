<x-layouts.app title="All Tasks">

    <div
        id="task-list"
        data-index-url="{{ route('tasks.index') }}"
        data-can-manage="{{ auth()->user()->can('manage-all-tasks') ? 'true' : 'false' }}">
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

        <x-searchbar id="search" placeholder="Search tasks..." :value="request('search', '')" />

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

                        <tr data-task-row>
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

                                    <button
                                        type="button"
                                        class="btn btn-danger"
                                        data-delete-task-id="{{ $task->id }}">
                                        Delete
                                    </button>
                                    @endcan

                                </div>
                            </td>
                        </tr>

                        @empty

                        <tr data-empty-state>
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

        <nav
            id="task-pagination"
            class="pagination-controls"
            aria-label="Task pagination"
            data-current-page="{{ $tasks->currentPage() }}"
            @if(!$tasks->hasPages()) hidden @endif>
            <a
                class="pagination-link"
                data-pagination-previous
                data-page="{{ max(1, $tasks->currentPage() - 1) }}"
                href="{{ $tasks->url(max(1, $tasks->currentPage() - 1)) }}"
                @if($tasks->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>
                Previous
            </a>

            <span class="pagination-summary" data-pagination-summary aria-live="polite">
                @if($tasks->total() === 0)
                No tasks
                @else
                Showing {{ $tasks->firstItem() }} to {{ $tasks->lastItem() }} of {{ $tasks->total() }} tasks
                @endif
            </span>

            <a
                class="pagination-link"
                data-pagination-next
                data-page="{{ min($tasks->lastPage(), $tasks->currentPage() + 1) }}"
                href="{{ $tasks->url(min($tasks->lastPage(), $tasks->currentPage() + 1)) }}"
                @if(!$tasks->hasMorePages()) aria-disabled="true" tabindex="-1" @endif>
                Next
            </a>
        </nav>

        <x-modal id="task-modal" />
    </div>

    @push('scripts')
    <script src="{{ asset('js/tasks.js') }}" defer></script>
    @endpush

</x-layouts.app>