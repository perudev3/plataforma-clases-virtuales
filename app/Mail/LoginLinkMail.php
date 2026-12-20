<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LoginLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public $loginUrl;

    public function __construct($loginUrl)
    {
        $this->loginUrl = $loginUrl;
    }

    public function build()
    {
        return $this->subject('Tu enlace seguro de acceso a ESIPEC')
            ->view('emails.login-link')
            ->with(['loginUrl' => $this->loginUrl]);
    }
}