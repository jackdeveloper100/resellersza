<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerifyEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $verification_url;

    public function __construct($verification_url)
    {
        $this->verification_url = $verification_url;
    }

    public function build()
    {
        return $this->subject('Verify Your Email')
                    ->view('emails.verify_email')
                    ->with([
                        'verification_url' => $this->verification_url,
                    ]);
    }
}
