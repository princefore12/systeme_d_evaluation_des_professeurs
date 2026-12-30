<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche de séquence — {{ $affectation->ecue->code }} ({{ $affectation->classe->code }})</title>
    <style>
        @page { margin: 18mm 16mm 16mm 16mm; }
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 10.5pt;
            color: #000000;
            line-height: 1.35;
        }
        .title-wrap { text-align: center; margin-bottom: 18px; }
        .title-box {
            display: inline-block;
            border: 1.4pt solid #000000;
            padding: 8px 28px;
            font-family: DejaVu Sans, sans-serif;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { padding: 7px 4px; vertical-align: bottom; font-size: 10pt; }
        .label {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-decoration: underline;
            white-space: nowrap;
            padding-right: 6px;
        }
        .dotted-val {
            border-bottom: 0.9pt dotted #000000;
            padding: 0 4px 2px 4px;
            min-height: 14px;
        }
        .frame {
            border: 1.2pt solid #000000;
            padding: 12px 14px;
            margin-bottom: 14px;
        }
        .frame-title {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 10px;
        }
        table.intervenant { width: 100%; border-collapse: collapse; }
        table.intervenant td { padding: 6px 4px; vertical-align: bottom; font-size: 10pt; }
        .contenu-line {
            border-bottom: 0.85pt dotted #333333;
            height: 24px;
            line-height: 22px;
        }
        .contenu-box {
            margin-top: 6px;
            min-height: 270px;
            font-size: 10pt;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        .event-frame {
            border: 1.2pt solid #000000;
            padding: 10px 14px 12px 14px;
            margin-top: 12px;
        }
        .event-title {
            text-align: center;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.2pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 8px;
        }
        .event-body {
            min-height: 110px;
            font-size: 9.8pt;
            line-height: 1.5;
            white-space: pre-wrap;
        }
        .event-line {
            border-bottom: 0.85pt dotted #333333;
            height: 24px;
        }
        .footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 0.6pt solid #666666;
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.4pt;
            color: #333333;
            text-align: center;
        }
        .signed-note {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            font-style: italic;
            color: #166534;
        }
    </style>
</head>
<body>
    @php
        $filiereLabel = $affectation->classe->filiere->intitule ?? $affectation->filiere->intitule ?? '';
        $classeLabel = $affectation->classe->code;
        $disciplineLabel = $affectation->ecue->code.' — '.$affectation->ecue->intitule;
        $ensNom = $affectation->enseignant?->nom ?? '';
        $ensPrenoms = $affectation->enseignant?->prenoms ?? '';
        $titulaireComplet = trim((string) ($affectation->enseignant?->nomComplet() ?? ''));
        if ($seance !== null) {
            $seanceIntervenant = trim($seance->intervenant_nom_complet);
            if ($seanceIntervenant !== '' && ($ensNom === '' || mb_strtolower($seanceIntervenant) !== mb_strtolower($titulaireComplet))) {
                $ensNom = $seanceIntervenant;
                $ensPrenoms = '';
            }
        }
    @endphp

    <div class="title-wrap">
        <div class="title-box">FICHE DE SEQUENCE</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 12%;" class="label">FILIERE:</td>
            <td style="width: 44%;"><div class="dotted-val">{{ $filiereLabel }}</div></td>
            <td style="width: 4%;"></td>
            <td style="width: 11%;" class="label">CLASSE:</td>
            <td style="width: 29%;"><div class="dotted-val">{{ $classeLabel }}</div></td>
        </tr>
        <tr>
            <td class="label">DATE:</td>
            <td>
                <div class="dotted-val" style="text-align: center;">
                    @if ($seance)
                        {{ $seance->date_seance->format('d / m / Y') }}
                    @else
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; / &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; / &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    @endif
                </div>
            </td>
            <td></td>
            <td class="label">PLAGE HORAIRE:</td>
            <td>
                <div class="dotted-val">
                    @if ($seance)
                        {{ $seance->plage_horaire }} ({{ $seance->dureeFormatee() }})
                    @else
                        &nbsp;
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="frame">
        <div class="frame-title">INTERVENANT</div>
        <table class="intervenant">
            <tr>
                <td style="width: 11%;" class="label">NOM:</td>
                <td style="width: 39%;"><div class="dotted-val">{{ $ensNom }}</div></td>
                <td style="width: 4%;"></td>
                <td style="width: 16%;" class="label">SIGNATURE:</td>
                <td style="width: 30%;">
                    <div class="dotted-val">
                        @if ($seance?->est_signee)
                            <span class="signed-note">Fiche signée archivée</span>
                        @else
                            &nbsp;
                        @endif
                    </div>
                </td>
            </tr>
            <tr>
                <td class="label">PRENOM:</td>
                <td><div class="dotted-val">@if ($ensPrenoms !== ''){{ $ensPrenoms }}@else&nbsp;@endif</div></td>
                <td colspan="3"></td>
            </tr>
        </table>
    </div>

    <div class="frame" style="min-height: 335px;">
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <tr>
                <td style="width: 17%;" class="label">DISCIPLINE:</td>
                <td style="width: 83%;"><div class="dotted-val">{{ $disciplineLabel }}</div></td>
            </tr>
        </table>

        <div class="frame-title" style="margin-bottom: 4px;">CONTENU:</div>

        @if ($seance)
            <div class="contenu-box">{{ $seance->contenu }}</div>
        @else
            @for ($i = 0; $i < 11; $i++)
                <div class="contenu-line"></div>
            @endfor
        @endif
    </div>

    <div class="event-frame">
        <div class="event-title">EVENEMENT DISCIPLINAIRE ET/OU AUTRE PERTURBATEUR DE CETTE SEQUENCE</div>
        @if ($seance)
            <div class="event-body">{{ trim((string) ($seance->evenement_perturbateur ?? '')) !== '' ? $seance->evenement_perturbateur : 'Néant.' }}</div>
        @else
            @for ($i = 0; $i < 4; $i++)
                <div class="event-line"></div>
            @endfor
        @endif
    </div>

    <div class="footer">
        UTT-LOKO — Département ITER · {{ $affectation->ecue->code }} ({{ $classeLabel }}) ·
        Volume prévu : <strong>{{ $vhPrevu }}h</strong> ·
        Cumul enregistré : <strong>{{ $cumulFormate }}</strong> ·
        Reste à effectuer : <strong>{{ $resteFormate }}</strong>
    </div>
</body>
</html>
