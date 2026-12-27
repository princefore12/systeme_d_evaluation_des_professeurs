<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Back-Office — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background p-4 text-foreground">
    <div class="w-full max-w-md rounded-xl border border-border bg-surface p-7">
        <div class="flex items-center gap-3 border-b-2 border-primary pb-4">
            <img src="{{ asset('images/utt_loko_logo.png') }}" alt="Logo UTT-LOKO" class="h-12 w-auto object-contain">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wide text-primary">UTT-LOKO · Département ITER</p>
                <h1 class="font-serif text-lg font-bold text-foreground">Accès Pilotage &amp; Scolarité</h1>
            </div>
        </div>

        <p class="mt-4 text-xs text-muted-foreground">
            Espace réservé à la <strong>Direction ITER</strong>, aux <strong>Responsables de filière / Évaluateurs désignés</strong>, à la <strong>CIAQ</strong> et au <strong>Service Scolarité</strong>.
            <span class="block mt-1 font-semibold text-foreground">Les enseignants n’ont aucun accès en ligne (remise PDF en entretien).</span>
        </p>

        @if ($errors->any())
            <x-alert variant="danger" class="mt-4">{{ $errors->first() }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-sm font-semibold text-foreground">Identifiant</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                       class="mt-1 w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-foreground">Mot de passe</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="mt-1 w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            </div>

            <div class="flex items-center gap-2">
                <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-border text-primary focus-visible:ring-ring">
                <label for="remember" class="text-xs text-muted-foreground">Maintenir ma session sur cet ordinateur</label>
            </div>

            <x-button type="submit" class="w-full">Se connecter</x-button>
        </form>

        <div class="mt-6 border-t border-border-subtle pt-4 text-center text-xs text-muted-foreground">
            Vous êtes étudiant muni d’un coupon ?
            <a href="{{ route('evaluer.index') }}" class="font-semibold text-primary underline underline-offset-2">Accéder à /evaluer</a>
        </div>
    </div>
</body>
</html>
