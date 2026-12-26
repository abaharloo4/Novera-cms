@props([
    'size' => 30,
    'showWordmark' => true,
    'subtitle' => null,
    'monochrome' => false,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <svg
        width="{{ $size }}"
        height="{{ $size }}"
        viewBox="0 0 32 32"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
        class="shrink-0"
    >
        <polygon
            points="4,28 4,4 11,4 21,20 21,4 28,4 28,28 21,28 11,12 11,28"
            fill="{{ $monochrome ? 'currentColor' : '#6658E8' }}"
        />
        <polygon
            points="11,4 21,20 21,12 15,4"
            fill="{{ $monochrome ? 'currentColor' : '#C7F36B' }}"
            @if($monochrome) opacity="0.55" @endif
        />
    </svg>
    @if($showWordmark)
        <span class="flex flex-col leading-none">
            <span class="font-display font-bold tracking-wider text-base text-[var(--nv-text)]">NOVERA</span>
            @if($subtitle)
                <span class="text-[11px] font-medium text-[var(--nv-muted)] mt-0.5">{{ $subtitle }}</span>
            @endif
        </span>
    @endif
</span>
