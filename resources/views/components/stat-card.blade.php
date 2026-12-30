@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'primary',
])
@php
    $topBorders = [
        'primary' => 'border-t-primary',
        'gold' => 'border-t-accent-gold-bright',
        'success' => 'border-t-success',
        'warning' => 'border-t-warning',
        'info' => 'border-t-info',
        'secondary' => 'border-t-secondary',
    ];
    $iconWells = [
        'primary' => 'bg-primary-muted text-primary border-primary-border',
        'gold' => 'bg-accent-gold-muted text-accent-gold border-accent-gold-border',
        'success' => 'bg-success-muted text-success border-success-border',
        'warning' => 'bg-warning-muted text-warning border-warning-border',
        'info' => 'bg-info-muted text-info border-info-border',
        'secondary' => 'bg-muted text-secondary border-border',
    ];
    $topGradients = [
        'primary' => 'from-primary-muted/60 via-surface to-surface',
        'gold' => 'from-accent-gold-muted/70 via-surface to-surface',
        'success' => 'from-success-muted/70 via-surface to-surface',
        'warning' => 'from-warning-muted/70 via-surface to-surface',
        'info' => 'from-info-muted/70 via-surface to-surface',
        'secondary' => 'from-muted/70 via-surface to-surface',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-xl border border-border/80 border-t-3 '.($topBorders[$accent] ?? 'border-t-primary').' bg-gradient-to-b '.($topGradients[$accent] ?? $topGradients['primary']).' p-5 shadow-[var(--shadow-card)] transition-[box-shadow,transform] duration-150 ease-[var(--ease-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-elevated)] motion-reduce:transition-none motion-reduce:hover:translate-y-0']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">{{ $label }}</p>
            <p class="font-display mt-2 text-2xl font-extrabold leading-none text-foreground tabular-nums sm:text-3xl"@if (is_int($value)) data-countup="{{ $value }}"@endif>{{ $value }}</p>
        </div>
        @isset($icon)
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border shadow-2xs {{ $iconWells[$accent] ?? $iconWells['primary'] }}" aria-hidden="true">
                {{ $icon }}
            </div>
        @endisset
    </div>
    @if ($hint)
        <p class="mt-3 border-t border-border-subtle/80 pt-2.5 text-xs leading-snug text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
