<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Évaluation anonyme') — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css', 'resources/js/evaluer.js'])
</head>
<body class="bg-canvas-grid flex min-h-screen flex-col text-foreground antialiased">
    <div class="h-1 w-full bg-gradient-to-r from-primary via-accent-gold-bright to-primary" aria-hidden="true"></div>

    <header class="sticky top-0 z-20 border-b border-border/70 bg-surface/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('evaluer.index') }}"
               class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                <img src="{{ asset('images/utt_loko_logo.png') }}"
                     alt="Logo UTT-LOKO"
                     class="h-10 w-auto shrink-0 rounded-lg bg-surface object-contain p-0.5 ring-1 ring-border-subtle shadow-2xs">
                <div class="min-w-0 leading-tight">
                    <span class="block truncate text-xs font-extrabold uppercase tracking-wider text-primary">
                        <span class="sm:hidden">UTT-LOKO · ITER</span>
                        <span class="hidden sm:inline">UTT-LOKO · Département ITER</span>
                    </span>
                    <span class="block truncate text-[11px] text-muted-foreground sm:text-xs">
                        <span class="sm:hidden">Évaluation anonyme</span>
                        <span class="hidden sm:inline">Urne d’évaluation anonyme · Campus Marcory</span>
                    </span>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2">
                <x-badge variant="success" :dot="true" class="shrink-0">
                    <span class="hidden sm:inline">100 % Anonyme · ARTCI</span>
                    <span class="sm:hidden">Anonyme</span>
                </x-badge>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-9 lg:py-11">
        @if (session('purge_storage_key'))
            <script>try { var k = @json(session('purge_storage_key')); sessionStorage.removeItem(k); localStorage.removeItem(k); } catch (e) {}</script>
        @endif
        @if (session('success'))
            <x-alert variant="success" dismissible class="mx-auto mb-5 max-w-3xl">{{ session('success') }}</x-alert>
        @endif
        @if (session('info'))
            <x-alert variant="info" dismissible class="mx-auto mb-5 max-w-3xl">{{ session('info') }}</x-alert>
        @endif
        @if ($errors->any() && ! View::hasSection('suppress_global_errors'))
            <x-alert variant="danger" title="Veuillez vérifier les informations saisies" class="mx-auto mb-5 max-w-3xl">
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @yield('content')
    </main>

    <footer class="mt-auto border-t border-border/70 bg-surface/95">
        <div class="mx-auto max-w-6xl px-4 py-5 sm:px-6">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div class="flex items-center gap-2.5 rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5 text-xs text-foreground">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary-muted text-primary" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                    <span class="font-semibold">Zéro identité ni adresse IP</span>
                </div>
                <div class="flex items-center gap-2.5 rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5 text-xs text-foreground">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-accent-gold-muted text-accent-gold" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path stroke-linecap="round" d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    </span>
                    <span class="font-semibold">Jeton haché SHA-256</span>
                </div>
                <div class="flex items-center gap-2.5 rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5 text-xs text-foreground">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-muted text-secondary" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                    </span>
                    <span class="font-semibold">Seuil k-anonymat N ≥ 5</span>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                <p>Conformité Loi ivoirienne n° 2013-450 (ARTCI) · Université Tertiaire et Technologique LOKO</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('evaluer.charte') }}"
                       class="font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
                        Charte d’anonymat et objectifs
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
