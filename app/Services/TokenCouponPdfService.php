<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Campagne;
use App\Models\Classe;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Génère la planche PDF imprimable de coupons jetables (code 8 car. + QR SVG local).
 */
class TokenCouponPdfService
{
    /**
     * @param  list<string>  $codes
     */
    public function renderPdf(Campagne $campagne, Classe $classe, string $lotReference, array $codes): string
    {
        $qrOptions = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'outputBase64' => true,
        ]);
        $qrcode = new QRCode($qrOptions);

        $coupons = [];
        $baseUrl = rtrim((string) config('app.url'), '/').'/evaluer';
        foreach ($codes as $code) {
            $coupons[] = [
                'code' => $code,
                // Fragment d'ancre (#code=) jamais transmis au serveur HTTP / logs d'accès
                'qr_data_uri' => $qrcode->render($baseUrl.'#code='.rawurlencode($code)),
            ];
        }

        $logoPath = public_path('images/utt_loko_logo.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.coupons-jetons', [
            'campagne' => $campagne,
            'classe' => $classe,
            'lotReference' => $lotReference,
            'coupons' => $coupons,
            'logoDataUri' => $logoDataUri,
            'baseUrl' => $baseUrl,
            'generatedAt' => now()->format('d/m/Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }
}
