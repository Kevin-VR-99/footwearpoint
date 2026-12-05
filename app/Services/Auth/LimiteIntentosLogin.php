<?php

namespace App\Services\Auth;

use App\Mail\IntentosDeAccesoMail;
use App\Models\Usuario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * TG-185 (A2) — Limite de intentos de inicio de sesion.
 *
 * En el recorrido del equipo (29-sep) se escribio diez veces la contrasena
 * equivocada y el sistema nunca bloqueo; al final, con la buena, entro igual.
 * Asi, cualquiera puede probar contrasenas sin limite.
 *
 * La cuenta se lleva por CORREO + IP, no solo por IP: asi, varias personas
 * que comparten la red de la distribuidora no se bloquean entre ellas, y
 * quien ataca una cuenta desde una maquina si se bloquea.
 *
 * TG-274 (evaluacion Sprint 5): la espera ya no es siempre de un minuto. Cada
 * bloqueo seguido de la misma cuenta y origen dura mas que el anterior, y al
 * empezar cada bloqueo se avisa por correo a la cuenta que estan probando.
 *
 * Esta clase vive en Services porque la usan las DOS puertas: el login del
 * panel web y el de la app (AuthController), que deben comportarse igual.
 * Tambien la usa ConfirmarPasswordAdminAction, que pasa una llave propia en
 * lugar de un correo; por eso el aviso sale solo cuando la llave es el correo
 * de una cuenta que existe.
 */
class LimiteIntentosLogin
{
    /** Intentos fallidos permitidos antes de bloquear. */
    public const INTENTOS_MAXIMOS = 5;

    /**
     * Cuanto dura cada bloqueo seguido de la misma cuenta y origen.
     *
     * El ultimo valor se repite y la espera no sigue creciendo: un castigo sin
     * tope dejaria la cuenta inaccesible desde su propia red para siempre, y
     * bastaria con fallar a proposito para conseguirlo.
     *
     * @var list<int> segundos
     */
    public const ESCALADA = [
        5 * 60,
        30 * 60,
        12 * 3600,
        24 * 3600,
        7 * 24 * 3600,
        30 * 24 * 3600,
    ];

    /**
     * Cuanto se recuerda la racha de bloqueos para seguir subiendo la espera.
     *
     * Tiene que durar MAS que el bloqueo mas largo: si durara lo mismo, al
     * cumplir ese bloqueo la racha ya habria caducado y el siguiente intento
     * volveria a castigarse con los 5 minutos del principio.
     */
    public const SEGUNDOS_DE_MEMORIA = 90 * 24 * 3600;

    /** True si esa combinacion ya agoto sus intentos y debe esperar. */
    public function bloqueado(?string $email, ?string $ip): bool
    {
        return $this->finDelBloqueo($email, $ip) > now()->getTimestamp();
    }

    /** Segundos que faltan para poder intentar de nuevo (al menos 1). */
    public function segundosRestantes(?string $email, ?string $ip): int
    {
        return max(1, $this->finDelBloqueo($email, $ip) - now()->getTimestamp());
    }

    /** Se llama cuando la contrasena no era la correcta. */
    public function registrarFallo(?string $email, ?string $ip): void
    {
        $llave = $this->llave($email, $ip);
        $fallos = (int) Cache::get($llave.'|fallos', 0) + 1;

        if ($fallos < self::INTENTOS_MAXIMOS) {
            // El contador caduca con la espera mas corta: fallos sueltos y
            // separados en el tiempo no se acumulan hasta el bloqueo.
            Cache::put($llave.'|fallos', $fallos, self::ESCALADA[0]);

            return;
        }

        $nivel = (int) Cache::get($llave.'|nivel', 0);
        $espera = self::ESCALADA[min($nivel, count(self::ESCALADA) - 1)];

        Cache::forget($llave.'|fallos');
        Cache::put($llave.'|hasta', now()->getTimestamp() + $espera, $espera);
        Cache::put($llave.'|nivel', $nivel + 1, self::SEGUNDOS_DE_MEMORIA);

        $this->avisar($email, $espera);
    }

    /** Al entrar bien se borra todo: ni los fallos ni la racha siguen contando. */
    public function limpiar(?string $email, ?string $ip): void
    {
        $llave = $this->llave($email, $ip);

        foreach (['fallos', 'hasta', 'nivel'] as $parte) {
            Cache::forget($llave.'|'.$parte);
        }
    }

    /** El aviso que ve la persona, en espanol y sin tecnicismos. */
    public function mensaje(int $segundos): string
    {
        return 'Demasiados intentos fallidos. Espera '.self::duracion($segundos).' e intenta de nuevo. '
            .'Si no recuerdas tu contraseña, usa «¿Olvidaste tu contraseña?»: el bloqueo no impide restablecerla.';
    }

    /** «45 segundos», «5 minutos», «12 horas», «1 día»: se lee sin calcular. */
    public static function duracion(int $segundos): string
    {
        $unidades = [[86400, 'día', 'días'], [3600, 'hora', 'horas'], [60, 'minuto', 'minutos']];

        foreach ($unidades as [$unidad, $uno, $varios]) {
            if ($segundos >= $unidad) {
                $cuantos = (int) ceil($segundos / $unidad);

                return $cuantos === 1 ? '1 '.$uno : $cuantos.' '.$varios;
            }
        }

        return $segundos === 1 ? '1 segundo' : $segundos.' segundos';
    }

    /** Momento en que termina el bloqueo vigente, o 0 si no hay ninguno. */
    private function finDelBloqueo(?string $email, ?string $ip): int
    {
        return (int) Cache::get($this->llave($email, $ip).'|hasta', 0);
    }

    /**
     * Avisa a la cuenta que alguien esta probando contrasenas suyas.
     *
     * Solo si la llave es el correo de una cuenta que existe: asi no se manda
     * correo a una direccion cualquiera que alguien escribio en el login (ni
     * se confirma a quien prueba correos que ese ya esta registrado), ni a la
     * llave interna de ConfirmarPasswordAdminAction.
     */
    private function avisar(?string $email, int $espera): void
    {
        $correo = Str::lower(trim((string) $email));

        if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        if (! Usuario::where('email', $correo)->exists()) {
            return;
        }

        try {
            // En cola: el aviso no debe retrasar la respuesta del login ni
            // delatar por el tiempo de respuesta que la cuenta existe.
            Mail::to($correo)->queue(new IntentosDeAccesoMail(self::duracion($espera)));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * El correo se normaliza (minusculas y sin espacios) para que "A@b.test"
     * y "a@b.test " cuenten como la misma cuenta.
     */
    private function llave(?string $email, ?string $ip): string
    {
        return 'login|'.Str::lower(trim((string) $email)).'|'.(string) $ip;
    }
}
