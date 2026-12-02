<?php

namespace Modules\Comunitaria\Data;

/**
 * Reglas de pantalla del directorio, escritas una vez para `FichaPage` y `DirectorioPage`
 * (informe de calidad del 2026-12-02, hallazgo 6). El servicio no las repite: exige lo suyo.
 */
final class ReglasDirectorio
{
    /**
     * Nombre y correo: lo que comparten el contacto y la edición de un espacio o una entidad.
     *
     * @return array<string, string>
     */
    public static function comunes(string $prefijo): array
    {
        return [$prefijo.'nombre' => 'required|string|max:255', $prefijo.'email' => 'nullable|email'];
    }

    /**
     * @return array<string, string>
     */
    public static function contacto(string $prefijo): array
    {
        return self::comunes($prefijo);
    }

    /**
     * @return array<string, string>
     */
    public static function espacio(string $prefijo): array
    {
        return self::comunes($prefijo) + [$prefijo.'tipo_espacio' => 'required|string'];
    }

    /**
     * @return array<string, string>
     */
    public static function entidad(string $prefijo): array
    {
        return self::comunes($prefijo) + [$prefijo.'tipo_entidad' => 'required|string', $prefijo.'sector' => 'required|string'];
    }

    /**
     * @return array<string, string>
     */
    public static function atributos(string $prefijo, string $nombre = 'nombre'): array
    {
        return [
            $prefijo.'nombre' => $nombre,
            $prefijo.'tipo_espacio' => 'tipo de espacio',
            $prefijo.'tipo_entidad' => 'tipo de entidad',
            $prefijo.'sector' => 'sector',
        ];
    }
}
