<?php

namespace App\Mail;

use App\Services\Auth\LimiteIntentosLogin;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * TG-274 — Avisa a la cuenta que alguien agoto los intentos de su contraseña
 * y que el acceso desde ese equipo quedo bloqueado. Lo manda
 * LimiteIntentosLogin al empezar cada bloqueo.
 */
class IntentosDeAccesoMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string $espera cuanto dura el bloqueo, ya en palabras («5 minutos») */
    public function __construct(public string $espera)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto('intentos_de_acceso', $this->variables()));
    }

    public function content(): Content
    {
        return new Content(htmlString: app(PlantillasCorreo::class)->cuerpo('intentos_de_acceso', $this->variables())->toHtml());
    }

    /** @return array<string, string> */
    private function variables(): array
    {
        return [
            'intentos' => (string) LimiteIntentosLogin::INTENTOS_MAXIMOS,
            'espera' => $this->espera,
            'correo_contacto' => (string) config('legal.correo_contacto'),
        ];
    }
}
