<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StakeholderApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $state,
        public readonly string $actorName,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isApproved = $this->state === 'approved';
        $subject = $isApproved ? 'Your stakeholder account was approved' : 'Your stakeholder approval was revoked';
        $message = $isApproved
            ? 'Your stakeholder account is now active. You can sign in and start using the platform.'
            : 'Your stakeholder account approval has been revoked. Please contact the admin team for details.';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.$notifiable->name)
            ->line($message)
            ->line('Updated by: '.$this->actorName)
            ->action('Open Nasara', url('/notifications'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->state === 'approved'
                ? 'Stakeholder approved'
                : 'Stakeholder approval revoked',
            'message' => $this->state === 'approved'
                ? 'Your stakeholder account is approved and ready to use.'
                : 'Your stakeholder account approval has been revoked.',
            'state' => $this->state,
            'actor_name' => $this->actorName,
        ];
    }
}
