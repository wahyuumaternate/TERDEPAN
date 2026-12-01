<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\Penugasan\Database\Factories\PenugasanFactory;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Services\PeriodeKinerja;

class Penugasan extends Model
{
    use HasFactory, SerializesDatesWithOffset, SoftDeletes;

    /**
     * @var array<string, bool>
     */
    private array $cachePeriodeTerkunci = [];

    protected static function newFactory(): PenugasanFactory
    {
        return PenugasanFactory::new();
    }

    protected $table = 'knj_penugasan';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'pegawai_id',
        'pemberi_tugas_id',
        'is_mandiri',
        'grup_id',
        'mode_grup',
        'is_koordinator',
        'jenis',
        'rencana_aksi_id',
        'nama_tugas',
        'deskripsi',
        'alasan_penugasan',
        'tanggal_mulai',
        'tanggal_selesai',
        'deadline_terbaru',
        'tanggal_diselesaikan',
        'target_value',
        'satuan',
        'capaian_kuantitas',
        'progress_persen',
        'realisasi_persen',
        'nilai_awal',
        'persentase_terlambat',
        'nilai_akhir',
        'status',
        'status_approval',
        'alasan_reject',
        'ditolak_pada',
        'validator_id',
        'hasil_validasi',
        'catatan_validasi',
        'validated_at',
        'diterima_at',
        'deadline_reminder_sent_at',
        'ketepatan_waktu',
        'menit_terlambat',
        'hari_terlambat',
        'diajukan_selesai_pertama_at',
        'kualitas',
        'kuantitas_tercapai',
        'verifikasi_diterima_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'datetime',
        'deadline_terbaru' => 'datetime',
        'ketepatan_waktu' => KetepatanWaktu::class,
        'menit_terlambat' => 'integer',
        'hari_terlambat' => 'integer',
        'diajukan_selesai_pertama_at' => 'datetime',
        'kualitas' => RatingEkspektasi::class,
        'kuantitas_tercapai' => 'boolean',
        'verifikasi_diterima_at' => 'datetime',
        'tanggal_diselesaikan' => 'datetime',
        'validated_at' => 'datetime',
        'diterima_at' => 'datetime',
        'ditolak_pada' => 'datetime',
        'deadline_reminder_sent_at' => 'datetime',
        'target_value' => 'decimal:2',
        'capaian_kuantitas' => 'decimal:2',
        'bobot_persen' => 'decimal:2',
        'progress_persen' => 'decimal:2',
        'realisasi_persen' => 'decimal:2',
        'nilai_awal' => 'decimal:2',
        'persentase_terlambat' => 'decimal:2',
        'nilai_akhir' => 'decimal:2',
        'is_mandiri' => 'boolean',
        'is_koordinator' => 'boolean',
    ];

    protected $attributes = [
        'status' => 'pending',
        'progress_persen' => 0,
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    // Jenis constants
    public const JENIS_POKOK = 'pokok';

    public const JENIS_TAMBAHAN = 'tambahan';

    public const JENISES = [
        self::JENIS_POKOK,
        self::JENIS_TAMBAHAN,
    ];

    // Status constants (alur seragam untuk semua jenis)
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROSES = 'proses';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * Hasil verifikasi Ditolak (PRD FR-4.6): final, berbeda dari STATUS_DITOLAK (penolakan tugas oleh pegawai).
     */
    public const STATUS_TIDAK_DITERIMA = 'tidak_diterima';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROSES,
        self::STATUS_REVISI,
        self::STATUS_TERLAMBAT,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
        self::STATUS_TIDAK_DITERIMA,
    ];

    /**
     * Masa tenggang (jam) sebelum tugas berstatus Ditolak benar-benar dihapus (soft delete)
     * oleh job terjadwal — selama masa ini, penolakan masih bisa dibatalkan.
     */
    public const MASA_TENGGANG_PENOLAKAN_JAM = 24;

    // Kategori kinerja (PRD FR-2.2 s.d. FR-2.5)
    public const KATEGORI_RHK_UTAMA = 'rhk_utama';

    public const KATEGORI_RHK_TAMBAHAN = 'rhk_tambahan';

    public const KATEGORI_LAIN_LAIN = 'lain_lain';

    public const KATEGORI_NON_ASN = 'non_asn';

    public const KATEGORI_BELUM_TERKAIT = 'belum_terkait';

    // Mode grup constants (penugasan multi-pegawai)
    public const MODE_GRUP_KOLEKTIF = 'kolektif';

    public const MODE_GRUP_PER_ORANG = 'per_orang';

    public const MODE_GRUPS = [
        self::MODE_GRUP_KOLEKTIF,
        self::MODE_GRUP_PER_ORANG,
    ];

    // Approval status constants (untuk tugas mandiri)
    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_DITERIMA = 'diterima';

    public const APPROVAL_DITOLAK = 'ditolak';

    // Hasil validasi constants
    public const VALIDASI_DITERIMA = 'diterima';

    public const VALIDASI_REVISI = 'revisi';

    public const VALIDASI_DITOLAK = 'ditolak';

    // Relationships
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pegawai_id');
    }

    public function pemberiTugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemberi_tugas_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    /**
     * Bukti pengerjaan (eviden kinerja) — lewat pivot knj_penugasan_eviden, BUKAN polymorphic
     * attachable seperti sebelumnya, supaya satu baris TdFile bisa ditautkan ke banyak
     * penugasan sekaligus (perlu untuk grup kolektif) tanpa menduplikasi baris TdFile.
     */
    public function eviden(): BelongsToMany
    {
        return $this->belongsToMany(\Modules\TerminalData\Models\TdFile::class, 'knj_penugasan_eviden', 'penugasan_id', 'td_file_id')
            ->using(PenugasanEviden::class)
            ->withPivot('created_by')
            ->withTimestamps();
    }

    /**
     * Bukti dukung penugasan, berkas maupun link (PRD E3). eviden() hanya membaca berkas.
     */
    public function buktiDukung(): HasMany
    {
        return $this->hasMany(PenugasanEviden::class, 'penugasan_id')->oldest();
    }

    /**
     * Rincian aktivitas harian (dulu tabel Tugas Harian terpisah, kini log progress)
     */
    public function progress(): HasMany
    {
        return $this->hasMany(Progress::class, 'penugasan_id');
    }

    /**
     * Riwayat revisi
     */
    public function historyRevisi(): HasMany
    {
        return $this->hasMany(HistoriRevisi::class, 'penugasan_id');
    }

    /**
     * Relasi ke penugasan induk lain dalam grup (multi-pegawai)
     */
    public function grupAnggota(): HasMany
    {
        return $this->hasMany(self::class, 'grup_id', 'grup_id')->where('id', '!=', $this->id);
    }

    public function perpanjanganWaktu(): HasMany
    {
        return $this->hasMany(PerpanjanganWaktu::class, 'penugasan_id');
    }

    /**
     * Riwayat verifikasi, terbaru lebih dulu (FR-4.8).
     */
    public function verifikasi(): HasMany
    {
        return $this->hasMany(Verifikasi::class, 'penugasan_id')->latest()->orderByDesc('id');
    }

    /**
     * Tugas sudah Diterima pada verifikasi (atau sudah dinilai dengan model lama).
     */
    public function sudahDiterima(): bool
    {
        return $this->verifikasi_diterima_at !== null;
    }

    /**
     * FR-4.7: tugas Diterima atau Tidak Diterima tidak bisa diubah lagi; BR-10: begitu pula
     * tugas pada periode penilaian (bulan deadline) yang sudah dikunci.
     */
    public function terkunci(): bool
    {
        return $this->sudahDiterima() || $this->status === self::STATUS_TIDAK_DITERIMA || $this->periodeTerkunci();
    }

    /**
     * Periode penilaian tugas ini (bulan deadline terbaru) sudah dikunci (PRD BR-10).
     * Disimpan per instance karena dipanggil berulang oleh policy dalam satu request.
     */
    public function periodeTerkunci(): bool
    {
        if ($this->deadline_terbaru === null || $this->pegawai_id === null) {
            return false;
        }

        $periodeKinerja = app(PeriodeKinerja::class);
        $periode = $periodeKinerja->periodeDari($this->deadline_terbaru);
        $kunci = $this->pegawai_id.'-'.$periode['tahun'].'-'.$periode['bulan'];

        if (! array_key_exists($kunci, $this->cachePeriodeTerkunci)) {
            $this->cachePeriodeTerkunci[$kunci] = $periodeKinerja->terkunciUntuk($this->pegawai_id, $periode['tahun'], $periode['bulan']);
        }

        return $this->cachePeriodeTerkunci[$kunci];
    }

    public function menungguVerifikasi(): bool
    {
        return $this->status === self::STATUS_SELESAI && ! $this->sudahDiterima();
    }

    /**
     * Label status untuk tampilan; Selesai dibedakan menunggu verifikasi atau sudah diterima.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SELESAI => $this->sudahDiterima() ? 'Diterima' : 'Menunggu Verifikasi',
            self::STATUS_TIDAK_DITERIMA => 'Tidak Diterima',
            default => ucfirst($this->status),
        };
    }

    /**
     * @param  Builder<Penugasan>  $query
     */
    public function scopeAntreVerifikasi(Builder $query): void
    {
        $query->where('status', self::STATUS_SELESAI)->whereNull('verifikasi_diterima_at');
    }

    /**
     * @param  Builder<Penugasan>  $query
     */
    public function scopeDiterimaVerifikasi(Builder $query): void
    {
        $query->where('status', self::STATUS_SELESAI)->whereNotNull('verifikasi_diterima_at');
    }

    /**
     * Rencana aksi penerima yang menjadi kaitan tugas ini (FR-2.2).
     */
    public function rencanaAksi(): BelongsTo
    {
        return $this->belongsTo(RencanaAksi::class, 'rencana_aksi_id');
    }

    /**
     * Lampiran referensi dari pemberi tugas (FR-2.10).
     */
    public function lampiran(): HasMany
    {
        return $this->hasMany(PenugasanLampiran::class, 'penugasan_id')->oldest();
    }

    /**
     * Kategori kinerja tugas: RHK utama, RHK tambahan, Tugas Lain-lain (tambahan tanpa RHK
     * tambahan), non-ASN (Kontrak), atau belum terkait (tugas pokok ASN yang belum dipilih
     * rencana aksinya).
     */
    public function kategoriKinerja(): string
    {
        if ($this->rencana_aksi_id !== null) {
            return $this->rencanaAksi?->rhk?->jenis === Rhk::JENIS_TAMBAHAN
                ? self::KATEGORI_RHK_TAMBAHAN
                : self::KATEGORI_RHK_UTAMA;
        }

        if (! $this->pegawai?->isAsn()) {
            return self::KATEGORI_NON_ASN;
        }

        return $this->jenis === self::JENIS_TAMBAHAN ? self::KATEGORI_LAIN_LAIN : self::KATEGORI_BELUM_TERKAIT;
    }

    public function kategoriKinerjaLabel(): string
    {
        return match ($this->kategoriKinerja()) {
            self::KATEGORI_RHK_UTAMA => 'RHK Utama',
            self::KATEGORI_RHK_TAMBAHAN => 'RHK Tambahan',
            self::KATEGORI_LAIN_LAIN => 'Tugas Lain-lain',
            self::KATEGORI_NON_ASN => 'Non-ASN (tanpa RHK)',
            default => 'Belum dikaitkan ke rencana aksi',
        };
    }

    /**
     * Tugas pokok ASN wajib terkait rencana aksi sebelum bisa diterima (FR-2.2, FR-2.3).
     */
    public function wajibRencanaAksi(): bool
    {
        return $this->jenis === self::JENIS_POKOK && (bool) $this->pegawai?->isAsn();
    }

    /**
     * Rencana aksi yang terkait tidak lagi berada di bulan deadline terbaru (mis. setelah
     * perpanjangan ke bulan lain) — pegawai perlu memilih ulang (plan E2 §3.4).
     */
    public function rencanaAksiTidakSesuaiBulanDeadline(): bool
    {
        $deadline = $this->deadline_terbaru ?? $this->tanggal_selesai;

        return $this->rencanaAksi !== null && $deadline !== null
            && ($this->rencanaAksi->tahun !== $deadline->year || $this->rencanaAksi->bulan !== $deadline->month);
    }

    /**
     * Deadline untuk tampilan (FR-2.1b): "10 Des 2026, 14.00 WIT", detik tidak ditampilkan.
     */
    public function deadlineLabel(): string
    {
        return self::formatDeadline($this->deadline_terbaru ?? $this->tanggal_selesai);
    }

    public static function formatDeadline(?CarbonInterface $deadline): string
    {
        if ($deadline === null) {
            return '-';
        }

        return $deadline->copy()->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y, H.i').' WIT';
    }

    /**
     * Lama keterlambatan untuk tampilan: menit, jam, atau hari (BR-2).
     */
    public function lamaTerlambatLabel(): ?string
    {
        if ($this->ketepatan_waktu !== KetepatanWaktu::Terlambat || $this->menit_terlambat === null) {
            return null;
        }

        return match (true) {
            $this->menit_terlambat < 60 => "{$this->menit_terlambat} menit",
            $this->menit_terlambat < 1440 => trim(intdiv($this->menit_terlambat, 60).' jam '.($this->menit_terlambat % 60 ?: '').($this->menit_terlambat % 60 ? ' menit' : '')),
            default => "{$this->hari_terlambat} hari",
        };
    }

    /**
     * Selama masa tenggang (MASA_TENGGANG_PENOLAKAN_JAM) setelah ditolak, tugas belum
     * benar-benar dihapus dan penolakannya masih bisa dibatalkan (lihat PenugasanActionService::
     * batalkanPenolakan()). Tidak berlaku untuk tugas mandiri — penolakannya (rejectMandiri)
     * memang didesain permanen sampai pegawai ubah & ajukan ulang secara manual.
     */
    public function masihBisaBatalkanPenolakan(): bool
    {
        return $this->status === self::STATUS_DITOLAK
            && ! $this->is_mandiri
            && $this->ditolak_pada !== null
            && $this->ditolak_pada->addHours(self::MASA_TENGGANG_PENOLAKAN_JAM)->isFuture();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_PROSES]);
    }

    public function scopePokok($query)
    {
        return $query->where('jenis', self::JENIS_POKOK);
    }

    public function scopeTambahan($query)
    {
        return $query->where('jenis', self::JENIS_TAMBAHAN);
    }

    public function scopeMandiri($query)
    {
        return $query->where('is_mandiri', true);
    }

    public function scopeDitugaskan($query)
    {
        return $query->where('is_mandiri', false);
    }

    public function scopeByPegawai($query, $pegawaiId)
    {
        return $query->where('pegawai_id', $pegawaiId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
