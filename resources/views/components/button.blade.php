@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
])
@php
    $base = 'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg font-semibold text-center leading-snug [&>svg]:shrink-0 transition-[transform,background-color,border-color,color,opacity] duration-150 ease-[var(--ease-out)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 disabled:active:scale-100 motion-reduce:transition-none motion-reduce:active:scale-100';
    $variants = [
        'primary' => 'bg-primary text-primary-foreground shadow-xs hover:bg-primary-hover active:bg-primary-active',
        'secondary' => 'bg-secondary text-secondary-foreground shadow-xs hover:bg-secondary-hover',
        'gold' => 'border border-accent-gold-border bg-accent-gold-muted text-accent-gold hover:bg-accent-gold hover:text-white',
        'outline' => 'border border-border bg-surface text-foreground shadow-2xs hover:border-muted-foreground/30 hover:bg-muted',
        'ghost' => 'text-muted-foreground hover:bg-muted hover:text-foreground',
        'success' => 'bg-success text-white shadow-xs hover:opacity-95',
        'danger' => 'bg-destructive text-white shadow-xs hover:opacity-95',
    ];
    $sizes = [
        'sm' => 'min-h-8.5 px-3 py-1.5 text-xs',
        'md' => 'min-h-10 px-4 py-2 text-sm',
        'lg' => 'min-h-11 px-4 py-2.5 text-sm sm:px-5 sm:text-base',
    ];
    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
    if ($disabled && $href) {
        $classes .= ' pointer-events-none opacity-50';
    }
@endphp
@if ($href)
    <a href="{{ $disabled ? '#' : $href }}"
       @if ($disabled) aria-disabled="true" tabindex="-1" @endif
       {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}"
            @if ($disabled) disabled @endif
            {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
