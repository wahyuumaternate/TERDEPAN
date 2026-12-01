<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\VerifikasiFactory;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Enums\RatingEkspektasi;

/**
 * Riwayat verifikasi tugas oleh pemberi tugas (PRD FR-4.1, FR-4.8): hasil, aspek waktu,
 * kuantitas, dan kualitas pada saat verifikasi.
 */
class Verifikasi extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_verifikasi';

    protected $fillable = [
        'penugasan_id',
        'verifikator_id',
        'hasil',
        'kualitas',
        'kuantitas_tercapai',
        'ketepatan_waktu',
        'capaian_kuantitas',
        'catatan',
        'deadline_revisi',
    ];

    protected static function newFactory(): VerifikasiFactory
    {
        return VerifikasiFactory::new();
    }

    protected function casts(): array
    {
        return [
            'hasil' => HasilVerifikasi::class,
            'kualitas' => RatingEkspektasi::class,
            'ketepatan_waktu' => KetepatanWaktu::class,
            'kuantitas_tercapai' => 'boolean',
            'capaian_kuantitas' => 'decimal:2',
            'deadline_revisi' => 'datetime',
        ];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }
}
