<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso al cliente de un paso de su solicitud de cambio. */
class EstadoSolicitudCambioMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $nombre, public string $titulo, public string $mensaje)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto('estado_solicitud_cambio', $this->variables()));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.estado-solicitud-cambio', with: [
            'cuerpo' => app(PlantillasCorreo::class)->cuerpo('estado_solicitud_cambio', $this->variables()),
        ]);
    }

    private function variables(): array
    {
        return ['titulo' => $this->titulo, 'mensaje' => $this->mensaje];
    }
}
