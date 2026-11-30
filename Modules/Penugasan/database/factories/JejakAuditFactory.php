<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Models\Penugasan;

/**
 * @extends Factory<JejakAudit>
 */
class JejakAuditFactory extends Factory
{
    protected $model = JejakAudit::class;

    /**
     * Bawaan: perubahan nama tugas oleh seorang user.
     */
    public function definition(): array
    {
        return [
            'auditable_type' => (new Penugasan)->getMorphClass(),
            'auditable_id' => Penugasan::factory(),
            'aksi' => 'ubah',
            'nilai_lama' => ['nama_tugas' => fake()->sentence(3)],
            'nilai_baru' => ['nama_tugas' => fake()->sentence(3)],
            'alasan' => null,
            'user_id' => User::factory(),
        ];
    }

    public function untuk(Model $model): static
    {
        return $this->state(fn (array $attributes): array => [
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
        ]);
    }

    public function olehSistem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
        ]);
    }
}
