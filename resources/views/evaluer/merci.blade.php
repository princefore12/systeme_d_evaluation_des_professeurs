@extends('layouts.evaluer')
@section('title', 'Merci pour votre participation')

@section('content')
    <section class="rounded-xl border border-success-border bg-surface p-8 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success-muted text-success">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="mt-4 font-serif text-2xl font-bold text-foreground">Toutes vos évaluations ont été enregistrées</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Votre coupon a été définitivement désactivé afin de garantir l’unicité du vote. Aucun lien technique ne permet d’associer votre coupon à vos réponses.
        </p>
        <div class="mt-6">
            <x-button :href="route('evaluer.index')" variant="outline">Retour à l’accueil /evaluer</x-button>
        </div>
    </section>
@endsection
