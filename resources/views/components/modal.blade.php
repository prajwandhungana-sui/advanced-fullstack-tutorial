@props(['id'])

<div id="{{ $id }}" class="modal" aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <div class="modal-header">
            <h2 id="{{ $id }}-title">Confirm Deletion?</h2>
            <button type="button" class="modal-close" aria-label="Close dialog" data-modal-close>
                &times;
            </button>
        </div>

        <div class="modal-body"></div>
    </div>
</div>