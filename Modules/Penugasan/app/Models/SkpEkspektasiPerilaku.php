<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\SkpEkspektasiPerilakuFactory;
use Modules\Penugasan\Enums\AspekBerakhlak;

/**
 * Ekspektasi khusus pimpinan untuk satu aspek BerAKHLAK pada SKP (FR-1.4).
 */
class SkpEkspektasiPerilaku extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_skp_ekspektasi_perilaku';

    protected $fillable = ['skp_id', 'aspek', 'ekspektasi'];

    protected static function newFactory(): SkpEkspektasiPerilakuFactory
    {
        return SkpEkspektasiPerilakuFactory::new();
    }

    protected function casts(): array
    {
        return [
            'aspek' => AspekBerakhlak::class,
        ];
    }

    public function skp(): BelongsTo
    {
        return $this->belongsTo(Skp::class);
    }
}
