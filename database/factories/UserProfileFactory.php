<?php

namespace Database\Factories;

use App\Models\MasterBidang;
use App\Models\MasterJabatan;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
{
    /**
     * Define the model's default state: pegawai PNS aktif berjabatan Pelaksana di
     * sebuah bidang, tanpa atasan langsung.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nomor_identitas' => fake()->unique()->numerify('19##############'),
            'tipe_identitas' => 'NIP',
            'jabatan_id' => fn (): int => $this->jabatan('PELAKSANA', 'Pelaksana', 5)->id,
            'bidang_id' => fn (): int => MasterBidang::firstOrCreate(
                ['kode' => 'EKONOMI'],
                ['nama' => 'Bidang Ekonomi'],
            )->id,
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'status_kepegawaian' => 'PNS',
            'status_aktif' => 'Aktif',
            'atasan_langsung_id' => null,
        ];
    }

    public function statusKepegawaian(string $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_kepegawaian' => $status,
        ]);
    }

    public function kontrak(): static
    {
        return $this->statusKepegawaian('Kontrak')->state(fn (array $attributes): array => [
            'tipe_identitas' => 'ID',
            'jabatan_id' => fn (): int => $this->jabatan('GATEK', 'Tenaga Teknis', 6)->id,
        ]);
    }

    /**
     * Jabatan berdasarkan kode master_jabatan (ADMIN, KABAN, SEKBAN, KABID, KASUBAG, JAFUNG, PELAKSANA, GATEK).
     */
    public function berjabatan(string $kode, ?string $nama = null, int $level = 5): static
    {
        return $this->state(fn (array $attributes): array => [
            'jabatan_id' => fn (): int => $this->jabatan($kode, $nama ?? $kode, $level)->id,
        ]);
    }

    public function atasan(User $atasan): static
    {
        return $this->state(fn (array $attributes): array => [
            'atasan_langsung_id' => $atasan->id,
        ]);
    }

    private function jabatan(string $kode, string $nama, int $level): MasterJabatan
    {
        return MasterJabatan::firstOrCreate(['kode' => $kode], ['nama' => $nama, 'level' => $level]);
    }
}
