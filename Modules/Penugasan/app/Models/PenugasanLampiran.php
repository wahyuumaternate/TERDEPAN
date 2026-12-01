<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\PenugasanLampiranFactory;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;

/**
 * Lampiran referensi penugasan (FR-2.10): berkas atau folder Terminal Data, atau link eksternal.
 * Siapa pun yang boleh melihat penugasan boleh membuka lampirannya.
 */
class PenugasanLampiran extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    public const JENIS_BERKAS = 'berkas';

    public const JENIS_FOLDER = 'folder';

    public const JENIS_LINK = 'link';

    public const JENISES = [self::JENIS_BERKAS, self::JENIS_FOLDER, self::JENIS_LINK];

    protected $table = 'knj_penugasan_lampiran';

    protected $fillable = ['penugasan_id', 'jenis', 'td_file_id', 'td_folder_id', 'url', 'judul', 'created_by'];

    protected static function newFactory(): PenugasanLampiranFactory
    {
        return PenugasanLampiranFactory::new();
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(TdFile::class, 'td_file_id');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(TdFolder::class, 'td_folder_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
