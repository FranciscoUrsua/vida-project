<?php

namespace Modules\Intervencion\Support\Ui;

use App\Support\Ui\Tono;

/**
 * Tono de color de los valores de Intervención que no tienen enum propio
 * (estado de la historia, nivel de acceso en la búsqueda, seguimiento,
 * actuaciones y tipos de cita). Las clases salen de {@see Tono}.
 */
final class Tonos
{
    /**
     * Badge de estado de la historia social.
     *
     * @param string $estado Valor de `historias_sociales.estado`.
     */
    public static function estadoHistoria(string $estado): Tono
    {
        return match ($estado) {
            'en_seguimiento' => Tono::Exito,
            'cerrada' => Tono::Neutro,
            default => Tono::Primario,
        };
    }

    /**
     * Punto de nivel de un resultado de la búsqueda de ciudadanos.
     *
     * El nivel 3 (colectivo especialmente protegido) usa el color `protected`:
     * avisa de que el acceso requiere solicitud a la UO responsable.
     *
     * @param int $nivel 1 = HS en tu UO, 2 = HS en otra UO, 3 = colectivo protegido.
     */
    public static function nivelBusqueda(int $nivel): Tono
    {
        return match ($nivel) {
            3 => Tono::Protegido,
            2 => Tono::Aviso,
            default => Tono::Exito,
        };
    }

    /**
     * Badge del próximo seguimiento de un caso; `null` si no hay ninguno.
     *
     * @param string $estado vencido|proximo|programado|sin
     */
    public static function estadoSeguimiento(string $estado): ?Tono
    {
        return match ($estado) {
            'vencido' => Tono::Peligro,
            'proximo' => Tono::Aviso,
            'programado' => Tono::Exito,
            default => null,
        };
    }

    /**
     * Badge de estado de una actuación del plan.
     *
     * @param string $estado Estado de la actuación.
     */
    public static function estadoActuacion(string $estado): Tono
    {
        return match ($estado) {
            'pendiente' => Tono::Aviso,
            'en_proceso', 'en_curso' => Tono::Primario,
            'conseguido', 'completada' => Tono::Exito,
            default => Tono::Neutro,
        };
    }

    /**
     * Color de una cita de la agenda según su tipo.
     *
     * @param string $tipo entrevista|seguimiento|urgencia|evento
     */
    public static function tipoCita(string $tipo): Tono
    {
        return match ($tipo) {
            'entrevista' => Tono::Primario,
            'seguimiento' => Tono::Exito,
            'urgencia' => Tono::Peligro,
            // Agenda dinamizadora (intervención comunitaria, paso 1.3); el desplazamiento, neutro
            'dinamizadora' => Tono::Info,
            default => Tono::Neutro,
        };
    }

    /** Badge «Otra UO» de «Últimos accesos»: una modificación desde otra UO pesa más que una lectura. */
    public static function accesoOtraUo(bool $anomalo): Tono
    {
        return $anomalo ? Tono::Peligro : Tono::Aviso;
    }

    /**
     * Badge de estado de una prescripción con plaza.
     *
     * @param string $estado asignada|activa…
     */
    public static function estadoPrescripcion(string $estado): Tono
    {
        return $estado === 'activa' ? Tono::Exito : Tono::Aviso;
    }

    /**
     * Badge de estado de una plaza al asignarla.
     *
     * @param string $estado libre|mantenimiento|ocupada…
     */
    public static function estadoPlaza(string $estado): Tono
    {
        return match ($estado) {
            'libre' => Tono::Exito,
            'mantenimiento' => Tono::Peligro,
            default => Tono::Aviso,
        };
    }
}
