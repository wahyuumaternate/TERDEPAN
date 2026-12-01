<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\BuktiDukungLinkFactory;

/**
 * Link publik bertoken ke seluruh bukti dukung satu RHK dalam satu bulan (PRD BR-8).
 * `rhk_id` null berarti Tugas Lain-lain (atau kegiatan pegawai Kontrak).
 */
class BuktiDukungLink extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_bukti_dukung_link';

    protected $fillable = ['rhk_id', 'pegawai_id', 'tahun', 'bulan', 'token', 'dibuat_oleh'];

    protected $hidden = ['token'];

    protected static function newFactory(): BuktiDukungLinkFactory
    {
        return BuktiDukungLinkFactory::new();
    }

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'dicabut_at' => 'datetime',
        ];
    }

    public function rhk(): BelongsTo
    {
        return $this->belongsTo(Rhk::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pegawai_id');
    }

    public function scopeAktif(Builder $query): void
    {
        $query->whereNull('dicabut_at');
    }

    public function url(): string
    {
        return route('bukti-dukung.publik', $this->token);
    }
}
