<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Penugasan\Database\Factories\RhkFactory;

/**
 * Rencana Hasil Kerja pada SKP. `teks_rhk` disimpan persis seperti di e-Kinerja
 * (tidak di-trim) karena akan disalin kembali ke sana.
 */
class Rhk extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    public const JENIS_UTAMA = 'utama';

    public const JENIS_TAMBAHAN = 'tambahan';

    public const JENISES = [self::JENIS_UTAMA, self::JENIS_TAMBAHAN];

    protected $table = 'knj_rhk';

    protected $fillable = ['skp_id', 'urutan', 'jenis', 'teks_rhk', 'rhk_atasan_diintervensi'];

    protected static function newFactory(): RhkFactory
    {
        return RhkFactory::new();
    }

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function skp(): BelongsTo
    {
        return $this->belongsTo(Skp::class);
    }

    public function indikator(): HasMany
    {
        return $this->hasMany(RhkIndikator::class)->orderBy('created_at');
    }

    public function rencanaAksi(): HasMany
    {
        return $this->hasMany(RencanaAksi::class)->orderBy('created_at');
    }
}
