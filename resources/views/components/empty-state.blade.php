@props([
    'title',
    'description' => null,
])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-surface-subtle px-6 py-10 text-center']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-full border border-border-subtle bg-muted text-muted-foreground" aria-hidden="true">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
        @endisset
    </div>
    <h3 class="mt-4 text-sm font-bold text-foreground">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-md text-xs leading-relaxed text-muted-foreground">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
