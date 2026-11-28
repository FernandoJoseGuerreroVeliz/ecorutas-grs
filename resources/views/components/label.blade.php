@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-sm', 'style' => 'color: var(--text-titles, #203B24); margin-bottom: 0.25rem;']) }}>
    {{ $value ?? $slot }}
</label>
