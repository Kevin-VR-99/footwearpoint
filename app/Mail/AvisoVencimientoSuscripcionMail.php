<?php

namespace App\Mail;

use App\Models\SuscripcionAviso;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso de que la mensualidad está por vencer, en gracia o suspendida. */
class AvisoVencimientoSuscripcionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, ?string>  $variables  Datos de la plantilla (distribuidora, fecha_vencimiento, dias_gracia...)
     */
    public function __construct(
        public string $nombreDistribuidora,
        public string $tipo,
        public array $variables,
        public ?string $nombreDestinatario = null,
    ) {
    }

    /** Plantilla de /admin/correos para cada tipo de aviso. */
    public static function clave(string $tipo): string
    {
        return match ($tipo) {
            SuscripcionAviso::POR_VENCER_3 => 'suscripcion_primer_aviso',
            SuscripcionAviso::POR_VENCER_1 => 'suscripcion_segundo_aviso',
            SuscripcionAviso::VENCE_HOY => 'suscripcion_vence_hoy',
            SuscripcionAviso::GRACIA => 'suscripcion_gracia',
            SuscripcionAviso::SUSPENDIDA => 'suscripcion_suspendida',
            default => 'suscripcion_sigue_vencida',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto(self::clave($this->tipo), $this->datos()));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso-vencimiento-suscripcion', with: [
            'cuerpo' => app(PlantillasCorreo::class)->cuerpo(self::clave($this->tipo), $this->datos()),
        ]);
    }

    private function datos(): array
    {
        return ['distribuidora' => $this->nombreDistribuidora] + $this->variables;
    }
}
