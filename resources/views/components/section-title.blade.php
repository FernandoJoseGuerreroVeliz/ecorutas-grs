<div class="md:col-span-1 flex justify-between">
    <div class="px-4 sm:px-0">
        <h3 style="font-size: 1.08rem; font-weight: 700; color: var(--text-titles, #203B24); margin: 0;">{{ $title }}</h3>

        <p style="margin-top: 0.35rem; font-size: 0.86rem; color: var(--text-subtitles, #5C6B5E); line-height: 1.45;">
            {{ $description }}
        </p>
    </div>

    <div class="px-4 sm:px-0">
        {{ $aside ?? '' }}
    </div>
</div>
