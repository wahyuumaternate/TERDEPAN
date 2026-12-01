<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRhkRequest;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\SkpService;

class RhkController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly SkpService $skpService) {}

    public function store(SimpanRhkRequest $request, Skp $skp): RedirectResponse
    {
        $this->authorize('update', $skp);

        $this->skpService->simpanRhk($skp, $request->validated());

        return back()->with('success', 'RHK ditambahkan.');
    }

    public function update(SimpanRhkRequest $request, Rhk $rhk): RedirectResponse
    {
        $this->authorize('update', $rhk->skp);

        $this->skpService->simpanRhk($rhk->skp, $request->validated(), $rhk);

        return back()->with('success', 'RHK diperbarui.');
    }

    public function destroy(Rhk $rhk): RedirectResponse
    {
        $this->authorize('update', $rhk->skp);

        $this->skpService->hapusRhk($rhk->skp, $rhk);

        return back()->with('success', 'RHK dihapus.');
    }

    public function pindah(Rhk $rhk, string $arah): RedirectResponse
    {
        $this->authorize('update', $rhk->skp);

        $this->skpService->pindahkanRhk($rhk->skp, $rhk, $arah);

        return back();
    }
}
