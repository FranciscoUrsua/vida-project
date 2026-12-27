<?php

namespace Modules\Organizacion\Models;

use App\Services\Auth\PoliticaContrasenas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * Modelo de configuración general de la organización.
 *
 * Almacena pares clave-valor configurables desde el backoffice.
 * El tipo de dato del valor determina cómo se castea al leerlo. Guardar o borrar una
 * clave invalida la caché de `ConfiguracionService`.
 *
 * @property int $id
 * @property string $clave
 * @property string $valor
 * @property string|null $descripcion
 * @property string $tipo texto|numero|booleano|json
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @see ConfiguracionService
 */
class Configuracion extends Model
{
    /** @var string */
    protected $table = 'organizacion_configuracion';

    /** @var list<string> */
    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
        'tipo',
    ];

    /**
     * Invalida la caché de `ConfiguracionService` al guardar o borrar una clave, también
     * desde el CRUD del backoffice, que no pasa por el servicio. La política de contraseñas no se
     * guarda si no es válida, la escriba quien la escriba (DS-2026-12-27-05).
     */
    protected static function booted(): void
    {
        static::saving(function (Configuracion $configuracion): void {
            if ($configuracion->clave === PoliticaContrasenas::CLAVE) {
                $configuracion->tipo = 'json';
                $configuracion->valor = (string) json_encode(PoliticaContrasenas::normalizar(json_decode((string) $configuracion->valor, true)));
            }
        });
        static::saved(fn () => app(ConfiguracionService::class)->limpiarCache());
        static::deleted(fn () => app(ConfiguracionService::class)->limpiarCache());
    }

    /**
     * Devuelve el valor casteado según el tipo declarado.
     */
    public function valorCasteado(): mixed
    {
        return match ($this->tipo) {
            'numero' => is_int($this->valor + 0) ? (int) $this->valor : (float) $this->valor,
            'booleano' => in_array(strtolower($this->valor), ['true', '1', 'yes', 'si'], true),
            'json' => json_decode($this->valor, true),
            default => $this->valor,
        };
    }

    /**
     * @param Builder<Configuracion> $consulta
     *
     * @return Builder<Configuracion>
     */
    public function scopeTipo(Builder $consulta, string $tipo): Builder
    {
        return $consulta->where('tipo', $tipo);
    }

    // -------------------------------------------------------------------------
    // Helpers de branding (Cambio 1 — logotipo configurable)
    // -------------------------------------------------------------------------

    /**
     * URL pública del logotipo de la aplicación.
     * Lee la clave «logo_path» del almacén de configuración.
     *
     * @return string|null URL completa o null si no hay logotipo configurado.
     */
    public static function logoUrl(): ?string
    {
        $path = app(ConfiguracionService::class)->get('logo_path');

        return $path ? Storage::url((string) $path) : null;
    }

    /**
     * Ruta absoluta en el sistema de ficheros del logotipo de la organización.
     *
     * A diferencia de logoUrl() (URL para `<img>` en el navegador), esta ruta
     * la usa ServicioGeneracionPDF (módulo Documentos): dompdf necesita una
     * ruta de fichero real para incrustar la imagen en el PDF, no una URL.
     * Ver docs/decisiones-tecnicas.md Sección 12.
     *
     * @return string|null Ruta absoluta si el fichero existe, null si no hay logo configurado.
     */
    public static function logoPathAbsoluto(): ?string
    {
        $path = app(ConfiguracionService::class)->get('logo_path');

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->path($path);
    }

    /**
     * Nombre personalizado de la aplicación.
     * Lee la clave «nombre_aplicacion» del almacén de configuración.
     *
     * @return string|null Nombre configurado o null si no se ha establecido.
     */
    public static function nombreAplicacion(): ?string
    {
        $nombre = app(ConfiguracionService::class)->get('nombre_aplicacion');

        return $nombre ? (string) $nombre : null;
    }
}
