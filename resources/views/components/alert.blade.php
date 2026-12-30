@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])
@php
    $styles = [
        'info' => 'border-info-border bg-info-muted text-info',
        'success' => 'border-success-border bg-success-muted text-success',
        'warning' => 'border-warning-border bg-warning-muted text-warning',
        'danger' => 'border-destructive-border bg-destructive-muted text-destructive',
    ];
    $iconPaths = [
        'info' => '<circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>',
        'success' => '<circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.5 9.5"/>',
        'warning' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/>',
        'danger' => '<circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6"/>',
    ];
    $key = array_key_exists($variant, $styles) ? $variant : 'info';
    $cls = 'flex items-start gap-3 rounded-xl border px-4 py-3.5 text-sm shadow-2xs '.$styles[$key];
@endphp
<div role="{{ in_array($key, ['danger', 'warning'], true) ? 'alert' : 'status' }}"
     @if ($dismissible) x-data="{ open: true }" x-show="open" x-transition.opacity.duration.150ms @endif
     {{ $attributes->merge(['class' => $cls]) }}>
    <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $iconPaths[$key] !!}</svg>
    <div class="min-w-0 flex-1 leading-relaxed">
        @if ($title)
            <p class="font-bold">{{ $title }}</p>
            <div class="mt-0.5 text-xs text-foreground/90">{{ $slot }}</div>
        @else
            <div>{{ $slot }}</div>
        @endif
    </div>
    @if ($dismissible)
        <button type="button"
                @click="open = false"
                aria-label="Fermer l’alerte"
                class="-mr-1 -mt-1 flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-current opacity-70 transition-opacity hover:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
