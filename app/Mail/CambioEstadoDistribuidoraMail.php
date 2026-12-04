<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use App\Services\Distribuidora\NotificarCambioEstadoDistribuidoraAction as Notificar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * TG-196 (G5) — Aviso a la distribuidora de que cambió su estado: aprobada,
 * rechazada (con su motivo), suspendida o reactivada.
 *
 * Sale del remitente configurado (MAIL_FROM_ADDRESS / MAIL_FROM_NAME).
 */
class CambioEstadoDistribuidoraMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreDistribuidora,
        public string $evento,
        public ?string $nombreDestinatario = null,
        public ?string $motivo = null,
        /**
         * TG-220: en la aprobación, los planes con su precio
         * (nombre, precio_base_mensual, lineas_incluidas, precio_linea_extra, destacado).
         *
         * @var list<array{nombre: string, precio_base_mensual: float, lineas_incluidas: int, precio_linea_extra: float, destacado: bool}>
         */
        public array $planes = [],
    ) {
    }

    public function envelope(): Envelope
    {
        $clave = $this->clave();

        return new Envelope(
            subject: $clave
                ? app(PlantillasCorreo::class)->asunto($clave, $this->variables())
                : "Cambió el estado de «{$this->nombreDistribuidora}» en FootwearPoint",
        );
    }

    public function content(): Content
    {
        $clave = $this->clave();
        $entrar = fn (string $texto) => view('emails.bloques.enlace', ['url' => route('login'), 'texto' => $texto]);

        return new Content(
            view: 'emails.cambio-estado-distribuidora',
            with: [
                'nombreDestinatario' => $this->nombreDestinatario,
                'cuerpo' => $clave
                    ? app(PlantillasCorreo::class)->cuerpo($clave, $this->variables(), [
                        'tabla_planes' => view('emails.bloques.tabla-planes', ['planes' => $this->planes]),
                        'enlace_entrar' => $entrar($this->evento === Notificar::APROBADA
                            ? 'Entrar a FootwearPoint y pagar mi primer mes'
                            : 'Entrar a FootwearPoint'),
                    ])
                    : PlantillasCorreo::cuerpoCon('Cambió el estado de **{distribuidora}** en FootwearPoint.', $this->variables()),
            ],
        );
    }

    /** La plantilla de /admin/correos de este evento, o null si no hay (no debería pasar). */
    public function clave(): ?string
    {
        return match ($this->evento) {
            Notificar::APROBADA   => 'distribuidora_aprobada',
            Notificar::RECHAZADA  => 'distribuidora_rechazada',
            Notificar::SUSPENDIDA => 'distribuidora_suspendida',
            Notificar::REACTIVADA => 'distribuidora_reactivada',
            default               => null,
        };
    }

    private function variables(): array
    {
        return [
            'distribuidora' => $this->nombreDistribuidora,
            'motivo' => filled($this->motivo) ? $this->motivo : null,
        ];
    }
}
