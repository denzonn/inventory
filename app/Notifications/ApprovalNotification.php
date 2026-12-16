<?php

namespace App\Notifications;

use App\Models\Approval;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi approval (database + email).
 * event: requested = ke approver level yang sedang pending; approved / rejected = ke pengaju saat keputusan akhir.
 */
class ApprovalNotification extends Notification
{
    public function __construct(public Approval $approval, public string $event) {}

    public function via(object $notifiable): array
    {
        return setting('notify_approval_email') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $a = $this->approval->loadMissing(['approvable', 'requester', 'approver']);
        $number = $a->approvable->number;
        $short = $a->document_type->short();

        return match ($this->event) {
            'requested' => [
                'title' => "Permintaan Approval {$number}",
                'message' => ($a->requester?->name ?? 'Sistem')." mengajukan {$short} ".rupiah($a->amount)." · Level {$a->level}",
                'url' => route('approvals.index', ['approval' => $a->id]),
                'icon' => 'verified_user',
                'tone' => 'primary',
            ],
            'approved' => [
                'title' => "{$short} {$number} disetujui",
                'message' => 'Disetujui '.($a->approver?->name ?? 'otomatis').($a->notes ? ": \"{$a->notes}\"" : '.'),
                'url' => $a->approvable->url(),
                'icon' => 'check_circle',
                'tone' => 'approved',
            ],
            'rejected' => [
                'title' => "{$short} {$number} ditolak",
                'message' => ($a->approver?->name ?? '—').": \"{$a->notes}\"",
                'url' => $a->approvable->url(),
                'icon' => 'cancel',
                'tone' => 'rejected',
            ],
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)->subject($data['title'])->line($data['message'])->action('Buka Dokumen', $data['url']);
    }
}
