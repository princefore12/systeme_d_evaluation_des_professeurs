@props(['variant' => 'info'])
@php
    $styles = [
        'info' => 'border-info-border bg-info-muted text-info',
        'success' => 'border-success-border bg-success-muted text-success',
        'warning' => 'border-warning-border bg-warning-muted text-warning',
        'danger' => 'border-destructive-border bg-destructive-muted text-destructive',
    ];
    $cls = 'rounded-md border px-4 py-3 text-sm '.($styles[$variant] ?? $styles['info']);
@endphp
<div role="alert" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</div>
