<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissionEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public array $approvalLinks = [];
    public ?string $leaveDeadline = null;
    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly string $document,
        public readonly string $reference,
        public readonly string $requester,
        public readonly string $status,
        public readonly int $level,
        public readonly string $url,
        public readonly bool $needsAction,
        public readonly bool $created,
    ) {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return filter_var($notifiable->email, FILTER_VALIDATE_EMAIL) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(($this->needsAction ? 'Action required' : ($this->created ? 'Request received' : 'Request update')).' — '.$this->document.' #'.$this->reference)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->needsAction ? 'A request requires your action at its current workflow stage.' : 'Here is the latest update on your request.')
            ->line('Request type: '.$this->document)
            ->line('Reference: #'.$this->reference)
            ->line('Requested by: '.$this->requester)
            ->line('Status: '.$this->status)
            ->line('Workflow stage: '.$this->level)
            ->action('View request in TailAdmin', $this->url)
            ->line('Sign in with your registered account to review the request and confirm your decision.')
            ->salutation('Internal System')
            ->withSymfonyMessage(function (\Symfony\Component\Mime\Email $message) {
                $logo = new \Symfony\Component\Mime\Part\DataPart(new \Symfony\Component\Mime\Part\File(public_path('Logo_InSys.png')), 'InSys.png', 'image/png');
                $message->addPart($logo->asInline()->setContentId('insys-logo@internal-system'));
            })
            ->markdown('emails.submission', ['approvalLinks' => $this->approvalLinks, 'leaveDeadline' => $this->leaveDeadline]);
    }
}
