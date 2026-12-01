<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

/**
 * Dasar controller API kinerja. Error validasi/otorisasi/404 diubah ke envelope yang
 * sama oleh handler di bootstrap/app.php (api/v1/kinerja/*), jadi controller turunan
 * tidak perlu try/catch.
 */
abstract class ApiKinerjaController extends Controller
{
    use AuthorizesRequests;

    protected function respon(mixed $data, string $pesan = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $pesan,
            'data' => $data,
        ], $status);
    }
}
