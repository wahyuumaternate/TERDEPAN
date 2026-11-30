<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Penugasan\Database\Factories\JejakAuditFactory;

/**
 * Satu baris jejak audit: siapa mengubah apa, kapan, dari nilai apa ke nilai apa,
 * dan alasannya. Hanya ditambah, tidak pernah diubah (lihat CatatJejakAudit).
 */
class JejakAudit extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected static function newFactory(): JejakAuditFactory
    {
        return JejakAuditFactory::new();
    }

    public const UPDATED_AT = null;

    protected $table = 'knj_jejak_audit';

    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'aksi',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
