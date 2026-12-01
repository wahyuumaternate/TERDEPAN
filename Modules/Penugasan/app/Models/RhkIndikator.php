<?php

namespace Modules\Penugasan\Models;

use App\Models\Concerns\SerializesDatesWithOffset;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Penugasan\Database\Factories\RhkIndikatorFactory;

class RhkIndikator extends Model
{
    use HasFactory, HasUuids, SerializesDatesWithOffset;

    public const ASPEK_KUANTITAS = 'kuantitas';

    public const ASPEK_KUALITAS = 'kualitas';

    public const ASPEK_WAKTU = 'waktu';

    public const ASPEKS = [self::ASPEK_KUANTITAS, self::ASPEK_KUALITAS, self::ASPEK_WAKTU];

    protected $table = 'knj_rhk_indikator';

    protected $fillable = ['rhk_id', 'aspek', 'teks_indikator', 'target'];

    protected static function newFactory(): RhkIndikatorFactory
    {
        return RhkIndikatorFactory::new();
    }

    public function rhk(): BelongsTo
    {
        return $this->belongsTo(Rhk::class);
    }
}
