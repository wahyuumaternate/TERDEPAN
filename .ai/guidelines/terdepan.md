# TERDEPAN Project Conventions

These project rules take precedence over the generic package guidelines where they conflict.

## Structure
- Features live in nwidart modules under `Modules/` (`Penugasan`, `TerminalData`; `PerjanjianKinerja` is disabled in `modules_statuses.json`). Generate files with `php artisan module:make-* <Name> <Module>`.
- Performance-management (kinerja) tables live in the `Penugasan` module with the `knj_` prefix, UUID primary keys, and `foreignId` to `users`.
- Values shared across tables are PHP enums in `Modules/Penugasan/app/Enums` (`RatingEkspektasi`, `AspekBerakhlak`, `Predikat`, `KetepatanWaktu`, `HasilVerifikasi`). Existing status constants on `Penugasan` stay as constants.
- Business rule thresholds belong in `config('penugasan.kinerja.*')` (`Modules/Penugasan/config/config.php`), never hard-coded.

## Product Documents
- Requirements: `docs/05-prd_pengembangan_kinerja.md`. Implementation plan: `docs/plan/prd-kinerja/` (one file per epic, `00-ringkasan-dan-fondasi.md` first).
- The `docs/` folder is gitignored; changes there are not versioned.

## Frontend
- Module pages use **Bootstrap 5.3 + Bootstrap Icons** (vendored in `public/assets/vendor/bootstrap`), not Tailwind. Follow the Bootstrap markup of sibling views; use `*-subtle` / `*-emphasis` classes so dark mode keeps working.
- Pages extend `layouts.main`, which does **not** load Vite or Alpine.js. Interactivity uses plain JavaScript / jQuery pushed via `@push('scripts')`; SweetAlert2 is available, and `session('success')` / `session('error')` flash messages are shown automatically.

## Database & Time
- The database is PostgreSQL, including in tests. Model enums as check constraints via `DB::statement` (see existing `knj_penugasan` migrations); change column types with `ALTER COLUMN ... TYPE ... USING`.
- Application timezone is `Asia/Jayapura` (WIT). Models with dates use `App\Models\Concerns\SerializesDatesWithOffset`, which stores dates in WIT and serializes them as ISO 8601 with offset.
- Deadlines are date + time; a date without time means 23:59:59 WIT. Normalize input with `NormalisasiDeadline` (Form Requests use the `NormalisasiInputDeadline` concern) and display with `Penugasan::deadlineLabel()` / `Penugasan::formatDeadline()`.
- Bukti dukung (berkas or link) goes through `BuktiDukungService` and is read via `Penugasan::buktiDukung()`; `eviden()` only returns berkas. Kolektif groups share one `TdFile` across members.
- Penugasan no longer has prioritas, bobot, or the nilai flow. Completed tasks are verified via `PenugasanActionService::verifikasi()` (Diterima/Revisi/Ditolak, history in `knj_verifikasi`). `diterima_at` is when the employee accepted the task; `verifikasi_diterima_at` is when the work was accepted. Use `Penugasan::terkunci()` before allowing changes, and the `antreVerifikasi()` / `diterimaVerifikasi()` scopes for queries.
- Behaviour feedback (E5) is stored per employee per month in `knj_umpan_balik_perilaku` (+ `_aspek`) via `UmpanBalikPerilakuService`; only the direct supervisor (`bawahanAsnLangsung()`) may edit. The system never recommends a behaviour rating; the rating may be empty while drafting.
- Periodic assessment (E6) lives in `knj_penilaian_periodik` via `PenilaianPeriodikService` (rekap from `RekapKinerjaBulanan`, BR-5 from `RekomendasiRatingHasilKerja`, thresholds in config). Locked periods (`PeriodeKinerja::terkunciUntuk()`) block task changes through `Penugasan::terkunci()`/`periodeTerkunci()`, verification, behaviour feedback, and penetapan. Periods before `penugasan.kinerja.berlaku_mulai` are not recapped.
- Monthly reports (E7) are built by `LaporanBulananService::susun()` into the `Modules\Penugasan\Data\LaporanBulanan` DTO; web, PDF, CSV, and API all use its `teksSalin()`. Realisasi sentence templates live in `Modules/Penugasan/lang/id/kinerja.php`. Public bukti pages (`/bukti/{token}`) are unauthenticated; serve files only through signed routes, never storage URLs. Use `<x-penugasan::tombol-salin>` for copy buttons. In `@json(...)` avoid arrays with commas (Blade splits arguments); build the array in `@php` first.

## Testing
- Tests run against the dedicated `terdepan_test` database set in `phpunit.xml`. Never point tests at `terdepan_db`: `RefreshDatabase` wipes it. `tests/Feature/TestDatabaseSafetyTest.php` guards this.
- Use `Carbon::setTestNow()` for every time-dependent rule.
- `assertSessionHasNoErrors()` also passes on a 500 response; in web tests chain it after `assertRedirect()`.
- `Relation::enforceMorphMap()` is on (`AppServiceProvider`): any model used in a polymorphic relation (e.g. `JejakAudit`) must be added to the map.
- Kinerja API routes (`api/v1/kinerja/*`) return the envelope for 422/403/404 via handlers in `bootstrap/app.php`; their controllers extend `Api\Kinerja\ApiKinerjaController` and need no try/catch.
- The suite has known pre-existing failures (Auth/Registration, Profile, ExampleTest, Terminal Data permissions). Before finishing, run the full suite and confirm no failures were added compared with that baseline.

## API
- REST API under `/api/v1` with Sanctum; responses use the `{status, message, data}` envelope of `Api\PenugasanController`. Document endpoints with `@OA` annotations and run `php artisan l5-swagger:generate`.
- Web and API share the same Form Requests and services.

## Definition of Done
Every functional requirement is done only when all of these hold:
1. Behaviour matches the FR and its acceptance criteria in the PRD.
2. Available on web and API (unless the FR is web-only), sharing Form Requests and services.
3. Feature tests cover the success path, 403, 422, and edge cases (time boundaries with `Carbon::setTestNow()`); affected test files pass.
4. Full suite run on `terdepan_test`: no new failures versus the known baseline.
5. Existing tests affected by the change are updated, not deleted (deleting a test needs the user's approval).
6. New migrations only (never edit old ones), each with a working `down()`; new models have factories.
7. Dates follow the WIT rules above; UI follows Bootstrap 5.3 with dark-mode-safe classes.
8. Swagger annotations updated and regenerated.
9. `vendor/bin/pint --dirty` is clean.
10. No new Composer/NPM dependency without the user's approval.
11. The epic's plan file in `docs/plan/prd-kinerja/` is updated: checklist ticked and an "implementation notes" entry for any deviation; `docs/analysis/aturan-penugasan-&-penilaian.md` updated when a business rule changes.

## Local Demo Data
- `php artisan db:seed --class="Modules\Penugasan\Database\Seeders\KinerjaDemoSeeder"` seeds sample SKP scenarios for the synthetic accounts `*.seed.penugasan@test.local` (password `password`). It is idempotent and never runs in production; it does not touch real employee data.
- `php artisan db:seed --class="Modules\Penugasan\Database\Seeders\PenugasanKinerjaDemoSeeder"` adds E2 penugasan scenarios (tasks prefixed `[Contoh E2]`: deadline with time, rencana aksi links, on-time/late, group, mandiri, extension request, attachments, bukti dukung links and capaian, one Diterima task and one waiting for verification, E5 behaviour feedback for last month plus a draft for this month). It runs `KinerjaDemoSeeder` first when needed and is skipped once `[Contoh E2]` tasks exist (re-running only fills in missing E3–E5 data).
