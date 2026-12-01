<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\UmpanBalikPerilakuAspekFactory;
use Modules\Penugasan\Enums\AspekBerakhlak;

/**
 * Isi umpan balik untuk satu aspek BerAKHLAK dalam umpan balik perilaku bulanan.
 */
class UmpanBalikPerilakuAspek extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    protected $table = 'knj_umpan_balik_perilaku_aspek';

    protected $fillable = ['umpan_balik_perilaku_id', 'aspek', 'umpan_balik'];

    protected static function newFactory(): UmpanBalikPerilakuAspekFactory
    {
        return UmpanBalikPerilakuAspekFactory::new();
    }

    protected function casts(): array
    {
        return [
            'aspek' => AspekBerakhlak::class,
        ];
    }

    public function umpanBalikPerilaku(): BelongsTo
    {
        return $this->belongsTo(UmpanBalikPerilaku::class, 'umpan_balik_perilaku_id');
    }
}
