@props(['variant' => 'neutral'])
@php
    $styles = [
        'neutral' => 'bg-muted text-muted-foreground border-border',
        'primary' => 'bg-primary-muted text-primary border-primary-border',
        'success' => 'bg-success-muted text-success border-success-border',
        'warning' => 'bg-warning-muted text-warning border-warning-border',
        'info' => 'bg-info-muted text-info border-info-border',
        'danger' => 'bg-destructive-muted text-destructive border-destructive-border',
    ];
    $cls = 'inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-semibold '.($styles[$variant] ?? $styles['neutral']);
@endphp
<span {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</span>
