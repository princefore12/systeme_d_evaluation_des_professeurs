<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Administration') — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-canvas-grid text-foreground antialiased"
      x-data="adminShell()"
      @keydown.escape.window="sidebarOpen = false">
    @php
        $u = auth()->user();
        $initials = \Illuminate\Support\Str::upper(
            collect(explode(' ', trim((string) $u->nom_complet)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => \Illuminate\Support\Str::substr($part, 0, 1))
                ->implode('')
        );
        $navItem = fn (string $pattern): string => request()->routeIs($pattern)
            ? 'group flex items-center gap-3 rounded-lg border-l-2 border-accent-gold-bright bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/10 shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright'
            : 'group flex items-center gap-3 rounded-lg border-l-2 border-transparent px-3.5 py-2.5 text-sm font-medium text-sidebar-muted transition-colors hover:bg-white/[0.06] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright';
    @endphp

    <div class="flex min-h-screen">
        <!-- Voile mobile -->
        <div x-show="sidebarOpen"
             x-cloak
             x-transition:enter="transition-opacity duration-200 ease-[var(--ease-out)] motion-reduce:transition-none"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 z-30 bg-sidebar/60 backdrop-blur-xs lg:hidden"
             aria-hidden="true"></div>

        <!-- Barre latérale exécutive ardoise profonde avec éclairage institutionnel -->
        <aside id="admin-sidebar"
               class="bg-authority-panel fixed inset-y-0 left-0 z-40 flex w-68 flex-col border-r border-white/10 text-sidebar-foreground -translate-x-full invisible lg:translate-x-0 lg:visible transition-[transform,visibility] duration-200 ease-[var(--ease-drawer)] motion-reduce:transition-none"
               :class="{
                   'translate-x-0 visible': sidebarOpen,
                   '-translate-x-full invisible': !sidebarOpen,
                   'lg:translate-x-0 lg:visible': desktopSidebarOpen,
                   'lg:-translate-x-full lg:invisible': !desktopSidebarOpen,
               }"
               aria-label="Barre latérale d’administration">
            <div class="h-1 w-full bg-gradient-to-r from-primary via-accent-gold-bright to-primary" aria-hidden="true"></div>

            <div class="flex items-center justify-between gap-3 border-b border-white/10 px-4 py-4">
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                    <img src="{{ asset('images/utt_loko_logo.png') }}"
                         alt="Logo UTT-LOKO"
                         class="h-10 w-auto shrink-0 rounded-lg bg-surface p-1 object-contain shadow-xs ring-1 ring-accent-gold-bright/40">
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-xs font-extrabold uppercase tracking-wider text-white">UTT-LOKO · ITER</p>
                        <p class="mt-0.5 truncate text-[11px] font-medium text-accent-gold-border">Pilotage Qualité &amp; CAMES</p>
                    </div>
                </a>
                <button type="button"
                        @click="closeSidebar()"
                        aria-label="Fermer le menu"
                        title="Replier le menu"
                        class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-sidebar-muted hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Navigation principale">
                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-widest text-sidebar-muted/80">Pilotage &amp; Collecte</p>
                    <a href="{{ route('admin.dashboard') }}" class="{{ $navItem('admin.dashboard') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        <span>Tableau de bord</span>
                    </a>
                    <a href="{{ route('admin.campagnes.index') }}" class="{{ $navItem('admin.campagnes.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <span>Campagnes &amp; Jetons</span>
                    </a>
                    <a href="{{ route('admin.fiches-sequences.index') }}" class="{{ $navItem('admin.fiches-sequences.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 13l2 2 4-4"/></svg>
                        <span>Fiches de séquence</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-widest text-sidebar-muted/80">Scolarité &amp; Données</p>
                    <a href="{{ route('admin.referentiel.index') }}" class="{{ $navItem('admin.referentiel.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                        <span>Référentiel ITER</span>
                    </a>
                    <a href="{{ route('admin.imports.index') }}" class="{{ $navItem('admin.imports.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                        <span>Imports CSV / Excel</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-widest text-sidebar-muted/80">Qualité &amp; CAMES</p>
                    @if ($u->isDirection())
                        <a href="{{ route('admin.designations.index') }}" class="{{ $navItem('admin.designations.*') }}">
                            <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path stroke-linecap="round" d="M14 2v6h6M16 13H8M16 17H8"/></svg>
                            <span>Désignations 139.2025</span>
                        </a>
                    @endif
                    <a href="{{ route('admin.syntheses.index') }}" class="{{ $navItem('admin.syntheses.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 12h6M9 16h6M13 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V10l-7-7z"/><path d="M13 3v7h7"/></svg>
                        <span>Synthèses CAMES</span>
                    </a>
                    <a href="{{ route('admin.pdca.index') }}" class="{{ $navItem('admin.pdca.*') }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-3-6.7L21 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v5h-5"/></svg>
                        <span>Plans PDCA (C.1.4.6.5)</span>
                    </a>
                </div>

                @if ($u->isDirection())
                    <div class="space-y-1">
                        <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-widest text-sidebar-muted/80">Gouvernance &amp; Sécurité</p>
                        @if (Route::has('admin.users.index'))
                            <a href="{{ route('admin.users.index') }}" class="{{ $navItem('admin.users.*') }}">
                                <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                                <span>Comptes &amp; Accès RBAC</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.audit.index') }}" class="{{ $navItem('admin.audit.*') }}">
                            <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                            <span>Journal Audit (Art. 41)</span>
                        </a>
                    </div>
                @endif
            </nav>

            <div class="border-t border-white/10 bg-black/15 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold tracking-wide text-white ring-2 ring-accent-gold-bright/50" aria-hidden="true">
                        {{ $initials ?: 'UT' }}
                    </div>
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate text-sm font-semibold text-white">{{ $u->nom_complet }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-sidebar-muted">
                            {{ $u->roleLabel() }}
                            @if ($u->filiere) · {{ $u->filiere->code }} @endif
                        </p>
                    </div>
                </div>

                <div class="mt-3.5 space-y-2">
                    @if (Route::has('admin.profil.edit'))
                        <a href="{{ route('admin.profil.edit') }}"
                           class="flex min-h-9 w-full items-center justify-center gap-2 rounded-lg border border-white/15 bg-white/[0.04] px-3 py-1.5 text-xs font-semibold text-sidebar-foreground transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M6 20v-1a4 4 0 014-4h4a4 4 0 014 4v1"/></svg>
                            <span>Mon profil &amp; mot de passe</span>
                        </a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="flex min-h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-white/20 bg-white/[0.05] px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:border-primary-border/40 hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                            <span>Déconnexion</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Zone principale -->
        <div class="flex min-w-0 flex-1 flex-col lg:pl-68 transition-[padding] duration-200 ease-[var(--ease-drawer)] motion-reduce:transition-none"
             :class="{ 'lg:pl-68': desktopSidebarOpen, 'lg:pl-0': !desktopSidebarOpen }">
            <header class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 border-b border-border/70 bg-surface/90 px-4 py-3 backdrop-blur-md lg:px-7">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button"
                            data-sidebar-toggle
                            @click="toggleSidebar()"
                            :aria-expanded="isSidebarExpanded().toString()"
                            aria-controls="admin-sidebar"
                            :aria-label="isSidebarExpanded() ? 'Fermer le menu' : 'Ouvrir le menu'"
                            :title="isSidebarExpanded() ? 'Masquer le menu latéral' : 'Afficher le menu latéral'"
                            class="flex min-h-10 min-w-10 cursor-pointer items-center justify-center rounded-lg border border-border bg-surface text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <p class="hidden text-[11px] font-semibold uppercase tracking-wider text-muted-foreground sm:block">
                            UTT-LOKO ITER <span class="mx-1 text-border">/</span> Administration
                        </p>
                        <h1 class="font-display truncate text-lg font-bold leading-snug text-foreground sm:text-xl">@yield('header', 'Tableau de bord')</h1>
                        @hasSection('subheader')
                            <p class="truncate text-xs text-muted-foreground">@yield('subheader')</p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="neutral" class="hidden xl:inline-flex">Année 2026–2027</x-badge>
                    <x-badge variant="primary" class="hidden md:inline-flex">{{ $u->roleLabel() }}</x-badge>
                    <x-badge variant="gold" :dot="true">CAMES 2024–2028 · ARTCI</x-badge>
                    <a href="{{ route('evaluer.index') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="hidden min-h-8.5 items-center gap-1.5 rounded-lg border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-foreground shadow-2xs transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:inline-flex">
                        <span>Ouvrir l’urne étudiante</span>
                        <svg class="h-3.5 w-3.5 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-5 lg:p-7">
                @if (session('success'))
                    <x-alert variant="success" dismissible class="mb-5">{{ session('success') }}</x-alert>
                @endif
                @if (session('warning'))
                    <x-alert variant="warning" dismissible class="mb-5">{{ session('warning') }}</x-alert>
                @endif
                @if (session('info'))
                    <x-alert variant="info" dismissible class="mb-5">{{ session('info') }}</x-alert>
                @endif
                @if ($errors->any())
                    <x-alert variant="danger" title="Opération refusée" class="mb-5">
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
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
