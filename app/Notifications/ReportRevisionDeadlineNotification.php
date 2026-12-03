<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportRevisionDeadlineNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $itemId,
        public string $itemTitle,
        public string $deadline,
        public bool $finalWarning = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->finalWarning
                ? 'Peringatan terakhir: tenggat perbaikan tinggal 3 jam'
                : 'Pengingat: tenggat perbaikan tinggal 24 jam',
            'message' => $this->finalWarning
                ? 'Segera perbaiki laporan "'.$this->itemTitle.'". Waktu perbaikan tersisa sekitar 3 jam, sampai '.$this->deadline.'. Setelah tenggat berakhir, laporan akan dihapus permanen sesuai ketentuan.'
                : 'Laporan "'.$this->itemTitle.'" belum diperbaiki. Waktu perbaikan tersisa sekitar 24 jam. Silakan kirim perbaikan sebelum '.$this->deadline.'.',
            'item_id' => $this->itemId,
            'status' => $this->finalWarning ? 'revision_deadline_final' : 'revision_deadline_reminder',
            'deadline' => $this->deadline,
            'url' => route('user.reports.show', $this->itemId, false),
        ];
    }
}
