<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Consolidé CIAQ — {{ $campagne->titre }}</title>
    <style>
        @page { margin: 11mm 10mm 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.4pt; color: #0F172A; line-height: 1.3; }
        .head { width: 100%; border-bottom: 2px solid #7F1D1D; padding-bottom: 5px; margin-bottom: 8px; }
        .head td { vertical-align: middle; }
        .logo { height: 36px; }
        h1 { font-size: 11.5pt; color: #7F1D1D; margin: 0 0 2px 0; }
        h2 { font-size: 9pt; color: #FFFFFF; background: #1E293B; padding: 3.5px 7px; margin: 9px 0 4px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.data th { background: #F1F5F9; border: 0.5pt solid #94A3B8; padding: 3px 4px; font-size: 6.7pt; text-align: left; }
        table.data td { border: 0.5pt solid #CBD5E1; padding: 2.8px 4px; font-size: 6.6pt; vertical-align: top; }
        .badge-warn { color: #B45309; font-weight: bold; }
        .badge-ok { color: #166534; font-weight: bold; }
        .foot { margin-top: 8px; border-top: 0.5pt solid #CBD5E1; padding-top: 3px; font-size: 6.2pt; color: #475569; text-align: center; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 10%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="UTT-LOKO" class="logo">
                @endif
            </td>
            <td style="width: 90%;">
                <h1>Rapport Consolidé Direction ITER &amp; Cellule Qualité CIAQ (MESRS / DGQE C.1.4.6.4 &amp; C.1.4.6.5)</h1>
                <div style="font-size: 7.2pt; color: #475569;">
                    Campagne : <strong>{{ $campagne->titre }}</strong> · Année {{ $campagne->anneeAcademique->libelle }} ·
                    Périmètre : <strong>{{ $filiere ? $filiere->intitule.' ('.$filiere->code.')' : 'Département ITER complet' }}</strong> · Édité le {{ $generatedAt }}
                </div>
            </td>
        </tr>
    </table>

    <h2>1. Synthèse croisée Volet A (retours anonymes étudiants) &amp; Fiches de séquence</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 8%;">Classe</th>
                <th style="width: 9%;">Code ECUE</th>
                <th style="width: 24%;">Intitulé</th>
                <th style="width: 14%;">Enseignant (EDT)</th>
                <th style="width: 11%;">Participation (N/E)</th>
                <th style="width: 8%;">Moy. /4</th>
                <th style="width: 12%;">Fiche séquence</th>
                <th style="width: 14%;">Heures (réal./prév.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($coursStats as $row)
                @php
                    $aff = $row['affectation'];
                    $st = $row['stats'];
                    $fs = $aff->ficheSequence;
                @endphp
                <tr>
                    <td>{{ $aff->classe->code }}</td>
                    <td>{{ $aff->ecue->code }}</td>
                    <td>{{ $aff->ecue->intitule }}</td>
                    <td>{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                    <td>
                        {{ $st['n_repondants'] }} / {{ $st['effectif_attendu'] }} ({{ $st['taux_participation'] }} %)
                        @if ($st['alerte_participation']) <span class="badge-warn">&lt;35%</span> @endif
                    </td>
                    <td>
                        @if ($st['masque_k_anonymat'])
                            <span class="badge-warn">Masqué (k={{ $st['seuil_k'] }})</span>
                        @else
                            <strong>{{ $st['moyenne_globale'] !== null ? number_format($st['moyenne_globale'], 2, ',', ' ') : '—' }}</strong>
                        @endif
                    </td>
                    <td>{{ $fs?->statutLabel() ?? 'Non déposée' }}</td>
                    <td>{{ $fs ? $fs->vh_realise_total.'h / '.$fs->vh_prevu_total.'h' : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($voletB)
        <h2>2. Volet B — Organisation des cours &amp; Infrastructures campus Marcory (N = {{ $voletB['n_repondants'] }} / {{ $voletB['effectif_attendu'] }})</h2>
        @if ($voletB['masque_k_anonymat'])
            <p class="badge-warn">Résultats Volet B masqués par règle de k-anonymat (N = {{ $voletB['n_repondants'] }} &lt; {{ $voletB['seuil_k'] }}).</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 11%;">Code</th>
                        <th style="width: 49%;">Critère Organisation / Infrastructure</th>
                        <th style="width: 10%;">n1</th>
                        <th style="width: 10%;">n2</th>
                        <th style="width: 10%;">n3</th>
                        <th style="width: 10%;">n4</th>
                        <th style="width: 10%;">Sat. (%)</th>
                        <th style="width: 10%;">Moy. /4</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($voletB['questions'] as $q)
                        <tr>
                            <td>{{ $q['code'] }}</td>
                            <td>{{ $q['libelle'] }}</td>
                            <td>{{ $q['n1'] }}</td>
                            <td>{{ $q['n2'] }}</td>
                            <td>{{ $q['n3'] }}</td>
                            <td>{{ $q['n4'] }}</td>
                            <td>{{ $q['satisfaction_pct'] }} %</td>
                            <td><strong>{{ $q['moyenne'] !== null ? number_format($q['moyenne'], 2, ',', ' ') : '—' }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <h2>3. Plan d’action &amp; suivi PDCA (élément de preuve officiel DGQE C.1.4.6.5)</h2>
    @if ($plansPdca->isEmpty())
        <p style="color: #64748B;">Aucune action corrective enregistrée pour cette campagne à ce jour.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 14%;">Axe / Cible</th>
                    <th style="width: 28%;">Constat</th>
                    <th style="width: 30%;">Action décidée</th>
                    <th style="width: 14%;">Responsable</th>
                    <th style="width: 7%;">Échéance</th>
                    <th style="width: 7%;">Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($plansPdca as $p)
                    <tr>
                        <td>{{ $p->axe_concerne }} @if ($p->salle) ({{ $p->salle->code }}) @endif</td>
                        <td>{{ $p->constat }}</td>
                        <td>{{ $p->action_decidee }}</td>
                        <td>{{ $p->responsable?->nom_complet ?? '—' }}</td>
                        <td>{{ $p->echeance?->format('d/m/Y') ?? '—' }}</td>
                        <td><strong>{{ $p->statut }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="foot">
        Rapport consolidé anonymisé UTT-LOKO / ITER — Conformité Loi n° 2013-450 (ARTCI) &amp; DGQE R.1.4.6 · Empreinte SHA-256 archivée dans audit_logs.
    </div>
</body>
</html>
