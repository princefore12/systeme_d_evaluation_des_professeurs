<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Coupons Jetables — {{ $classe->code }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.5pt; color: #0F172A; }
        .sheet-title { border-bottom: 1.5pt solid #7F1D1D; padding-bottom: 4px; margin-bottom: 8px; }
        .sheet-title strong { color: #7F1D1D; font-size: 9pt; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 5px; }
        td.coupon { width: 50%; border: 1pt dashed #64748B; border-radius: 4px; padding: 7px 9px; vertical-align: middle; background: #FFFFFF; page-break-inside: avoid; }
        .inner { width: 100%; border-collapse: collapse; }
        .inner td { vertical-align: middle; }
        .qr { width: 64px; height: 64px; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 13pt; font-weight: bold; color: #7F1D1D; letter-spacing: 1px; margin: 3px 0; }
        .small { font-size: 6.2pt; color: #475569; line-height: 1.25; }
    </style>
</head>
<body>
    <div class="sheet-title">
        <strong>UTT-LOKO · Département ITER — Planche de Coupons Anonymes</strong><br>
        <span class="small">
            Campagne : {{ $campagne->titre }} · Classe : {{ $classe->intitule }} ({{ $classe->code }}) · Lot : {{ $lotReference }} · {{ count($coupons) }} coupon(s) · Généré le {{ $generatedAt }}
        </span>
    </div>

    <table class="grid">
        @foreach (array_chunk($coupons, 2) as $pair)
            <tr>
                @foreach ($pair as $coupon)
                    <td class="coupon">
                        <table class="inner">
                            <tr>
                                <td style="width: 68%;">
                                    <div style="font-size: 6.5pt; font-weight: bold; color: #1E293B; text-transform: uppercase;">
                                        UTT-LOKO · ITER · {{ $classe->code }}
                                    </div>
                                    <div class="code">{{ $coupon['code'] }}</div>
                                    <div class="small">
                                        Ouvrir : <strong>{{ $baseUrl }}</strong><br>
                                        Coupon personnel jetable (1 pass = tous les volets ouverts).
                                        Aucun nom ni matricule n’est associé à ce code (Loi n° 2013-450).
                                    </div>
                                </td>
                                <td style="width: 32%; text-align: right;">
                                    <img src="{{ $coupon['qr_data_uri'] }}" alt="QR" class="qr">
                                </td>
                            </tr>
                        </table>
                    </td>
                @endforeach
                @if (count($pair) === 1)
                    <td style="width: 50%;"></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>
