<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Administration') — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-background text-foreground antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        <!-- Barre latérale back-office -->
        <aside class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col border-r border-border bg-secondary text-secondary-foreground transition-transform lg:static lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex items-center gap-3 border-b border-white/10 px-4 py-4">
                <img src="{{ asset('images/utt_loko_logo.png') }}" alt="Logo UTT-LOKO" class="h-10 w-auto shrink-0 rounded bg-white p-1 object-contain">
                <div class="min-w-0">
                    <p class="truncate text-xs font-extrabold uppercase tracking-wide text-white">UTT-LOKO · ITER</p>
                    <p class="truncate text-xs text-slate-300">Pilotage Qualité &amp; CAMES</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm" aria-label="Navigation principale">
                @php
                    $u = auth()->user();
                    $navItem = fn (string $routeName, string $pattern): string => request()->routeIs($pattern)
                        ? 'flex items-center gap-2.5 rounded-md bg-primary px-3 py-2 font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white'
                        : 'flex items-center gap-2.5 rounded-md px-3 py-2 text-slate-200 hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white';
                @endphp

                <a href="{{ route('admin.dashboard') }}" class="{{ $navItem('admin.dashboard', 'admin.dashboard') }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Tableau de bord
                </a>

                <a href="{{ route('admin.campagnes.index') }}" class="{{ $navItem('admin.campagnes.index', 'admin.campagnes.*') }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Campagnes &amp; Jetons
                </a>

                @if ($u->hasRole('admin_scolarite', 'direction_iter', 'evaluateur_responsable'))
                    <a href="{{ route('admin.fiches-sequences.index') }}" class="{{ $navItem('admin.fiches-sequences.index', 'admin.fiches-sequences.*') }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12l2 2 4-4"/></svg>
                        Fiches de séquence
                    </a>
                @endif

                @if ($u->hasRole('admin_scolarite', 'direction_iter'))
                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Scolarité (Q8)</div>
                    <a href="{{ route('admin.referentiel.index') }}" class="{{ $navItem('admin.referentiel.index', 'admin.referentiel.*') }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                        Référentiel ITER
                    </a>
                    <a href="{{ route('admin.imports.index') }}" class="{{ $navItem('admin.imports.index', 'admin.imports.*') }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                        Imports CSV / Excel
                    </a>
                @endif

                @if ($u->hasRole('direction_iter', 'evaluateur_responsable', 'ciaq'))
                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Qualité &amp; CAMES</div>
                    @if ($u->isDirection())
                        <a href="{{ route('admin.designations.index') }}" class="{{ $navItem('admin.designations.index', 'admin.designations.*') }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
                            Désignations 139.2025
                        </a>
                    @endif
                    @if ($u->hasRole('direction_iter', 'evaluateur_responsable'))
                        <a href="{{ route('admin.syntheses.index') }}" class="{{ $navItem('admin.syntheses.index', 'admin.syntheses.*') }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 10-16 0"/></svg>
                            Synthèses CAMES
                        </a>
                    @endif
                    <a href="{{ route('admin.pdca.index') }}" class="{{ $navItem('admin.pdca.index', 'admin.pdca.*') }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 11-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                        Plans PDCA (C.1.4.6.5)
                    </a>
                @endif

                @if ($u->hasRole('admin_scolarite', 'direction_iter'))
                    <a href="{{ route('admin.audit.index') }}" class="{{ $navItem('admin.audit.index', 'admin.audit.*') }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Journal Audit (Art. 41)
                    </a>
                @endif
            </nav>

            <div class="border-t border-white/10 p-4 text-xs">
                <p class="font-semibold text-white">{{ $u->nom_complet }}</p>
                <p class="text-slate-300">{{ $u->roleLabel() }}</p>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full cursor-pointer rounded-md border border-white/25 px-3 py-1.5 text-center font-semibold text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        Déconnexion
                    </button>
                </form>
            </div>
        </aside>

        <!-- Zone principale -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-border bg-surface px-4 py-3 lg:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="rounded-md border border-border p-1.5 text-foreground lg:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Ouvrir le menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                    </button>
                    <div>
                        <h1 class="font-serif text-lg font-bold text-foreground">@yield('header', 'Tableau de bord')</h1>
                        @hasSection('subheader')
                            <p class="text-xs text-muted-foreground">@yield('subheader')</p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <x-badge variant="primary">CAMES 2024–2028 · ARTCI</x-badge>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                @if (session('success'))
                    <x-alert variant="success" class="mb-4">{{ session('success') }}</x-alert>
                @endif
                @if (session('warning'))
                    <x-alert variant="warning" class="mb-4">{{ session('warning') }}</x-alert>
                @endif
                @if (session('info'))
                    <x-alert variant="info" class="mb-4">{{ session('info') }}</x-alert>
                @endif
                @if ($errors->any())
                    <x-alert variant="danger" class="mb-4">
                        <p class="font-semibold">Opération refusée :</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
