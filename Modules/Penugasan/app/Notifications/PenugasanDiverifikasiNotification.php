<?php

namespace Modules\Penugasan\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Penugasan\Models\Penugasan;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Hasil verifikasi Diterima atau Tidak Diterima (PRD E4). Revisi memakai PenugasanRevisiNotification.
 * Pengganti PenugasanDinilaiNotification (alur nilai lama).
 */
class PenugasanDiverifikasiNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Penugasan $penugasan) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, self $notification): WebPushMessage
    {
        $diterima = $this->penugasan->status !== Penugasan::STATUS_TIDAK_DITERIMA;
        $kualitas = $this->penugasan->kualitas?->label();

        return (new WebPushMessage)
            ->title($diterima ? 'Tugas Diterima' : 'Tugas Tidak Diterima')
            ->icon('/assets/img/logo.webp')
            ->body($diterima
                ? "Tugas \"{$this->penugasan->nama_tugas}\" diterima".($kualitas ? " dengan kualitas {$kualitas}." : '.')
                : "Tugas \"{$this->penugasan->nama_tugas}\" tidak diterima. Lihat catatan atasan.")
            ->data(['url' => route('penugasan.show', $this->penugasan->id)]);
    }
}
