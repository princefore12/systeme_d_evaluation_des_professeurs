@props([
    'title' => null,
    'subtitle' => null,
    'padded' => true,
    'badge' => null,
    'accent' => 'none',
])
@php
    $accentStrip = [
        'none' => '',
        'primary' => 'border-t-3 border-t-primary',
        'gold' => 'border-t-3 border-t-accent-gold-bright',
    ];
    $cls = trim('overflow-hidden rounded-xl border border-border/80 bg-surface shadow-[var(--shadow-card)] '.($accentStrip[$accent] ?? ''));
@endphp
<div {{ $attributes->merge(['class' => $cls]) }}>
    @if ($title)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle bg-surface-subtle/70 px-5 py-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold tracking-tight text-foreground">{{ $title }}</h2>
                    @if ($badge)
                        <span class="inline-flex items-center rounded-full border border-border-subtle bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground tabular-nums">{{ $badge }}</span>
                    @endif
                </div>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="{{ $padded ? 'p-5' : '' }}">{{ $slot }}</div>
    @isset($footer)
        <div class="border-t border-border-subtle bg-surface-subtle/70 px-5 py-3 text-xs text-muted-foreground">{{ $footer }}</div>
    @endisset
</div>
