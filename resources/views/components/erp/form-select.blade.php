@props(['name', 'label', 'required' => false, 'placeholder' => 'Select...'])

@php $id = $attributes->get('id', 'field_'.str_replace(['[', ']', '.'], '_', $name)); @endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold small mb-1">
        {{ $label }} @if($required)<span class="text-danger">*</span>@endif
    </label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => 'form-select'.($errors->has($name) ? ' is-invalid' : '')]) }}
    >
        @if($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        {{ $slot }}
    </select>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
