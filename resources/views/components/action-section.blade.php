<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-6']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <div class="px-4 py-5 sm:p-6"
             style="background: var(--card-bg, #ffffff); border: 1px solid var(--border-color, #d5e0cd); border-radius: 14px; box-shadow: 0 4px 14px rgba(32, 59, 36, 0.04);">
            {{ $content }}
        </div>
    </div>
</div>
