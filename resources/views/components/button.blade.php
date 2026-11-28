<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex items-center px-4 py-2 rounded-lg font-semibold text-xs uppercase tracking-widest disabled:opacity-50 transition ease-in-out duration-150',
    'style' => 'background-color: #203B24; color: #ffffff; border: 1px solid #203B24; border-radius: 9px; padding: 0.55rem 1.15rem; cursor: pointer; box-shadow: 0 2px 6px rgba(32, 59, 36, 0.15);'
]) }}>
    {{ $slot }}
</button>
