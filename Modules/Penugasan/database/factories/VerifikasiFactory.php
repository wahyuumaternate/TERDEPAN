<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Verifikasi;

/**
 * @extends Factory<Verifikasi>
 */
class VerifikasiFactory extends Factory
{
    protected $model = Verifikasi::class;

    public function definition(): array
    {
        return [
            'penugasan_id' => Penugasan::factory()->selesai(),
            'verifikator_id' => User::factory(),
            'hasil' => HasilVerifikasi::Diterima,
            'kualitas' => RatingEkspektasi::Sesuai,
            'kuantitas_tercapai' => true,
        ];
    }

    public function diterima(RatingEkspektasi $kualitas = RatingEkspektasi::Sesuai): static
    {
        return $this->state(fn (array $attributes): array => [
            'hasil' => HasilVerifikasi::Diterima,
            'kualitas' => $kualitas,
            'kuantitas_tercapai' => true,
            'catatan' => $kualitas === RatingEkspektasi::Sesuai ? null : 'Catatan kualitas.',
        ]);
    }

    public function revisi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'hasil' => HasilVerifikasi::Revisi,
            'kualitas' => null,
            'kuantitas_tercapai' => null,
            'catatan' => 'Lengkapi lampiran data.',
            'deadline_revisi' => now()->addDays(3)->setTime(23, 59, 59),
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn (array $attributes): array => [
            'hasil' => HasilVerifikasi::Ditolak,
            'kualitas' => RatingEkspektasi::DiBawah,
            'kuantitas_tercapai' => false,
            'catatan' => 'Hasil tidak sesuai permintaan.',
        ]);
    }
}
