<?php

namespace Modules\Penugasan\Database\Seeders\Concerns;

use App\Models\MasterBidang;
use App\Models\MasterJabatan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Pegawai sintetis untuk development (email *.seed.penugasan@test.local, password
 * "password"), idempotent dan tidak menyentuh data pegawai riil. Dipakai bersama oleh
 * PenugasanDatabaseSeeder dan KinerjaDemoSeeder.
 */
trait MembuatPegawaiSeed
{
    /**
     * @return array<string, User>|null
     */
    protected function buatPegawaiTest(): ?array
    {
        $kodeJabatan = MasterJabatan::whereIn('kode', [
            'KABAN', 'SEKBAN', 'KASUBAG', 'JAFUNG', 'PELAKSANA', 'GATEK', 'KABID',
        ])->pluck('id', 'kode');

        $kodeBidang = MasterBidang::whereIn('kode', ['BAPPEDA', 'SEKRETARIAT', 'EKONOMI', 'IPW'])->pluck('id', 'kode');

        if ($kodeJabatan->count() < 7 || $kodeBidang->count() < 4) {
            return null;
        }

        $buat = function (string $nama, string $email, string $nomorIdentitas, string $kodeJab, string $kodeBid, ?User $atasan = null) use ($kodeJabatan, $kodeBidang): User {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['nama' => $nama, 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );

            $user->profile()->firstOrCreate([], [
                'nomor_identitas' => $nomorIdentitas,
                'tipe_identitas' => 'NIP',
                'jabatan_id' => $kodeJabatan[$kodeJab],
                'bidang_id' => $kodeBidang[$kodeBid],
                'jenis_kelamin' => 'L',
                'status_kepegawaian' => 'PNS',
                'status_aktif' => 'Aktif',
                'tanggal_masuk' => now()->subYears(5)->toDateString(),
                'atasan_langsung_id' => $atasan?->id,
            ]);

            return $user->fresh('profile');
        };

        $kaban = $buat('Kaban Seed Penugasan', 'kaban.seed.penugasan@test.local', '9000000000000001', 'KABAN', 'BAPPEDA');
        $sekban = $buat('Sekban Seed Penugasan', 'sekban.seed.penugasan@test.local', '9000000000000002', 'SEKBAN', 'SEKRETARIAT', $kaban);
        $kasubag = $buat('Kasubag Seed Penugasan', 'kasubag.seed.penugasan@test.local', '9000000000000003', 'KASUBAG', 'SEKRETARIAT', $sekban);
        $jafungSekretariat = $buat('Jafung Sekretariat Seed Penugasan', 'jafung.sekretariat.seed.penugasan@test.local', '9000000000000004', 'JAFUNG', 'SEKRETARIAT', $sekban);
        $pelaksanaSekretariat = $buat('Pelaksana Sekretariat Seed Penugasan', 'pelaksana.sekretariat.seed.penugasan@test.local', '9000000000000005', 'PELAKSANA', 'SEKRETARIAT', $kasubag);
        $kabidEkonomi = $buat('Kabid Ekonomi Seed Penugasan', 'kabid.ekonomi.seed.penugasan@test.local', '9000000000000006', 'KABID', 'EKONOMI', $kaban);
        $jafungEkonomi = $buat('Jafung Ekonomi Seed Penugasan', 'jafung.ekonomi.seed.penugasan@test.local', '9000000000000007', 'JAFUNG', 'EKONOMI', $kabidEkonomi);
        $pelaksanaEkonomi1 = $buat('Pelaksana Ekonomi 1 Seed Penugasan', 'pelaksana.ekonomi1.seed.penugasan@test.local', '9000000000000008', 'PELAKSANA', 'EKONOMI', $kabidEkonomi);
        $pelaksanaEkonomi2 = $buat('Pelaksana Ekonomi 2 Seed Penugasan', 'pelaksana.ekonomi2.seed.penugasan@test.local', '9000000000000009', 'PELAKSANA', 'EKONOMI', $kabidEkonomi);
        $gatekEkonomi = $buat('Gatek Ekonomi Seed Penugasan', 'gatek.ekonomi.seed.penugasan@test.local', '9000000000000010', 'GATEK', 'EKONOMI', $kabidEkonomi);
        $kabidIpw = $buat('Kabid IPW Seed Penugasan', 'kabid.ipw.seed.penugasan@test.local', '9000000000000011', 'KABID', 'IPW', $kaban);
        $pelaksanaIpw = $buat('Pelaksana IPW Seed Penugasan', 'pelaksana.ipw.seed.penugasan@test.local', '9000000000000012', 'PELAKSANA', 'IPW', $kabidIpw);

        return [
            'kaban' => $kaban,
            'sekban' => $sekban,
            'kasubag' => $kasubag,
            'jafung_sekretariat' => $jafungSekretariat,
            'pelaksana_sekretariat' => $pelaksanaSekretariat,
            'kabid_ekonomi' => $kabidEkonomi,
            'jafung_ekonomi' => $jafungEkonomi,
            'pelaksana_ekonomi_1' => $pelaksanaEkonomi1,
            'pelaksana_ekonomi_2' => $pelaksanaEkonomi2,
            'gatek_ekonomi' => $gatekEkonomi,
            'kabid_ipw' => $kabidIpw,
            'pelaksana_ipw' => $pelaksanaIpw,
        ];
    }
}
