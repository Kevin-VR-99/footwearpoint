<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * TG-220 (E2-08) — Aviso de que llegó una solicitud de alta desde el
 * formulario público. Va al buzón de FootwearPoint.
 *
 * Sale del remitente configurado (MAIL_FROM_ADDRESS / MAIL_FROM_NAME).
 */
class SolicitudAltaDistribuidoraMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreDistribuidora,
        public string $nombreAdministrador,
        public string $emailAdministrador,
        public ?string $planSolicitado = null,
        public ?string $nombreDestinatario = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: app(PlantillasCorreo::class)->asunto('alta_nueva', ['distribuidora' => $this->nombreDistribuidora]),
        );
    }

    public function content(): Content
    {
        $datos = [
            'nombreDistribuidora' => $this->nombreDistribuidora,
            'nombreAdministrador' => $this->nombreAdministrador,
            'emailAdministrador' => $this->emailAdministrador,
            'planSolicitado' => $this->planSolicitado,
        ];

        return new Content(
            view: 'emails.solicitud-alta-distribuidora',
            with: [
                'nombreDestinatario' => $this->nombreDestinatario,
                'cuerpo' => app(PlantillasCorreo::class)->cuerpo('alta_nueva', ['distribuidora' => $this->nombreDistribuidora], [
                    'datos_solicitud' => view('emails.bloques.datos-solicitud', $datos),
                    // TG-220: cae directo en el filtro de pendientes.
                    'enlace_panel' => view('emails.bloques.enlace', [
                        'url' => route('admin.dashboard', ['estado' => 'pendiente']),
                        'texto' => 'Revisarla en el panel',
                    ]),
                ]),
            ],
        );
    }
}
