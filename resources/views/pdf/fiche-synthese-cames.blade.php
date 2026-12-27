<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche Synthèse CAMES — {{ $referenceDoc }}</title>
    <style>
        @page { margin: 12mm 11mm 14mm 11mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.4pt; color: #0F172A; line-height: 1.28; }
        .header { width: 100%; border-bottom: 2px solid #7F1D1D; padding-bottom: 6px; margin-bottom: 8px; }
        .header td { vertical-align: middle; }
        .logo { height: 42px; }
        .inst { font-size: 8.5pt; font-weight: bold; color: #7F1D1D; text-transform: uppercase; }
        .doc-title { text-align: center; font-size: 11pt; font-weight: bold; background: #7F1D1D; color: #FFFFFF; padding: 5px 8px; margin: 6px 0; text-transform: uppercase; letter-spacing: 0.4px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .meta td { border: 0.6pt solid #CBD5E1; padding: 3px 5px; font-size: 7.2pt; }
        .meta .k { width: 22%; font-weight: bold; background: #F1F5F9; color: #1E293B; }
        .nb { border: 0.8pt solid #B45309; background: #FFFBEB; padding: 4px 7px; font-size: 6.9pt; margin: 5px 0 7px 0; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        .grid th { background: #1E293B; color: #FFFFFF; border: 0.5pt solid #1E293B; padding: 3.5px 4px; font-size: 6.6pt; text-align: center; }
        .grid th.left { text-align: left; }
        .grid td { border: 0.5pt solid #CBD5E1; padding: 2.5px 4px; font-size: 6.6pt; vertical-align: middle; }
        .grid td.num { text-align: center; width: 10.5%; white-space: nowrap; }
        .grid tr.rubrique td { background: #FDF2F2; color: #7F1D1D; font-weight: bold; font-size: 6.9pt; padding: 3px 4px; }
        .box { border: 0.6pt solid #94A3B8; margin-bottom: 5px; page-break-inside: avoid; }
        .box-title { background: #F1F5F9; border-bottom: 0.6pt solid #94A3B8; padding: 2.5px 5px; font-weight: bold; font-size: 7pt; color: #1E293B; }
        .box-body { padding: 4px 6px; min-height: 24px; font-size: 7pt; }
        .ethics { margin: 6px 0; font-size: 7.1pt; border: 0.6pt solid #7F1D1D; background: #FDF2F2; padding: 4px 6px; }
        .signs { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
        .signs td { width: 50%; border: 0.6pt solid #CBD5E1; padding: 6px 8px; vertical-align: top; height: 74px; font-size: 7pt; }
        .signs .s-title { font-weight: bold; color: #7F1D1D; text-transform: uppercase; font-size: 7pt; margin-bottom: 3px; }
        .footer { margin-top: 8px; border-top: 0.5pt solid #CBD5E1; padding-top: 3px; font-size: 6pt; color: #475569; text-align: center; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 15%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="UTT-LOKO" class="logo">
                @endif
            </td>
            <td style="width: 85%;">
                <div class="inst">Université Tertiaire et Technologique LOKO (UTT-LOKO)</div>
                <div style="font-size: 7.1pt; color: #475569;">
                    Département {{ $campagne->departement->code }} — {{ $campagne->departement->intitule }}<br>
                    Abidjan, Marcory Zone 4C · Modèle officiel CAMES CCI 2024–2028 (Note d’information 139.2025)
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-title">Fiche Synthèse d’Évaluation des Enseignements</div>

    <table class="meta">
        <tr>
            <td class="k">Nom / Prénoms</td>
            <td><strong>{{ $enseignant->nom }}</strong> {{ $enseignant->prenoms ?? '' }}</td>
            <td class="k">Institution</td>
            <td>UTT-LOKO (Côte d’Ivoire)</td>
        </tr>
        <tr>
            <td class="k">Fonction actuelle</td>
            <td>{{ $enseignant->fonction_actuelle ?? 'Enseignant-chercheur permanent' }}</td>
            <td class="k">Grade / CTS CAMES</td>
            <td>{{ $enseignant->grade_cames ?? '—' }} / {{ $enseignant->cts_cames ?? '—' }}</td>
        </tr>
        <tr>
            <td class="k">Formation / Classe</td>
            <td>{{ $affectation->classe->intitule }} ({{ $affectation->classe->code }})</td>
            <td class="k">Année universitaire</td>
            <td>{{ $campagne->anneeAcademique->libelle }} · {{ $affectation->semestre }}</td>
        </tr>
        <tr>
            <td class="k">Titre du cours (ECUE)</td>
            <td><strong>{{ $affectation->ecue->code }}</strong> — {{ $affectation->ecue->intitule }}</td>
            <td class="k">Échantillon retenu</td>
            <td>
                <strong>N = {{ $camesData['n_retenu'] }}</strong> / {{ $camesData['effectif_attendu'] }} ({{ $camesData['taux_participation'] }} %)
                @if ($camesData['graine'])
                    <br><span style="font-size: 6pt;">Tirage /50 : {{ $camesData['graine'] }}</span>
                @endif
            </td>
        </tr>
    </table>

    <div class="nb">
        <strong>N.B. :</strong> Cette évaluation est qualitative et vise à aider le candidat à améliorer ses enseignements.
        Elle ne doit en aucun cas servir pour le classement des candidats. <em>(Guide CAMES 2024–2028, p. 68)</em>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th class="left" style="width: 58%;">Critères officiels CAMES ({{ $camesData['lignes_count'] }} lignes — hors CAMES-04)</th>
                <th style="width: 10.5%;">Pas du tout satisfaisant</th>
                <th style="width: 10.5%;">Peu satisfaisant</th>
                <th style="width: 10.5%;">Satisfaisant</th>
                <th style="width: 10.5%;">Très satisfaisant</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($camesData['rubriques'] as $rubrique => $items)
                <tr class="rubrique">
                    <td colspan="5">{{ $rubrique }}</td>
                </tr>
                @foreach ($items as $it)
                    <tr>
                        <td><strong>{{ $it['code'] }}</strong> — {{ $it['libelle'] }}</td>
                        <td class="num">{{ number_format($it['p1'], 1, ',', ' ') }} % ({{ $it['n1'] }})</td>
                        <td class="num">{{ number_format($it['p2'], 1, ',', ' ') }} % ({{ $it['n2'] }})</td>
                        <td class="num">{{ number_format($it['p3'], 1, ',', ' ') }} % ({{ $it['n3'] }})</td>
                        <td class="num">{{ number_format($it['p4'], 1, ',', ' ') }} % ({{ $it['n4'] }})</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <div class="box">
        <div class="box-title">1. Récapitulatif des points forts du cours cités par les étudiants</div>
        <div class="box-body">{!! nl2br(e($synthese->encadre_forts)) !!}</div>
    </div>

    <div class="box">
        <div class="box-title">2. Synthèse des aspects du cours à améliorer</div>
        <div class="box-body">{!! nl2br(e($synthese->encadre_ameliorer)) !!}</div>
    </div>

    <div class="box">
        <div class="box-title">3. Remarques, précisions et suggestions complémentaires</div>
        <div class="box-body">{!! nl2br(e($synthese->encadre_remarques)) !!}</div>
    </div>

    <div class="ethics">
        <strong>[X] Je déclare respecter le Code d’Éthique et de Déontologie du CAMES.</strong><br>
        Lettre de désignation de l’évaluateur : <strong>{{ $designation->reference_lettre }}</strong>
        signée le <strong>{{ $designation->date_signature_lettre->format('d/m/Y') }}</strong>
        (antérieure à la présente fiche datée du <strong>{{ $synthese->date_fiche_synthese->format('d/m/Y') }}</strong>).
        Évaluateur pédagogique (distinct) : <strong>{{ $synthese->evaluateur_pedagogique_nom }}</strong>.
    </div>

    <table class="signs">
        <tr>
            <td>
                <div class="s-title">L’Évaluateur désigné des enseignements</div>
                <div><strong>{{ $designation->user->nom_complet }}</strong></div>
                <div>{{ $designation->user->fonction_qualite ?? 'Évaluateur désigné' }}</div>
                <div style="margin-top: 6px;">Date : {{ $synthese->date_fiche_synthese->format('d/m/Y') }}</div>
                <div style="margin-top: 18px; color: #64748B;">Signature et cachet</div>
            </td>
            <td>
                <div class="s-title">Le Directeur du Département ITER</div>
                <div><strong>{{ $campagne->departement->directeur_nom }}</strong></div>
                <div>{{ $campagne->departement->directeur_titre }}</div>
                <div style="margin-top: 6px;">Date : {{ $synthese->date_fiche_synthese->format('d/m/Y') }}</div>
                <div style="margin-top: 18px; color: #64748B;">Signature et cachet (remise en entretien — Q18)</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Document probant UTT-LOKO / ITER — Réf. : <strong>{{ $referenceDoc }}</strong> · Conservation : 5 ans (Loi ivoirienne n° 2013-546) · SHA-256 calculé et scellé dans le journal d’audit.
    </div>
</body>
</html>
