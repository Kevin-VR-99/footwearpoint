<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

/**
 * Aviso por correo cuando FootwearPoint cobra la mensualidad del plan
 * o el pago inmediato de una línea extra.
 */
class PagoSuscripcionMail extends Mailable
{
    use Queueable, SerializesModels;

    public const MENSUALIDAD = 'mensualidad';

    public const LINEA_EXTRA = 'linea_extra';

    public function __construct(
        public string $nombreDistribuidora,
        public string $tipo,
        public string $monto,
        public string $folio,
        public ?string $pagadoHasta = null,
        public ?string $plan = null,
        public int $lineasExtra = 0,
        public ?string $nombreDestinatario = null,
        public bool $reactivada = false,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto($this->clave(), $this->variables()));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pago-suscripcion', with: [
            'cuerpo' => app(PlantillasCorreo::class)->cuerpo($this->clave(), $this->variables(), [
                'aviso_reactivada' => $this->reactivada ? new HtmlString('<p>Tu distribuidora quedó activa de nuevo. Ya puedes usar el panel.</p>') : '',
                'detalle_lineas_extra' => view('emails.bloques.detalle-lineas-extra', ['lineasExtra' => $this->lineasExtra]),
            ]),
        ]);
    }

    private function clave(): string
    {
        return $this->tipo === self::LINEA_EXTRA ? 'pago_linea_extra' : 'pago_mensualidad';
    }

    private function variables(): array
    {
        return [
            'distribuidora' => $this->nombreDistribuidora,
            'monto' => $this->monto,
            'folio' => $this->folio,
            'plan' => $this->plan ? "Plan: {$this->plan}." : '',
            'pagado_hasta' => $this->pagadoHasta ?: null,
            'lineas_extra' => (string) $this->lineasExtra,
        ];
    }
}
