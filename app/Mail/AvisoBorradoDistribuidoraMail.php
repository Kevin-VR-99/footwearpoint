<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Baja registrada, aviso antes de borrar e información borrada (plantillas de /admin/correos). */
class AvisoBorradoDistribuidoraMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  array<string, ?string>  $variables */
    public function __construct(
        public string $clave,
        public array $variables,
        public ?string $nombreDestinatario = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto($this->clave, $this->variables));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso-vencimiento-suscripcion', with: [
            'cuerpo' => app(PlantillasCorreo::class)->cuerpo($this->clave, $this->variables),
        ]);
    }
}
