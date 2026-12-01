<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Penugasan\Database\Factories\RencanaAksiFactory;

/**
 * Rencana aksi bulanan turunan satu RHK (FR-1.6). Satu RHK boleh punya lebih dari
 * satu rencana aksi per bulan.
 */
class RencanaAksi extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_rencana_aksi';

    protected $fillable = ['rhk_id', 'tahun', 'bulan', 'uraian', 'target_kuantitas', 'satuan'];

    protected static function newFactory(): RencanaAksiFactory
    {
        return RencanaAksiFactory::new();
    }

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'target_kuantitas' => 'decimal:2',
        ];
    }

    public function rhk(): BelongsTo
    {
        return $this->belongsTo(Rhk::class);
    }

    /**
     * Penugasan yang dikaitkan ke rencana aksi ini (PRD FR-2.2).
     */
    public function realisasiTeks(): HasOne
    {
        return $this->hasOne(RealisasiTeks::class);
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'rencana_aksi_id');
    }

    /**
     * @param  Builder<RencanaAksi>  $query
     */
    public function scopeUntukPeriode(Builder $query, int $tahun, int $bulan): void
    {
        $query->where('tahun', $tahun)->where('bulan', $bulan);
    }

    /**
     * Rencana aksi milik SKP aktif pegawai yang sudah ditandai sesuai e-Kinerja —
     * satu-satunya yang boleh dikaitkan ke penugasan.
     *
     * @param  Builder<RencanaAksi>  $query
     */
    public function scopeMilikPegawai(Builder $query, int $pegawaiId): void
    {
        $query->whereHas('rhk.skp', fn (Builder $skp) => $skp
            ->where('pegawai_id', $pegawaiId)
            ->aktif()
            ->sesuaiEkinerja());
    }
}
