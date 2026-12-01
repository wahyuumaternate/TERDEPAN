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
use Modules\Penugasan\Database\Factories\PenilaianPeriodikFactory;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Enums\RatingEkspektasi;

/**
 * Penilaian periodik bulanan pegawai ASN (PRD E6): angka rekap, rekomendasi rating hasil
 * kerja dari sistem (BR-5), dan keputusan pejabat penilai yang disimpan berdampingan (BR-7).
 */
class PenilaianPeriodik extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    public const STATUS_BERJALAN = 'berjalan';

    public const STATUS_DITETAPKAN = 'ditetapkan';

    public const STATUS_DIKUNCI = 'dikunci';

    /**
     * Kolom angka rekap, sama dengan kunci hasil RekapKinerjaBulanan::hitung().
     */
    public const KOLOM_REKAP = [
        'jumlah_tugas',
        'jumlah_tepat_waktu',
        'jumlah_terlambat',
        'jumlah_terverifikasi',
        'jumlah_kuantitas_tercapai',
        'jumlah_kualitas_di_atas',
        'jumlah_kualitas_sesuai',
        'jumlah_kualitas_di_bawah',
        'jumlah_revisi',
        'jumlah_ditolak',
        'jumlah_rencana_aksi',
        'jumlah_rencana_aksi_tanpa_realisasi',
        'persentase_tepat_waktu',
    ];

    protected $table = 'knj_penilaian_periodik';

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => self::STATUS_BERJALAN,
    ];

    protected static function newFactory(): PenilaianPeriodikFactory
    {
        return PenilaianPeriodikFactory::new();
    }

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'persentase_tepat_waktu' => 'decimal:2',
            'rekomendasi_rating_hasil_kerja' => RatingEkspektasi::class,
            'rekomendasi_saat_penetapan' => RatingEkspektasi::class,
            'rekomendasi_sementara' => 'boolean',
            'rating_hasil_kerja' => RatingEkspektasi::class,
            'rating_perilaku' => RatingEkspektasi::class,
            'predikat' => Predikat::class,
            'is_uji_coba' => 'boolean',
            'rekap_dihitung_at' => 'datetime',
            'ditetapkan_at' => 'datetime',
            'dikunci_at' => 'datetime',
            'kunci_dibuka_at' => 'datetime',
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

    public function umpanBalikRhk(): HasMany
    {
        return $this->hasMany(UmpanBalikRhk::class, 'penilaian_periodik_id');
    }

    public function scopeUntukPeriode(Builder $query, int $tahun, int $bulan): void
    {
        $query->where('tahun', $tahun)->where('bulan', $bulan);
    }

    public function terkunci(): bool
    {
        return $this->status === self::STATUS_DIKUNCI;
    }

    public function sudahDitetapkan(): bool
    {
        return in_array($this->status, [self::STATUS_DITETAPKAN, self::STATUS_DIKUNCI], true)
            && $this->rating_hasil_kerja !== null;
    }

    /**
     * Pejabat penilai saat ini (atasan langsung) yang boleh menetapkan, selama belum dikunci.
     */
    public function bisaDitetapkanOleh(User $user): bool
    {
        return ! $this->terkunci()
            && $user->bawahanAsnLangsung()->whereKey($this->pegawai_id)->exists();
    }

    /**
     * Rekomendasi sistem berubah setelah atasan menetapkan (mis. ada verifikasi susulan).
     */
    public function rekomendasiBerubahSetelahPenetapan(): bool
    {
        return $this->sudahDitetapkan() && $this->rekomendasi_rating_hasil_kerja !== $this->rekomendasi_saat_penetapan;
    }

    /**
     * Label status untuk halaman pejabat penilai (FR-6.8).
     *
     * @return array{0: string, 1: string} [label, warna Bootstrap]
     */
    public function statusTampilan(): array
    {
        return match (true) {
            $this->terkunci() && ! $this->sudahDitetapkan() => ['Dikunci, belum ditetapkan', 'danger'],
            $this->terkunci() => ['Dikunci', 'dark'],
            $this->sudahDitetapkan() => ['Ditetapkan', 'success'],
            $this->rekomendasi_rating_hasil_kerja !== null => ['Rekomendasi siap', 'primary'],
            default => ['Belum ada data', 'secondary'],
        };
    }
}
