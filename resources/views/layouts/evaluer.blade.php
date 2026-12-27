<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Évaluation anonyme') — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css', 'resources/js/evaluer.js'])
</head>
<body class="bg-background text-foreground antialiased">
    <header class="border-b-2 border-primary bg-surface">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('evaluer.index') }}" class="flex items-center gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
                <img src="{{ asset('images/utt_loko_logo.png') }}" alt="Logo UTT-LOKO" class="h-10 w-auto shrink-0 object-contain">
                <div class="leading-tight">
                    <span class="block text-xs font-extrabold uppercase tracking-wide text-primary">UTT-LOKO · Département ITER</span>
                    <span class="block text-xs text-muted-foreground">Évaluation anonyme des enseignements</span>
                </div>
            </a>
            <x-badge variant="success">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                </svg>
                100 % Anonyme
            </x-badge>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-6">
        @if (session('purge_storage_key'))
            <script>try { localStorage.removeItem(@json(session('purge_storage_key'))); } catch (e) {}</script>
        @endif
        @if (session('success'))
            <x-alert variant="success" class="mb-4">{{ session('success') }}</x-alert>
        @endif
        @if (session('info'))
            <x-alert variant="info" class="mb-4">{{ session('info') }}</x-alert>
        @endif
        @if ($errors->any())
            <x-alert variant="danger" class="mb-4">
                <p class="font-semibold">Veuillez vérifier les informations saisies :</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto max-w-3xl border-t border-border-subtle px-4 py-5 text-center text-xs text-muted-foreground">
        <p>Conformité Loi ivoirienne n° 2013-450 (ARTCI) : aucun nom, aucun matricule, aucune adresse IP n’est collecté.</p>
        <p class="mt-1">
            <a href="{{ route('evaluer.charte') }}" class="font-semibold text-primary underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
                Charte d’anonymat et objectifs de l’évaluation
            </a>
        </p>
    </footer>
</body>
</html>
