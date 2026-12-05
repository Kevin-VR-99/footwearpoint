<?php

namespace App\Mail;

use App\Models\DistribuidoraStaff;
use App\Models\Usuario;
use App\Services\Correo\PlantillasCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * TG-189 (A11 / E1-03) — Correo para confirmar que la cuenta es suya.
 *
 * Mismo arreglo que el de restablecer contraseña (TG-188): Laravel trae el
 * suyo, pero en inglés y firmado "Laravel". Aquí se le cambia el contenido a
 * la notificación, no la notificación.
 *
 * Como lo pide la notificación y no un Mail::to(...), el destinatario se pone
 * aquí mismo, en el sobre.
 *
 * TG-220: el texto depende de quién lo recibe. Al administrador de una
 * distribuidora que acaba de pedir su alta (queda pendiente) se le habla de su
 * solicitud; a los demás (clientes de la app), de su cuenta para hacer pedidos.
 */
class VerificarCorreoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Usuario $usuario,
        public string $urlVerificacion,
    ) {
    }

    public function envelope(): Envelope
    {
        [$clave, $variables] = $this->plantilla();

        return new Envelope(
            to: [new Address($this->usuario->email, $this->usuario->nombreVisible())],
            subject: app(PlantillasCorreo::class)->asunto($clave, $variables),
        );
    }

    public function content(): Content
    {
        [$clave, $variables] = $this->plantilla();

        return new Content(
            view: 'emails.verificar-correo',
            with: [
                'nombre'  => $this->usuario->nombreVisible(),
                'url'     => $this->urlVerificacion,
                'cuerpo'  => app(PlantillasCorreo::class)->cuerpo($clave, $variables, [
                    'boton' => view('emails.bloques.boton', ['url' => $this->urlVerificacion, 'texto' => 'Confirmar mi correo']),
                ]),
            ],
        );
    }

    /** @return array{0: string, 1: array<string, string>} */
    private function plantilla(): array
    {
        $minutos = (string) (int) config('auth.verification.expire', 60);
        // null si no es administrador de una solicitud pendiente.
        $distribuidora = $this->distribuidoraEnSolicitud();

        return $distribuidora === null
            ? ['verificar_correo', ['minutos' => $minutos]]
            : ['verificar_correo_solicitud', ['minutos' => $minutos, 'distribuidora' => $distribuidora]];
    }

    /**
     * Nombre de la distribuidora pendiente que administra este usuario, o null.
     * Sin el filtro por distribuidora: el correo sale sin sesión ni tenant.
     */
    private function distribuidoraEnSolicitud(): ?string
    {
        $staff = DistribuidoraStaff::withoutGlobalScopes()
            ->where('usuario_id', $this->usuario->id)
            ->where('tipo', 'administrador')
            ->whereHas('distribuidora', fn ($q) => $q->withoutGlobalScopes()->where('estado', 'pendiente'))
            ->with(['distribuidora' => fn ($q) => $q->withoutGlobalScopes()])
            ->first();

        return $staff?->distribuidora?->nombre_comercial;
    }
}
