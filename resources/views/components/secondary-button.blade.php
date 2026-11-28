<button {{ $attributes->merge([
    'type' => 'button',
    'class' => 'inline-flex items-center px-4 py-2 rounded-lg font-semibold text-xs uppercase tracking-widest shadow-sm disabled:opacity-25 transition ease-in-out duration-150',
    'style' => 'background-color: #F7F5EE; color: #203B24; border: 1px solid #C5D1BC; border-radius: 9px; padding: 0.52rem 1rem; cursor: pointer;'
]) }}>
    {{ $slot }}
</button>
