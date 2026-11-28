@props(['id' => null, 'maxWidth' => null])

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="px-6 py-4" style="background: var(--card-bg, #ffffff);">
        <div class="text-lg font-bold" style="color: var(--text-titles, #203B24);">
            {{ $title }}
        </div>

        <div class="mt-4 text-sm" style="color: var(--text-body, #334155);">
            {{ $content }}
        </div>
    </div>

    <div class="flex flex-row justify-end px-6 py-4 text-end" style="background: var(--card-header-bg, #f9fbf7); border-top: 1px solid var(--border-color, #d5e0cd);">
        {{ $footer }}
    </div>
</x-modal>
