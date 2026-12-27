@props(['label', 'value', 'hint' => null, 'accent' => 'primary'])
@php
    $topBorders = [
        'primary' => 'border-t-primary',
        'success' => 'border-t-success',
        'warning' => 'border-t-warning',
        'info' => 'border-t-info',
        'secondary' => 'border-t-secondary',
    ];
@endphp
<div class="rounded-lg border border-border border-t-4 {{ $topBorders[$accent] ?? 'border-t-primary' }} bg-surface p-4">
    <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ $label }}</p>
    <p class="mt-1 font-serif text-2xl font-bold text-foreground">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
