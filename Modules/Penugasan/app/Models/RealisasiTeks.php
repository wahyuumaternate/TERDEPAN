<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\RealisasiTeksFactory;

/**
 * Kalimat realisasi rencana aksi yang disunting pegawai (PRD FR-7.3).
 */
class RealisasiTeks extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_realisasi_teks';

    protected $fillable = ['rencana_aksi_id', 'teks_realisasi', 'diubah_oleh'];

    protected static function newFactory(): RealisasiTeksFactory
    {
        return RealisasiTeksFactory::new();
    }

    public function rencanaAksi(): BelongsTo
    {
        return $this->belongsTo(RencanaAksi::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
