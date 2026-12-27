<?php

namespace App\Services;

use App\Models\CarePassport;
use App\Models\Order;
use App\Models\PassportPhoto;
use App\Models\SystemSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    public function invoice(Order $order): DomPdf
    {
        $order->loadMissing(['customer', 'shoes', 'orderServices', 'payments.recorder']);

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'settings' => SystemSetting::allKeyed(),
        ])->setPaper('a4', 'portrait');
    }

    public function passport(CarePassport $passport): DomPdf
    {
        $passport->loadMissing([
            'shoe.order.customer',
            'shoe.inspection.inspector',
            'shoe.orderServices.treatmentRecord.operator',
            'photos',
            'qualityChecks.checker',
            'finalOperator',
        ]);

        return Pdf::loadView('pdf.passport', [
            'passport' => $passport,
            'order' => $passport->shoe->order,
            'photoService' => $this,
            'settings' => SystemSetting::allKeyed(),
        ])->setPaper('a4', 'portrait');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function report(array $payload): DomPdf
    {
        return Pdf::loadView('pdf.report', [
            'payload' => $payload,
            'formatter' => $this,
            'settings' => SystemSetting::allKeyed(),
        ])->setPaper('a4', 'landscape');
    }

    public function dataUri(?string $path, ?string $mime = null): ?string
    {
        if (blank($path) || ! Storage::disk('local')->exists($path)) {
            return null;
        }
        $content = Storage::disk('local')->get($path);
        if ($content === null) {
            return null;
        }
        $mime = $mime ?: (Storage::disk('local')->mimeType($path) ?: 'image/jpeg');

        return 'data:'.$mime.';base64,'.base64_encode($content);
    }

    public function photoUri(PassportPhoto $photo): ?string
    {
        return $this->dataUri($photo->path, $photo->mime);
    }
}
