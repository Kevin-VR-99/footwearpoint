<?php

namespace App\Mail;

use App\Models\Usuario;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso al correo anterior de que se pidió cambiarlo. */
class AvisoCambioCorreoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Usuario $usuario,
        public string $correoNuevo,
        public bool $porAdministrador = false,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto($this->clave(), ['nuevo' => $this->correoNuevo]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aviso-cambio-correo',
            with: [
                'nombre' => $this->usuario->nombreVisible(),
                'cuerpo' => app(PlantillasCorreo::class)->cuerpo($this->clave(), ['nuevo' => $this->correoNuevo]),
            ],
        );
    }

    private function clave(): string
    {
        return $this->porAdministrador ? 'aviso_cambio_correo_admin' : 'aviso_cambio_correo';
    }
}
