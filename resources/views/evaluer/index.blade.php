@extends('layouts.evaluer')
@section('title', 'Saisie du coupon anonyme')

@section('content')
    <section class="rounded-xl border border-border bg-surface p-6">
        <h1 class="font-serif text-2xl font-bold text-foreground">Évaluer la qualité des enseignements reçus</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Saisissez le <strong>code unique</strong> inscrit sur votre coupon distribué en salle pour accéder aux enseignements ouverts pour votre classe.
            Cette évaluation porte exclusivement sur l’enseignement dispensé (contenu, pédagogie, organisation, infrastructures).
        </p>

        <form method="POST" action="{{ route('evaluer.verifier') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-semibold text-foreground">Code du coupon (ex. ABCD-2345)</label>
                <input id="code" name="code" type="text" value="{{ old('code', $prefillCode) }}"
                       placeholder="XXXX-XXXX" required autofocus autocomplete="off"
                       class="mt-1 w-full rounded-md border border-border bg-background px-4 py-3 text-center font-mono text-xl font-bold uppercase tracking-widest text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            </div>
            <x-button type="submit" size="lg" class="w-full">Accéder à mes formulaires anonymes</x-button>
        </form>
    </section>

    <section class="mt-5 rounded-lg border border-success-border bg-success-muted p-4 text-xs text-success">
        <h2 class="font-bold">Mention légale de protection des données (Loi n° 2013-450 — ARTCI, Art. 28)</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-foreground">
            <li><strong>Responsable du traitement :</strong> Université Tertiaire et Technologique LOKO (UTT-LOKO), Département ITER, Marcory Zone 4C.</li>
            <li><strong>Finalité :</strong> Amélioration continue de la qualité des enseignements, accréditation MESRS/DGQE et dossiers qualitatifs CAMES.</li>
            <li><strong>Anonymat irréversible :</strong> Aucun nom, prénom, matricule, e-mail ni adresse IP n’est enregistré. Votre coupon empêche uniquement le double vote et est détruit automatiquement à la fin de vos réponses.</li>
            <li><strong>Conservation :</strong> Résultats agrégés conservés 5 ans conformément aux cycles d’accréditation CAMES.</li>
        </ul>
    </section>
@endsection
