<?php

namespace Tests\Feature\Models;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserKinerjaHelperTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, bool}>
     */
    public static function statusKepegawaianProvider(): array
    {
        return [
            'PNS' => ['PNS', true],
            'CPNS' => ['CPNS', true],
            'PPPK' => ['PPPK', true],
            'Kontrak' => ['Kontrak', false],
        ];
    }

    #[DataProvider('statusKepegawaianProvider')]
    public function test_is_asn_berdasarkan_status_kepegawaian(string $status, bool $harapan): void
    {
        $profil = UserProfile::factory()->statusKepegawaian($status)->create();

        $this->assertSame($harapan, $profil->user->isAsn());
    }

    public function test_user_tanpa_profil_bukan_asn_dan_tanpa_pejabat_penilai(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->isAsn());
        $this->assertNull($user->pejabatPenilai());
    }

    public function test_pejabat_penilai_adalah_atasan_langsung(): void
    {
        $atasan = UserProfile::factory()->create()->user;
        $pegawai = UserProfile::factory()->atasan($atasan)->create()->user;

        $this->assertTrue($pegawai->pejabatPenilai()->is($atasan));
    }

    public function test_bawahan_asn_langsung_hanya_asn_aktif_dan_langsung(): void
    {
        $atasan = UserProfile::factory()->create()->user;
        $pns = UserProfile::factory()->atasan($atasan)->create()->user;
        $pppkCuti = UserProfile::factory()->atasan($atasan)->statusKepegawaian('PPPK')
            ->state(['status_aktif' => 'Cuti'])->create()->user;
        UserProfile::factory()->atasan($atasan)->kontrak()->create();
        UserProfile::factory()->atasan($atasan)->state(['status_aktif' => 'Pensiun'])->create();
        UserProfile::factory()->atasan($pns)->create();

        $bawahan = $atasan->bawahanAsnLangsung()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$pns->id, $pppkCuti->id], $bawahan);
    }
}
