<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\AfterDocumentationRequest;
use App\Http\Requests\PassportPhotoRequest;
use App\Models\CarePassport;
use App\Models\Order;
use App\Models\PassportPhoto;
use App\Models\Service;
use App\Services\PassportService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PassportController extends Controller
{
    public function __construct(
        private readonly PassportService $passports,
        private readonly PdfService $pdf,
    ) {}

    public function show(CarePassport $passport): View
    {
        $passport->load([
            'shoe.order.customer',
            'shoe.inspection.inspector',
            'shoe.orderServices.service',
            'shoe.orderServices.treatmentRecord.operator',
            'photos.uploader',
            'qualityChecks.checker',
            'finalOperator',
        ]);

        return view('passports.show', [
            'passport' => $passport,
            'order' => $passport->shoe->order,
            'serviceLabels' => collect(Service::CATEGORIES),
        ]);
    }

    public function storePhotos(PassportPhotoRequest $request, CarePassport $passport): RedirectResponse
    {
        $data = $request->validated();
        $this->passports->addPhotos($passport, $request->file('photos', []), $data['type'], $request->user());

        return back()->with('success', count($request->file('photos', [])).' foto '.($data['type'] === 'before' ? 'before' : 'after').' berhasil diunggah.');
    }

    public function destroyPhoto(Request $request, PassportPhoto $photo): RedirectResponse
    {
        $passportId = $photo->care_passport_id;
        $this->passports->deletePhoto($photo, $request->user());

        return redirect()->route('passports.show', $passportId)->with('success', 'Foto berhasil dihapus.');
    }

    public function saveAfter(AfterDocumentationRequest $request, CarePassport $passport): RedirectResponse
    {
        $this->passports->saveAfterDocumentation($passport, $request->validated(), $request->user());

        return back()->with('success', 'Dokumentasi after dan instruksi aftercare disimpan.');
    }

    public function photo(PassportPhoto $photo): StreamedResponse
    {
        if (! Storage::disk('local')->exists($photo->path)) {
            abort(404, 'Berkas foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($photo->path, basename($photo->path), [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function print(CarePassport $passport): View
    {
        $passport->load([
            'shoe.order.customer',
            'shoe.inspection.inspector',
            'shoe.orderServices.treatmentRecord.operator',
            'photos',
            'qualityChecks.checker',
            'finalOperator',
        ]);
        abort_if($passport->shoe->order->status === Order::STATUS_NEW, 404);

        return view('passports.print', [
            'passport' => $passport,
            'order' => $passport->shoe->order,
            'embedded' => false,
            'photoService' => $this->pdf,
        ]);
    }

    public function pdf(CarePassport $passport): Response
    {
        $passport->load([
            'shoe.order.customer',
            'shoe.inspection.inspector',
            'shoe.orderServices.treatmentRecord.operator',
            'photos',
            'qualityChecks.checker',
            'finalOperator',
        ]);
        if ($passport->shoe->order->status === Order::STATUS_NEW) {
            throw new BusinessRuleException('Care Passport belum dapat dicetak sebelum inspeksi dimulai.');
        }

        return $this->pdf->passport($passport)->download($passport->passport_number.'.pdf');
    }
}
