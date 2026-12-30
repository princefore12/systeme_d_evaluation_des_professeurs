@props([
    'variant' => 'neutral',
    'dot' => false,
])
@php
    $styles = [
        'neutral' => 'border-border bg-muted text-muted-foreground',
        'primary' => 'border-primary-border bg-primary-muted text-primary',
        'gold' => 'border-accent-gold-border bg-accent-gold-muted text-accent-gold',
        'success' => 'border-success-border bg-success-muted text-success',
        'warning' => 'border-warning-border bg-warning-muted text-warning',
        'info' => 'border-info-border bg-info-muted text-info',
        'danger' => 'border-destructive-border bg-destructive-muted text-destructive',
    ];
    $cls = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-semibold '.($styles[$variant] ?? $styles['neutral']);
@endphp
<span {{ $attributes->merge(['class' => $cls]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
