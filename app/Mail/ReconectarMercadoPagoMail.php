<?php

namespace App\Mail;

use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Pide a la distribuidora volver a conectar su cuenta de Mercado Pago. */
class ReconectarMercadoPagoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $titulo, public string $mensaje)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto('reconectar_mercado_pago', $this->variables()));
    }

    public function content(): Content
    {
        return new Content(htmlString: app(PlantillasCorreo::class)->cuerpo('reconectar_mercado_pago', $this->variables())->toHtml());
    }

    private function variables(): array
    {
        return ['titulo' => $this->titulo, 'mensaje' => $this->mensaje];
    }
}
