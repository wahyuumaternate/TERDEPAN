<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Penugasan\Database\Factories\UmpanBalikPerilakuFactory;
use Modules\Penugasan\Enums\RatingEkspektasi;

/**
 * Umpan balik perilaku bulanan seorang pegawai ASN dari pejabat penilainya (PRD FR-5.1, FR-5.2).
 * Rating perilaku ditetapkan atasan tanpa rekomendasi sistem.
 */
class UmpanBalikPerilaku extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_umpan_balik_perilaku';

    protected $fillable = ['pegawai_id', 'penilai_id', 'tahun', 'bulan', 'rating_perilaku'];

    protected static function newFactory(): UmpanBalikPerilakuFactory
    {
        return UmpanBalikPerilakuFactory::new();
    }

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'rating_perilaku' => RatingEkspektasi::class,
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pegawai_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }

    public function aspek(): HasMany
    {
        return $this->hasMany(UmpanBalikPerilakuAspek::class, 'umpan_balik_perilaku_id');
    }

    public function scopeUntukPeriode(Builder $query, int $tahun, int $bulan): void
    {
        $query->where('tahun', $tahun)->where('bulan', $bulan);
    }
}
