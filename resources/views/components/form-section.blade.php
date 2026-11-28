@props(['submit'])

<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-6']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <form wire:submit="{{ $submit }}">
            <div class="px-4 py-5 sm:p-6"
                 style="background: var(--card-bg, #ffffff); border: 1px solid var(--border-color, #d5e0cd); {{ isset($actions) ? 'border-bottom: none; border-radius: 14px 14px 0 0;' : 'border-radius: 14px;' }} box-shadow: 0 4px 14px rgba(32, 59, 36, 0.04);">
                <div class="grid grid-cols-6 gap-6">
                    {{ $form }}
                </div>
            </div>

            @if (isset($actions))
                <div class="flex items-center justify-end px-4 py-3 text-end sm:px-6"
                     style="background: var(--card-header-bg, #f9fbf7); border: 1px solid var(--border-color, #d5e0cd); border-radius: 0 0 14px 14px;">
                    {{ $actions }}
                </div>
            @endif
        </form>
    </div>
</div>
