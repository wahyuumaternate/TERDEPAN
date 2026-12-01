<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;
use Modules\TerminalData\Models\TdFile;

/**
 * Bukti dukung penugasan (PRD E3): berkas Terminal Data atau link berjudul. Juga dipakai
 * sebagai pivot penugasan <-> td_files (Penugasan::eviden()) agar satu baris TdFile bisa
 * ditautkan ke banyak penugasan grup kolektif tanpa digandakan — lihat migration
 * create_knj_penugasan_eviden_table dan docs/analysis/rekomendasi-arsitektur-eviden-kinerja.md §2.1.
 */
class PenugasanEviden extends Pivot
{
    use SerializesDatesWithOffset;

    public const JENIS_BERKAS = 'berkas';

    public const JENIS_LINK = 'link';

    protected $table = 'knj_penugasan_eviden';

    public $incrementing = false;

    public $timestamps = true;

    protected $keyType = 'string';

    protected $fillable = [
        'penugasan_id',
        'jenis',
        'td_file_id',
        'url',
        'judul',
        'is_internal',
        'created_by',
    ];

    protected $attributes = [
        'jenis' => self::JENIS_BERKAS,
        'is_internal' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(TdFile::class, 'td_file_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isLink(): bool
    {
        return $this->jenis === self::JENIS_LINK;
    }

    /**
     * Judul untuk tampilan: judul link, atau nama asli berkas.
     */
    public function labelTampil(): string
    {
        return $this->isLink()
            ? (string) $this->judul
            : (string) ($this->judul ?: $this->file?->original_name);
    }
}
