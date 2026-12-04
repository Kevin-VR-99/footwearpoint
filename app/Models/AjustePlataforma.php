<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un ajuste de toda la plataforma (no de una distribuidora). Sin fila, vale el original. */
class AjustePlataforma extends Model
{
    protected $table = 'ajustes_plataforma';

    protected $fillable = ['clave', 'valor'];

    public static function valor(string $clave, ?string $original = null): ?string
    {
        return static::query()->where('clave', $clave)->value('valor') ?? $original;
    }

    public static function guardar(string $clave, string $valor): void
    {
        static::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }

    public static function olvidar(string ...$claves): void
    {
        static::query()->whereIn('clave', $claves)->delete();
    }
}
