<?php

namespace Modules\Penugasan\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Penugasan\Http\Requests\BuktiDukung\SubmitPenugasanRequest;
use Modules\Penugasan\Http\Requests\BuktiDukung\TambahLinkBuktiDukungRequest;
use Modules\Penugasan\Http\Requests\BuktiDukung\UnggahBuktiDukungRequest;
use Modules\Penugasan\Http\Requests\Penugasan\AjukanPerpanjanganRequest;
use Modules\Penugasan\Http\Requests\Penugasan\ApproveMandiriRequest;
use Modules\Penugasan\Http\Requests\Penugasan\KaitkanRencanaAksiRequest;
use Modules\Penugasan\Http\Requests\Penugasan\PutuskanPerpanjanganRequest;
use Modules\Penugasan\Http\Requests\Penugasan\RevisiPenugasanRequest;
use Modules\Penugasan\Http\Requests\Penugasan\StoreLampiranRequest;
use Modules\Penugasan\Http\Requests\Penugasan\StorePenugasanGrupRequest;
use Modules\Penugasan\Http\Requests\Penugasan\StorePenugasanRequest;
use Modules\Penugasan\Http\Requests\Penugasan\TerimaPenugasanRequest;
use Modules\Penugasan\Http\Requests\Penugasan\UpdatePenugasanRequest;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\Penugasan\Services\AtasanMandiriEligibility;
use Modules\Penugasan\Services\BuktiDukungService;
use Modules\Penugasan\Services\LampiranPenugasanService;
use Modules\Penugasan\Services\PenugasanActionService;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * @OA\Tag(
 *     name="Penugasan",
 *     description="API Penugasan. Status: pending, proses, revisi, terlambat, selesai, ditolak. Deadline = tanggal + jam WIT (YYYY-MM-DD, YYYY-MM-DD HH:MM, atau YYYY-MM-DD HH:MM:SS; tanpa jam = 23:59:59). Saat diajukan Selesai, ketepatan_waktu dihitung sampai detik (tepat_waktu/terlambat, sekali terlambat tetap terlambat). Bobot dan prioritas tidak dipakai lagi; prioritas/bobot_persen yang dikirim diabaikan."
 * )
 *
 * @OA\Get(
 *     path="/penugasan",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="List penugasan, urut deadline terdekat (filter: jenis, status, pegawai_id, rhk_id, bulan=YYYY-MM)",
 *
 *     @OA\Parameter(name="jenis", in="query", @OA\Schema(type="string", enum={"pokok","tambahan"})),
 *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"pending","proses","revisi","terlambat","selesai","ditolak"})),
 *     @OA\Parameter(name="pegawai_id", in="query", @OA\Schema(type="integer")),
 *     @OA\Parameter(name="rhk_id", in="query", @OA\Schema(type="string", format="uuid")),
 *     @OA\Parameter(name="bulan", in="query", description="Bulan deadline, format YYYY-MM", @OA\Schema(type="string", example="2027-03")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Get(
 *     path="/penugasan/{id}",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Detail penugasan",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki akses"),
 *     @OA\Response(response=404, description="Penugasan tidak ditemukan")
 * )
 *
 * @OA\Post(
 *     path="/penugasan",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Buat penugasan baru. pegawai_id == user login berarti tugas mandiri (wajib sertakan atasan_id, menunggu approval atasan); selain itu pemberi_tugas_id otomatis diisi user login",
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(
 *             required={"pegawai_id","jenis","nama_tugas","deskripsi","tanggal_mulai","tanggal_selesai"},
 *
 *             @OA\Property(property="pegawai_id", type="integer", example=1),
 *             @OA\Property(property="atasan_id", type="integer", example=2, description="Wajib jika pegawai_id == user login (tugas mandiri)"),
 *             @OA\Property(property="jenis", type="string", enum={"pokok","tambahan"}, example="tambahan"),
 *             @OA\Property(property="rencana_aksi_id", type="string", format="uuid", nullable=true, description="Rencana aksi penerima di bulan deadline. Tugas pokok ASN wajib terkait sebelum diterima (boleh dipilih penerima saat terima)"),
 *             @OA\Property(property="nama_tugas", type="string", example="Menyusun laporan triwulan"),
 *             @OA\Property(property="deskripsi", type="string", example="Menyusun dan mengumpulkan laporan triwulan bidang"),
 *             @OA\Property(property="alasan_penugasan", type="string", example="Menggantikan staf yang cuti"),
 *             @OA\Property(property="tanggal_mulai", type="string", format="date", example="2026-08-01"),
 *             @OA\Property(property="tanggal_selesai", type="string", example="2026-08-15 14:00", description="Deadline WIT; tanpa jam = 23:59:59"),
 *             @OA\Property(property="target_value", type="number", example=1),
 *             @OA\Property(property="satuan", type="string", example="dokumen"),
 *             @OA\Property(property="lampiran", type="array", description="Lampiran referensi opsional (maks. 10)", @OA\Items(
 *                 @OA\Property(property="jenis", type="string", enum={"berkas","folder","link"}),
 *                 @OA\Property(property="judul", type="string"),
 *                 @OA\Property(property="url", type="string"),
 *                 @OA\Property(property="td_file_id", type="string", format="uuid"),
 *                 @OA\Property(property="td_folder_id", type="string", format="uuid")
 *             ))
 *         )
 *     ),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Tidak memiliki hak akses untuk memberikan tugas ke pegawai ini"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Put(
 *     path="/penugasan/{id}",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Update penugasan (pemberi tugas saat status pending, atau pegawai sendiri untuk tugas mandiri berstatus ditolak)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Delete(
 *     path="/penugasan/{id}",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Hapus penugasan (pemberi tugas saat status pending, atau pegawai sendiri untuk tugas mandiri berstatus ditolak)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin")
 * )
 *
 * @OA\Get(
 *     path="/penugasan/atasan-mandiri",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Daftar kandidat atasan yang boleh dipilih user login saat mengajukan tugas mandiri",
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/approve-mandiri",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan terpilih menyetujui tugas mandiri (pending -> proses). tanggal_mulai, deadline_terbaru, dan rencana_aksi_id opsional (atasan boleh mengubah kaitan rencana aksi). Tugas pokok ASN wajib sudah terkait rencana aksi",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/reject-mandiri",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan terpilih menolak tugas mandiri (pending -> ditolak), wajib alasan_reject",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/terima",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pegawai menerima penugasan bukan-mandiri (pending -> proses). Tugas pokok ASN yang belum terkait wajib menyertakan rencana_aksi_id",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=false, @OA\JsonContent(@OA\Property(property="rencana_aksi_id", type="string", format="uuid", nullable=true))),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/tolak",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pegawai menolak penugasan bukan-mandiri (status pending)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(required={"alasan_penolakan"}, @OA\Property(property="alasan_penolakan", type="string"))
 *     ),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/submit",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pegawai mengajukan Selesai (proses/revisi/terlambat -> selesai). Wajib minimal satu bukti dukung (berkas atau link); capaian_kuantitas wajib bila tugas punya target_value. ketepatan_waktu dihitung saat ini",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=false, @OA\JsonContent(@OA\Property(property="capaian_kuantitas", type="number", example=3, description="Wajib bila tugas punya target"))),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai, belum ada bukti dukung, atau capaian belum diisi")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/nilai",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan mengisi realisasi (selesai, belum dinilai). Menghitung nilai_awal, persentase_terlambat, nilai_akhir",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(
 *             required={"realisasi_persen"},
 *
 *             @OA\Property(property="realisasi_persen", type="number", example=90),
 *             @OA\Property(property="bobot_persen", type="number", example=80, description="Wajib jika belum pernah diisi sebelumnya"),
 *             @OA\Property(property="catatan_validasi", type="string")
 *         )
 *     ),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Validasi gagal, status tidak sesuai, atau sudah dinilai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/revisi",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan memberi revisi pasca-Selesai, hanya sebelum dinilai (selesai -> revisi, deadline_terbaru diperbarui)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(required={"catatan_revisi","deadline_baru"}, @OA\Property(property="catatan_revisi", type="string"), @OA\Property(property="deadline_baru", type="string", example="2026-08-20 10:00", description="Tanpa jam = 23:59:59 WIT"))
 *     ),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai atau sudah dinilai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/perpanjangan-waktu",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pegawai mengajukan perpanjangan waktu (maks. 3x disetujui), wajib alasan_pengajuan. deadline_diminta harus setelah deadline terbaru (sampai detik)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"deadline_diminta","alasan_pengajuan"},
 *
 *         @OA\Property(property="deadline_diminta", type="string", example="2026-08-20 16:00", description="Tanpa jam = 23:59:59 WIT"),
 *         @OA\Property(property="alasan_pengajuan", type="string")
 *     )),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Status tidak sesuai atau kuota habis")
 * )
 *
 * @OA\Get(
 *     path="/penugasan/{id}/perpanjangan-waktu",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Riwayat pengajuan perpanjangan waktu tugas",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/perpanjangan-waktu/{perpanjanganId}/setujui",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan menyetujui perpanjangan waktu, wajib deadline_disetujui (boleh beda dari yang diminta)",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *     @OA\Parameter(name="perpanjanganId", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/perpanjangan-waktu/{perpanjanganId}/tolak",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Atasan menolak perpanjangan waktu",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *     @OA\Parameter(name="perpanjanganId", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin")
 * )
 *
 * @OA\Get(
 *     path="/penugasan/{id}/bukti-dukung",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Daftar bukti dukung tugas (berkas dan link). Berkas menyertakan download_url",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki akses")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/bukti-dukung",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Unggah berkas bukti dukung (multipart, maks. 100MB, dokumen/gambar). Grup kolektif: hanya koordinator, berlaku untuk semua anggota",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
 *         required={"file"},
 *
 *         @OA\Property(property="file", type="string", format="binary"),
 *         @OA\Property(property="is_internal", type="boolean", description="Tidak ditampilkan di link bukti dukung publik")
 *     ))),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Bukan pemilik/koordinator atau status tidak mengizinkan"),
 *     @OA\Response(response=422, description="Berkas tidak valid")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/bukti-dukung/link",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Tambah bukti dukung berupa link (http/https) dengan judul",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"url","judul"},
 *
 *         @OA\Property(property="url", type="string", example="https://drive.google.com/..."),
 *         @OA\Property(property="judul", type="string", example="Foto kegiatan rapat"),
 *         @OA\Property(property="is_internal", type="boolean")
 *     )),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Delete(
 *     path="/penugasan/{id}/bukti-dukung/{bukti}",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Hapus bukti dukung (berkas atau link) selama tugas belum Selesai",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *     @OA\Parameter(name="bukti", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=404, description="Bukti dukung tidak ditemukan")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/rencana-aksi",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Penerima ASN mengaitkan atau memilih ulang rencana aksinya (anggota grup, atau setelah deadline pindah bulan). null melepas kaitan selama tugas masih pending",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"rencana_aksi_id"}, @OA\Property(property="rencana_aksi_id", type="string", format="uuid", nullable=true))),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Rencana aksi bukan milik penerima, beda bulan deadline, atau SKP belum sesuai")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/lampiran",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pemberi tugas menambah lampiran referensi (berkas/folder Terminal Data atau link). Pada grup berlaku untuk semua anggota",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"jenis"},
 *
 *         @OA\Property(property="jenis", type="string", enum={"berkas","folder","link"}),
 *         @OA\Property(property="judul", type="string", description="Wajib untuk link"),
 *         @OA\Property(property="url", type="string", description="Wajib untuk link"),
 *         @OA\Property(property="td_file_id", type="string", format="uuid", description="Wajib untuk berkas"),
 *         @OA\Property(property="td_folder_id", type="string", format="uuid", description="Wajib untuk folder")
 *     )),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Delete(
 *     path="/penugasan/{id}/lampiran/{lampiran}",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Pemberi tugas menghapus lampiran referensi",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *     @OA\Parameter(name="lampiran", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=404, description="Lampiran tidak ditemukan")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/berikan-tugas-grup",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Beri satu tugas ke lebih dari satu pegawai sekaligus (mode kolektif/per_orang)",
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(
 *             required={"pegawai_ids","mode_grup","jenis","nama_tugas","deskripsi","tanggal_mulai","tanggal_selesai"},
 *
 *             @OA\Property(property="pegawai_ids", type="array", @OA\Items(type="integer"), example={2,3,4}),
 *             @OA\Property(property="mode_grup", type="string", enum={"kolektif","per_orang"}),
 *             @OA\Property(property="koordinator_id", type="integer", description="Wajib jika mode_grup = kolektif"),
 *             @OA\Property(property="rencana_aksi_ids", type="object", description="Map pegawai_id => rencana_aksi_id (opsional, per anggota)", example={"2":"9d6c...","3":null}),
 *             @OA\Property(property="tanggal_selesai", type="string", example="2026-08-15 14:00")
 *         )
 *     ),
 *
 *     @OA\Response(response=201, description="Created"),
 *     @OA\Response(response=403, description="Tidak memiliki hak akses ke salah satu pegawai"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Post(
 *     path="/penugasan/{id}/progress",
 *     security={{"bearerAuth":{}}},
 *     tags={"Penugasan"},
 *     summary="Catat progress harian dan update progress_persen berjalan",
 *
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
 *
 *     @OA\RequestBody(
 *         required=true,
 *
 *         @OA\JsonContent(
 *             required={"progress_persen","deskripsi_kegiatan"},
 *
 *             @OA\Property(property="progress_persen", type="number", example=50),
 *             @OA\Property(property="deskripsi_kegiatan", type="string", example="Mengumpulkan data dari bidang terkait"),
 *             @OA\Property(property="kendala", type="string", nullable=true)
 *         )
 *     ),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak memiliki izin"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 */
class PenugasanController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly PenugasanActionService $actionService) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Penugasan::with(['pegawai:id,nama', 'pemberiTugas:id,nama', 'validator:id,nama', 'rencanaAksi.rhk:id,urutan,jenis,teks_rhk']);

        // Default: hanya penugasan milik sendiri atau yang diberikan sendiri,
        // kecuali eksplisit filter pegawai_id oleh atasan yang berhak.
        if ($request->filled('pegawai_id')) {
            $query->where('pegawai_id', $request->integer('pegawai_id'));
        } else {
            $query->where(function ($q) use ($user) {
                $q->where('pegawai_id', $user->id)->orWhere('pemberi_tugas_id', $user->id);
            });
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->string('jenis'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('rhk_id')) {
            $query->whereHas('rencanaAksi', fn ($q) => $q->where('rhk_id', $request->string('rhk_id')));
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $request->get('bulan'), $periode)) {
            $query->whereBetween('deadline_terbaru', app(PeriodeKinerja::class)->rentang((int) $periode[1], (int) $periode[2]));
        }

        // FR-2.8: diurutkan dari deadline terdekat.
        $data = $query->orderBy('deadline_terbaru')->orderBy('created_at')->paginate($request->integer('per_page', 20));

        return response()->json([
            'status' => true,
            'message' => 'List penugasan',
            'data' => $data,
        ]);
    }

    public function store(StorePenugasanRequest $request)
    {
        try {
            $validated = $request->validated();

            $penugasan = $this->actionService->buat($validated, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Penugasan berhasil dibuat',
                'data' => $penugasan,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'data' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage() ?: 'Tidak memiliki hak akses untuk memberikan tugas ke pegawai ini',
                'data' => null,
            ], 403);
        }
    }

    /**
     * Beri satu tugas ke lebih dari satu pegawai sekaligus (aturan bisnis §1.D).
     */
    public function berikanTugasGrup(StorePenugasanGrupRequest $request)
    {
        try {
            $validated = $request->validated();

            $rows = $this->actionService->buatGrup($validated, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Penugasan grup berhasil dibuat',
                'data' => $rows,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki hak akses untuk memberikan tugas ke salah satu pegawai', 'data' => null], 403);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Salah satu pegawai tidak ditemukan', 'data' => null], 404);
        }
    }

    /**
     * Daftar kandidat atasan yang boleh dipilih user login untuk tugas mandiri.
     */
    public function atasanMandiri(Request $request)
    {
        $kandidat = app(AtasanMandiriEligibility::class)->kandidatUntuk($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Daftar kandidat atasan',
            'data' => $kandidat->values(['id', 'nama']),
        ]);
    }

    public function show(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::with([
                'pegawai:id,nama', 'pemberiTugas:id,nama', 'validator:id,nama',
                'eviden', 'buktiDukung.file:id,original_name,extension,size', 'progress' => fn ($q) => $q->orderByDesc('tanggal'),
                'historyRevisi' => fn ($q) => $q->orderByDesc('revisi_ke'),
                'perpanjanganWaktu' => fn ($q) => $q->orderByDesc('created_at'),
                'rencanaAksi.rhk:id,skp_id,urutan,jenis,teks_rhk', 'lampiran',
            ])->findOrFail($id);

            $this->authorize('view', $penugasan);

            return response()->json([
                'status' => true,
                'message' => 'Detail penugasan',
                'data' => $penugasan,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Penugasan tidak ditemukan',
                'data' => null,
            ], 404);
        } catch (AuthorizationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Tidak memiliki akses ke penugasan ini',
                'data' => null,
            ], 403);
        }
    }

    public function update(UpdatePenugasanRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validated();

            $penugasan = $this->actionService->perbarui($penugasan, $validated, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Penugasan berhasil diperbarui',
                'data' => $penugasan,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    public function destroy(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $this->actionService->hapus($penugasan, $request->user());

            return response()->json(['status' => true, 'message' => 'Penugasan berhasil dihapus', 'data' => null]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function terima(TerimaPenugasanRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $penugasan = $this->actionService->terima($penugasan, $request->user(), $request->validated('rencana_aksi_id'));

            return response()->json(['status' => true, 'message' => 'Penugasan diterima dan mulai dikerjakan', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => collect($e->errors())->flatten()->first(), 'data' => null], 422);
        }
    }

    public function tolak(Request $request, string $id)
    {
        try {
            $validated = $request->validate(['alasan_penolakan' => 'required|string|max:1000']);
            $penugasan = Penugasan::findOrFail($id);
            $this->actionService->tolak($penugasan, $request->user(), $validated['alasan_penolakan']);

            return response()->json(['status' => true, 'message' => 'Penugasan berhasil ditolak', 'data' => null]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => collect($e->errors())->flatten()->first(), 'data' => $e->errors()], 422);
        }
    }

    public function batalkanPenolakan(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $penugasan = $this->actionService->batalkanPenolakan($penugasan, $request->user());

            return response()->json(['status' => true, 'message' => 'Penolakan dibatalkan, tugas kembali berstatus Pending', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function submit(SubmitPenugasanRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $penugasan = $this->actionService->submit($penugasan, $request->user(), $request->validated('capaian_kuantitas'));

            return response()->json(['status' => true, 'message' => 'Penugasan berhasil diajukan Selesai', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => collect($e->errors())->flatten()->first(), 'data' => $e->errors()], 422);
        }
    }

    /**
     * Atasan mengisi realisasi tugas berstatus Selesai yang belum pernah dinilai.
     */
    public function nilai(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validate(PenugasanActionService::aturanNilai());

            $penugasan = $this->actionService->nilai($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Penilaian berhasil disimpan', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    /**
     * Atasan memberi revisi pasca-Selesai, hanya sebelum dinilai (aturan E8).
     */
    public function revisi(RevisiPenugasanRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validated();

            $penugasan = $this->actionService->revisi($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Revisi berhasil diberikan', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    /**
     * Atasan terpilih menyetujui tugas mandiri (pending -> proses).
     */
    public function approveMandiri(ApproveMandiriRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validated();

            $penugasan = $this->actionService->approveMandiri($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Tugas mandiri disetujui', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    /**
     * Atasan terpilih menolak tugas mandiri (pending -> ditolak).
     */
    public function rejectMandiri(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validate([
                'alasan_reject' => 'required|string|max:1000',
            ]);

            $penugasan = $this->actionService->rejectMandiri($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Tugas mandiri ditolak', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    /**
     * Pegawai mengajukan perpanjangan waktu (aturan E7), maks. 3x disetujui.
     */
    public function ajukanPerpanjangan(AjukanPerpanjanganRequest $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validated();

            $pengajuan = $this->actionService->ajukanPerpanjangan($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Pengajuan perpanjangan waktu berhasil dikirim', 'data' => $pengajuan], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    public function riwayatPerpanjangan(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $this->authorize('view', $penugasan);

            $riwayat = $penugasan->perpanjanganWaktu()->orderByDesc('created_at')->get();

            return response()->json(['status' => true, 'message' => 'Riwayat perpanjangan waktu', 'data' => $riwayat]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses ke penugasan ini', 'data' => null], 403);
        }
    }

    public function setujuiPerpanjangan(PutuskanPerpanjanganRequest $request, string $id, string $perpanjanganId)
    {
        return $this->putuskanPerpanjangan($request, $id, $perpanjanganId, disetujui: true);
    }

    public function tolakPerpanjangan(PutuskanPerpanjanganRequest $request, string $id, string $perpanjanganId)
    {
        return $this->putuskanPerpanjangan($request, $id, $perpanjanganId, disetujui: false);
    }

    private function putuskanPerpanjangan(PutuskanPerpanjanganRequest $request, string $id, string $perpanjanganId, bool $disetujui)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $validated = $request->validated();

            $pengajuan = $this->actionService->putuskanPerpanjangan($penugasan, $perpanjanganId, $disetujui, $validated, $request->user());

            $message = $disetujui ? 'Perpanjangan waktu disetujui' : 'Perpanjangan waktu ditolak';

            return response()->json(['status' => true, 'message' => $message, 'data' => $pengajuan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan atau pengajuan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    public function updateProgress(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'progress_persen' => 'required|numeric|min:0|max:100',
                'deskripsi_kegiatan' => 'required|string',
                'kendala' => 'nullable|string',
            ]);

            $penugasan = Penugasan::findOrFail($id);
            $penugasan = $this->actionService->updateProgress($penugasan, $validated, $request->user());

            return response()->json(['status' => true, 'message' => 'Progress berhasil dicatat', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    /**
     * FR-2.6 / plan E2 §3.4: penerima mengaitkan atau memilih ulang rencana aksinya.
     */
    public function kaitkanRencanaAksi(KaitkanRencanaAksiRequest $request, string $id)
    {
        try {
            $penugasan = $this->actionService->kaitkanRencanaAksi(Penugasan::findOrFail($id), $request->validated('rencana_aksi_id'), $request->user());

            return response()->json(['status' => true, 'message' => 'Kaitan rencana aksi disimpan', 'data' => $penugasan]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal', 'data' => $e->errors()], 422);
        }
    }

    public function tambahLampiran(StoreLampiranRequest $request, string $id, LampiranPenugasanService $lampiranService)
    {
        try {
            $lampiran = $lampiranService->tambah(Penugasan::findOrFail($id), $request->validated(), $request->user());

            return response()->json(['status' => true, 'message' => 'Lampiran ditambahkan', 'data' => $lampiran->first()], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function hapusLampiran(Request $request, string $id, string $lampiranId, LampiranPenugasanService $lampiranService)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $lampiranService->hapus($penugasan, $penugasan->lampiran()->findOrFail($lampiranId), $request->user());

            return response()->json(['status' => true, 'message' => 'Lampiran dihapus', 'data' => null]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Lampiran tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function daftarBuktiDukung(Request $request, string $id)
    {
        try {
            $penugasan = Penugasan::with('buktiDukung.file:id,original_name,extension,size')->findOrFail($id);
            $this->authorize('view', $penugasan);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses ke penugasan ini', 'data' => null], 403);
        }

        return response()->json([
            'status' => true,
            'message' => 'Daftar bukti dukung',
            'data' => $penugasan->buktiDukung->map(fn (PenugasanEviden $bukti): array => [
                'id' => $bukti->id,
                'jenis' => $bukti->jenis,
                'judul' => $bukti->labelTampil(),
                'url' => $bukti->isLink() ? $bukti->url : route('terminaldata.filesData.download', $bukti->td_file_id),
                'td_file_id' => $bukti->td_file_id,
                'extension' => $bukti->file?->extension,
                'size' => $bukti->file?->size,
                'is_internal' => $bukti->is_internal,
                'created_at' => $bukti->created_at,
            ])->values(),
        ]);
    }

    public function unggahBuktiDukung(UnggahBuktiDukungRequest $request, string $id, BuktiDukungService $buktiDukung)
    {
        try {
            $bukti = $buktiDukung->unggahBerkas(Penugasan::findOrFail($id), $request->file('file'), $request->user(), $request->boolean('is_internal'));

            return response()->json(['status' => true, 'message' => 'Bukti dukung berhasil diunggah', 'data' => $bukti->load('file:id,original_name,extension,size')], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function tambahLinkBuktiDukung(TambahLinkBuktiDukungRequest $request, string $id, BuktiDukungService $buktiDukung)
    {
        try {
            $bukti = $buktiDukung->tambahLink(Penugasan::findOrFail($id), $request->validated('url'), $request->validated('judul'), $request->user(), $request->boolean('is_internal'));

            return response()->json(['status' => true, 'message' => 'Link bukti dukung ditambahkan', 'data' => $bukti], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Penugasan tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }

    public function hapusBuktiDukung(Request $request, string $id, string $buktiId, BuktiDukungService $buktiDukung)
    {
        try {
            $penugasan = Penugasan::findOrFail($id);
            $bukti = $penugasan->buktiDukung()->findOrFail($buktiId);
            $buktiDukung->hapus($penugasan, $bukti, $request->user());

            return response()->json(['status' => true, 'message' => 'Bukti dukung dihapus', 'data' => null]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Bukti dukung tidak ditemukan', 'data' => null], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage() ?: 'Tidak memiliki izin untuk melakukan aksi ini', 'data' => null], 403);
        }
    }
}
