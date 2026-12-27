@props(['title' => null, 'subtitle' => null])
<div {{ $attributes->merge(['class' => 'rounded-lg border border-border bg-surface']) }}>
    @if ($title)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-foreground">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="p-5">{{ $slot }}</div>
</div>
