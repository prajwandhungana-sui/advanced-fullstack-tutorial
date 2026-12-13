@props([
    'id',
    'placeholder' => 'Search...',
    'value' => '',
])

<div class="searchbar">
    <label class="form-label" for="{{ $id }}">Search tasks</label>
    <input
        id="{{ $id }}"
        type="search"
        class="form-control"
        placeholder="{{ $placeholder }}"
        value="{{ $value }}"
        autocomplete="off">
</div>