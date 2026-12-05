<?php

namespace App\Mail;

use App\Models\CambioContactoPendiente;
use App\Models\Usuario;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Enlace para confirmar un correo o teléfono nuevo (CambioContactoAction). */
class ConfirmarCambioContactoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Usuario $usuario,
        public CambioContactoPendiente $cambio,
        public string $url,
        public bool $porAdministrador = false,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto($this->clave(), $this->variables()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.confirmar-cambio-contacto',
            with: [
                'nombre' => $this->usuario->nombreVisible(),
                'url'    => $this->url,
                'cuerpo' => app(PlantillasCorreo::class)->cuerpo($this->clave(), $this->variables(), [
                    'boton' => view('emails.bloques.boton', ['url' => $this->url, 'texto' => 'Confirmar el cambio']),
                ]),
            ],
        );
    }

    private function clave(): string
    {
        return match (true) {
            $this->porAdministrador => 'confirmar_correo_admin',
            $this->cambio->tipo === 'email' => 'confirmar_correo_nuevo',
            default => 'confirmar_telefono_nuevo',
        };
    }

    private function variables(): array
    {
        return [
            'valor' => (string) $this->cambio->valor_nuevo,
            'minutos' => (string) \App\Services\Perfil\CambioContactoAction::MINUTOS,
        ];
    }
}
