@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'help' => null])

@php $id = $attributes->get('id', 'field_'.str_replace(['[', ']', '.'], '_', $name)); @endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold small mb-1">
        {{ $label }} @if($required)<span class="text-danger">*</span>@endif
    </label>
    <input
        id="{{ $id }}"
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }}
    >
    @if($help)
        <div class="form-text small">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
