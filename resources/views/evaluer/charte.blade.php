@extends('layouts.evaluer')
@section('title', 'Charte d’anonymat ARTCI')

@section('content')
    <div class="mb-4">
        <a href="{{ route('evaluer.index') }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour à /evaluer</a>
    </div>

    <x-card title="Charte d’anonymat, déontologie & objectifs de l’évaluation" subtitle="UTT-LOKO — Département ITER · Conformité Loi n° 2013-450 (ARTCI) & CAMES CCI 2024–2028">
        <div class="space-y-4 text-sm leading-relaxed text-foreground">
            <div>
                <h3 class="font-bold text-primary">1. Finalité exclusivement pédagogique</h3>
                <p class="mt-1 text-muted-foreground">Cette plateforme évalue <strong>la qualité de l’enseignement dispensé et reçu</strong> (contenu, déroulement, supports, travaux pratiques, organisation et infrastructures). Elle ne sert jamais à classer ni à sanctionner automatiquement les enseignants.</p>
            </div>
            <div>
                <h3 class="font-bold text-primary">2. Séparation physique et absence totale d’identité étudiante</h3>
                <p class="mt-1 text-muted-foreground">Aucune table d’étudiants ni aucun matricule n’existe dans le système. Votre coupon jetable est stocké uniquement sous forme d’empreinte cryptographique <code>SHA-256</code>. Les bulletins anonymes reçoivent un identifiant aléatoire <code>UUID v4</code> sans adresse IP ni heure précise.</p>
            </div>
            <div>
                <h3 class="font-bold text-primary">3. Protection des petits effectifs (k-anonymat)</h3>
                <p class="mt-1 text-muted-foreground">Les statistiques détaillées et les commentaires libres ne sont visibles que si au moins <strong>5 répondants</strong> (seuil par défaut) se sont exprimés sur un même enseignement.</p>
            </div>
            <div>
                <h3 class="font-bold text-primary">4. Conservation & souveraineté des données</h3>
                <p class="mt-1 text-muted-foreground">Les données agrégées sont hébergées localement / dans l’espace CEDEAO (Art. 26 Loi n° 2013-450) et archivées 5 ans conformément aux cycles d’évaluation du CAMES.</p>
            </div>
        </div>
    </x-card>
@endsection
