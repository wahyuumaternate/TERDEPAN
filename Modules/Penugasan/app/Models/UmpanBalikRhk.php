<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\UmpanBalikRhkFactory;

/**
 * Umpan balik hasil kerja pejabat penilai untuk satu RHK dalam satu bulan (PRD FR-6.4).
 */
class UmpanBalikRhk extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_umpan_balik_rhk';

    protected $fillable = ['penilaian_periodik_id', 'rhk_id', 'umpan_balik'];

    protected static function newFactory(): UmpanBalikRhkFactory
    {
        return UmpanBalikRhkFactory::new();
    }

    public function penilaianPeriodik(): BelongsTo
    {
        return $this->belongsTo(PenilaianPeriodik::class, 'penilaian_periodik_id');
    }

    public function rhk(): BelongsTo
    {
        return $this->belongsTo(Rhk::class);
    }
}
