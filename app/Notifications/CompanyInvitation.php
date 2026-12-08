<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompanyInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public string $token,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = Company::findOrFail($this->invitation->company_id);
        $inviter = $this->invitation->inviter?->name;

        return (new MailMessage)
            ->subject("Vabilo v podjetje {$company->name}")
            ->greeting('Pozdravljeni!')
            ->line($inviter
                ? "{$inviter} vas vabi, da se pridružite podjetju {$company->name} na platformi Moji termini."
                : "Vabljeni ste, da se pridružite podjetju {$company->name} na platformi Moji termini.")
            ->line("Vloga: {$this->invitation->role->name}")
            ->action('Oglejte si vabilo', route('invitations.show', $this->token))
            ->line('Vabilo velja do '.$this->invitation->expires_at->format('j. n. Y').'. Če vabila niste pričakovali, ga lahko prezrete.');
    }
}
