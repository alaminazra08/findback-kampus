<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class MatchConfirmedNotification extends Notification
{
    public function __construct(
        private int $foundItemId,
        private string $reportTitle,
        private bool $canClaim,
        private int $matchId,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->canClaim
                ? 'Pasangan barang dikonfirmasi Admin'
                : 'Barang temuanmu memiliki pasangan yang cocok',
            'message' => $this->canClaim
                ? "Admin telah mengonfirmasi kecocokan antara laporan kehilangan \"{$this->reportTitle}\" dan barang temuan. Buka detail barang temuan untuk memeriksa informasi dan mengajukan klaim jika benar milikmu."
                : "Admin telah mengonfirmasi bahwa barang temuan \"{$this->reportTitle}\" memiliki pasangan dengan laporan kehilangan. Buka laporanmu untuk melihat informasi selanjutnya.",
            'category' => 'matching',
            'status' => 'confirmed',
            'status_key' => 'confirmed',
            'status_label' => 'Dikonfirmasi Admin',
            'match_id' => $this->matchId,
            'item_id' => $this->foundItemId,
            'match_action' => $this->canClaim ? 'claim' : 'view-report',
        ];
    }
}
