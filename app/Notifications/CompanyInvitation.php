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
            ->subject(__('Vabilo v podjetje :company', ['company' => $company->name]))
            ->greeting(__('Pozdravljeni!'))
            ->line($inviter
                ? __(':inviter vas vabi, da se pridružite podjetju :company na platformi Moji termini.', ['inviter' => $inviter, 'company' => $company->name])
                : __('Vabljeni ste, da se pridružite podjetju :company na platformi Moji termini.', ['company' => $company->name]))
            ->line(__('Vloga: :role', ['role' => $this->invitation->role->name]))
            ->action(__('Oglejte si vabilo'), route('invitations.show', $this->token))
            ->line(__('Vabilo velja do :date. Če vabila niste pričakovali, ga lahko prezrete.', ['date' => $this->invitation->expires_at->format('j. n. Y')]));
    }
}
