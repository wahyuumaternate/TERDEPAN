<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\Penugasan\Services\BuktiDukungLinkService;
use Modules\TerminalData\Services\FileManagerService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman publik bukti dukung (PRD BR-8): baca-saja tanpa login lewat token acak.
 * Berkas ada di disk privat, jadi unduhan selalu lewat URL bertanda tangan 30 menit
 * yang hanya berlaku untuk berkas milik token tersebut.
 */
class BuktiDukungPublikController extends Controller
{
    public function __construct(
        private readonly BuktiDukungLinkService $service,
        private readonly FileManagerService $fileManager,
    ) {}

    public function show(string $token): Response
    {
        $link = $this->service->temukanAktif($token);
        abort_if($link === null, 404);

        $bukti = $this->service->isiHalaman($link);
        $urlUnduh = $bukti->filter(fn (PenugasanEviden $item): bool => ! $item->isLink() && $item->file !== null)
            ->mapWithKeys(fn (PenugasanEviden $item): array => [
                $item->id => URL::temporarySignedRoute('bukti-dukung.publik.berkas', now()->addMinutes(30), ['token' => $token, 'bukti' => $item->id]),
            ]);

        return response()
            ->view('penugasan::bukti-publik.show', ['link' => $link, 'bukti' => $bukti, 'urlUnduh' => $urlUnduh])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function unduh(string $token, string $bukti): StreamedResponse
    {
        $link = $this->service->temukanAktif($token);
        abort_if($link === null, 404);

        $item = $this->service->isiHalaman($link)->first(fn (PenugasanEviden $kandidat): bool => $kandidat->id === $bukti && ! $kandidat->isLink());
        abort_if($item?->file === null, 404);

        $response = $this->fileManager->download($item->file->disk ?? config('filesystems.default'), $item->file->storage_path, $item->file->original_name);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
