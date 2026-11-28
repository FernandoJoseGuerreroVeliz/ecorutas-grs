@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge([
    'class' => 'eco-profile-input rounded-lg shadow-sm',
    'style' => 'background-color: var(--input-bg, #ffffff); color: var(--text-primary, #1e293b); border: 1px solid var(--border-color, #cbd5e1); border-radius: 10px; padding: 0.58rem 0.85rem; font-size: 0.92rem; transition: border-color 0.15s ease, box-shadow 0.15s ease;'
]) !!}>
