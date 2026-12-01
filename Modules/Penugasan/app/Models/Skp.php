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
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Penugasan\Database\Factories\SkpFactory;

/**
 * Salinan SKP tahunan pegawai ASN dari e-Kinerja BKN (PRD E1). SKP resmi tetap
 * disusun di e-Kinerja; di sini hanya dicatat agar penugasan bisa dikaitkan ke RHK.
 */
class Skp extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset, SoftDeletes;

    public const STATUS_DRAF = 'draf';

    public const STATUS_SESUAI_EKINERJA = 'sesuai_ekinerja';

    public const STATUSES = [self::STATUS_DRAF, self::STATUS_SESUAI_EKINERJA];

    protected $table = 'knj_skp';

    protected $fillable = [
        'pegawai_id',
        'pejabat_penilai_id',
        'tahun',
        'versi',
        'is_aktif',
        'periode_mulai',
        'periode_selesai',
        'status',
        'diperiksa_oleh',
        'diperiksa_at',
        'catatan_pemeriksa',
    ];

    protected $attributes = [
        'versi' => 1,
        'is_aktif' => true,
        'status' => self::STATUS_DRAF,
    ];

    protected static function newFactory(): SkpFactory
    {
        return SkpFactory::new();
    }

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'versi' => 'integer',
            'is_aktif' => 'boolean',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
            'diperiksa_at' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pegawai_id');
    }

    public function pejabatPenilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pejabat_penilai_id');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    public function rhk(): HasMany
    {
        return $this->hasMany(Rhk::class)->orderBy('urutan');
    }

    public function ekspektasiPerilaku(): HasMany
    {
        return $this->hasMany(SkpEkspektasiPerilaku::class);
    }

    /**
     * @param  Builder<Skp>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('is_aktif', true);
    }

    /**
     * @param  Builder<Skp>  $query
     */
    public function scopeSesuaiEkinerja(Builder $query): void
    {
        $query->where('status', self::STATUS_SESUAI_EKINERJA);
    }

    public function sesuaiEkinerja(): bool
    {
        return $this->status === self::STATUS_SESUAI_EKINERJA;
    }

    /**
     * Tahap SKP untuk tampilan, lebih rinci dari kolom `status`:
     * - sesuai: sudah ditandai sesuai e-Kinerja;
     * - belum_ada_rhk: draf tanpa RHK;
     * - menunggu: draf ber-RHK yang belum pernah diperiksa;
     * - dikembalikan: dikembalikan pemeriksa dan belum diubah sejak itu;
     * - diperbarui: diubah setelah diperiksa, menunggu pemeriksaan ulang.
     *
     * Memakai `rhk_count` bila sudah dimuat (withCount) agar tidak menambah query.
     */
    public function tahap(): string
    {
        if ($this->sesuaiEkinerja()) {
            return 'sesuai';
        }

        $jumlahRhk = $this->rhk_count ?? $this->rhk()->count();

        return match (true) {
            $jumlahRhk === 0 => 'belum_ada_rhk',
            $this->diperiksa_at === null => 'menunggu',
            $this->updated_at !== null && $this->updated_at->greaterThan($this->diperiksa_at) => 'diperbarui',
            default => 'dikembalikan',
        };
    }

    /**
     * @return array{label: string, kelas: string, ikon: string}
     */
    public function tahapTampilan(): array
    {
        return match ($this->tahap()) {
            'sesuai' => ['label' => 'Sesuai e-Kinerja', 'kelas' => 'bg-success-subtle text-success-emphasis', 'ikon' => 'bi-check-circle'],
            'belum_ada_rhk' => ['label' => 'Draf — belum ada RHK', 'kelas' => 'bg-secondary-subtle text-secondary-emphasis', 'ikon' => 'bi-pencil'],
            'menunggu' => ['label' => 'Menunggu pemeriksaan', 'kelas' => 'bg-primary-subtle text-primary-emphasis', 'ikon' => 'bi-hourglass-split'],
            'diperbarui' => ['label' => 'Diperbarui, perlu diperiksa ulang', 'kelas' => 'bg-primary-subtle text-primary-emphasis', 'ikon' => 'bi-arrow-repeat'],
            default => ['label' => 'Dikembalikan untuk diperbaiki', 'kelas' => 'bg-warning-subtle text-warning-emphasis', 'ikon' => 'bi-exclamation-circle'],
        };
    }

    /**
     * Pejabat penilai perlu bertindak (memeriksa) pada SKP ini.
     */
    public function perluDiperiksa(): bool
    {
        return in_array($this->tahap(), ['menunggu', 'diperbarui'], true);
    }
}
