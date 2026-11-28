@props(['on'])

<div x-data="{ shown: false, timeout: null }"
    x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2000); })"
    x-show.transition.out.opacity.duration.1500ms="shown"
    x-transition:leave.opacity.duration.1500ms
    style="display: none; color: #166534; font-weight: 600;"
    {{ $attributes->merge(['class' => 'text-sm']) }}>
    {{ $slot->isEmpty() ? 'Guardado.' : $slot }}
</div>
