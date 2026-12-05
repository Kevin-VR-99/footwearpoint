<?php

namespace App\Mail;

use App\Http\Controllers\ComprobanteVentaController;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Comprobante de venta directa por correo, con el PDF adjunto (E7-02 / TG-115).
 *
 * Recibe los datos ya armados por DatosComprobanteVentaAction, así que el PDF
 * adjunto es idéntico al que se descarga desde la página.
 */
class ComprobanteVentaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $comprobante)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(PlantillasCorreo::class)->asunto('comprobante_venta', $this->variables()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.comprobante-venta',
            with: [
                'c' => $this->comprobante,
                'cuerpo' => app(PlantillasCorreo::class)->cuerpo('comprobante_venta', $this->variables(), [
                    'datos_venta' => view('emails.bloques.datos-venta', ['c' => $this->comprobante]),
                ]),
            ],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => ComprobanteVentaController::generarPdf($this->comprobante)->output(),
                ComprobanteVentaController::nombreArchivo($this->comprobante),
            )->withMime('application/pdf'),
        ];
    }

    private function variables(): array
    {
        return [
            'folio' => (string) $this->comprobante['folio'],
            'distribuidora' => (string) $this->comprobante['distribuidora']['nombre_comercial'],
        ];
    }
}
