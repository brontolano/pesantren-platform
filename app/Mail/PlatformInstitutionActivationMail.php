<?php

namespace App\Mail;

use App\Models\PlatformInstitutionLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PlatformInstitutionActivationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PlatformInstitutionLead $lead,
        public readonly string $activationUrl,
        public readonly string $expiresLabel,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Aktifkan ruang kerja '.$this->lead->organization.' di pesantren.online')
            ->text('emails.platform-institution-activation');
    }
}
