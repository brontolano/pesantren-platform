<?php

namespace App\Mail;

use App\Models\PlatformInstitutionLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PlatformInstitutionRejectionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PlatformInstitutionLead $lead,
        public readonly string $reason,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Pembaruan pengajuan '.$this->lead->organization.' di pesantren.online')
            ->text('emails.platform-institution-rejection');
    }
}
