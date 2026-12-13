<form
    id="delete-confirmation"
    method="POST"
    action="{{ route('tasks.destroy', $task) }}"
    data-task-id="{{ $task->id }}">
    @csrf
    @method('DELETE')

    <p>Are you sure you want to delete this task?</p>

    <div class="detail-label">Task</div>
    <div class="detail-value">{{ $task->title }}</div>

    <p>This action cannot be undone.</p>

    <div class="actions">
        <button id="delete-button" type="submit" class="btn btn-danger">
            Yes, Delete
        </button>
        <button type="button" class="btn btn-secondary" data-modal-close>
            Cancel
        </button>
    </div>
</form>
