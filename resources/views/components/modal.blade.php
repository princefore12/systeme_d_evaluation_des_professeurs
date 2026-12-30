@props([
    'name',
    'title',
    'maxWidth' => 'lg',
    'defaultOpen' => false,
])
@php
    $widths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['lg'];
@endphp
<div x-data="{
        open: @js((bool) $defaultOpen),
        lastFocus: null,
        init() {
            if (this.open) {
                this.$nextTick(() => {
                    const els = this.focusables();
                    if (els.length > 0) els[0].focus();
                });
            }
        },
        focusables() {
            const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])';
            return Array.from(this.$refs.panel?.querySelectorAll(selector) || []).filter((el) => el.offsetParent !== null);
        },
        openModal() {
            if (this.open) return;
            this.lastFocus = document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                const els = this.focusables();
                if (els.length > 0) els[0].focus();
            });
        },
        closeModal() {
            if (!this.open) return;
            this.open = false;
            this.$nextTick(() => {
                if (this.lastFocus && typeof this.lastFocus.focus === 'function') {
                    this.lastFocus.focus();
                }
                this.lastFocus = null;
            });
        },
        trapTab(e) {
            if (!this.open) return;
            const els = this.focusables();
            if (els.length === 0) return;
            const first = els[0];
            const last = els[els.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
     }"
     data-modal-name="{{ $name }}"
     x-show="open"
     x-cloak
     x-transition:leave="transition-opacity duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @open-modal.window="if ($event.detail === $el.dataset.modalName) openModal()"
     @close-modal.window="if (! $event.detail || $event.detail === $el.dataset.modalName) closeModal()"
     @keydown.escape.window="closeModal()"
     @keydown.tab="trapTab($event)"
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-title-{{ $name }}">
    <div x-show="open"
         x-transition:enter="transition-opacity duration-200 ease-[var(--ease-out)] motion-reduce:transition-none"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeModal()"
         class="fixed inset-0 bg-sidebar/55 backdrop-blur-xs"
         aria-hidden="true"></div>

    <div x-ref="panel"
         x-show="open"
         x-transition:enter="transition-[opacity,transform] duration-200 ease-[var(--ease-out)] motion-reduce:transition-none"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition-[opacity,transform] duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="relative z-10 flex max-h-[calc(100vh-2rem)] w-full {{ $maxWidthClass }} flex-col overflow-hidden rounded-2xl border border-border-subtle bg-surface shadow-lg">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-border-subtle bg-surface-subtle/60 px-5 py-4">
            <h2 id="modal-title-{{ $name }}" class="font-display text-base font-bold text-foreground">{{ $title }}</h2>
            <button type="button"
                    @click="closeModal()"
                    aria-label="Fermer la fenêtre"
                    class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5">{{ $slot }}</div>
        @isset($footer)
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-border-subtle bg-surface-subtle/60 px-5 py-3.5">{{ $footer }}</div>
        @endisset
    </div>
</div>
