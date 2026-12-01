<?php

namespace Modules\Comunitaria\Data;

use DomainException;
use Modules\Agenda\Enums\ModalidadEvento;

/**
 * Datos de agenda de una reunión o una sesión comunitaria: lo que vive en el evento (fecha,
 * horas, lugar, desplazamiento y convocados). Los desplazamientos y la ubicación son null cuando
 * no se indican: el servicio aplica entonces los valores por defecto (RN-07).
 */
final readonly class DatosEventoComunitario
{
    /**
     * @param string $tipoEvento Clave de `tipo_evento_agenda` de la categoría dinamizadora.
     * @param string $fecha Y-m-d.
     * @param string $horaInicio H:i.
     * @param string $horaFin H:i.
     * @param ModalidadEvento $modalidad
     * @param list<int> $profesionalIds Convocados (al menos uno, del centro).
     * @param string|null $titulo Título del evento; si falta, se compone con el vinculable o la actividad.
     * @param string|null $ubicacionExterna Dirección en la modalidad externa.
     * @param int|null $salaId Sala del centro en la modalidad «en el centro».
     * @param int|null $desplazamientoIda Minutos; null = por defecto.
     * @param int|null $desplazamientoVuelta Minutos; null = por defecto.
     */
    public function __construct(
        public string $tipoEvento,
        public string $fecha,
        public string $horaInicio,
        public string $horaFin,
        public ModalidadEvento $modalidad,
        public array $profesionalIds,
        public ?string $titulo = null,
        public ?string $ubicacionExterna = null,
        public ?int $salaId = null,
        public ?int $desplazamientoIda = null,
        public ?int $desplazamientoVuelta = null,
    ) {}

    /**
     * Construye los datos desde un array (formularios y tests).
     *
     * @param array<string, mixed> $datos
     *
     * @return self
     *
     * @throws DomainException Si falta un dato obligatorio o la modalidad no existe.
     */
    public static function desde(array $datos): self
    {
        foreach (['fecha', 'hora_inicio', 'hora_fin', 'modalidad'] as $campo) {
            if (blank($datos[$campo] ?? null)) {
                throw new DomainException("Falta el dato «{$campo}» de la reunión o sesión.");
            }
        }

        $modalidad = ModalidadEvento::tryFrom((string) $datos['modalidad'])
            ?? throw new DomainException('La modalidad no es válida.');

        return new self(
            tipoEvento: (string) ($datos['tipo_evento'] ?? ''),
            fecha: (string) $datos['fecha'],
            horaInicio: substr((string) $datos['hora_inicio'], 0, 5),
            horaFin: substr((string) $datos['hora_fin'], 0, 5),
            modalidad: $modalidad,
            profesionalIds: array_values(array_unique(array_map('intval', (array) ($datos['profesional_ids'] ?? [])))),
            titulo: filled($datos['titulo'] ?? null) ? (string) $datos['titulo'] : null,
            ubicacionExterna: filled($datos['ubicacion_externa'] ?? null) ? (string) $datos['ubicacion_externa'] : null,
            salaId: filled($datos['sala_id'] ?? null) ? (int) $datos['sala_id'] : null,
            desplazamientoIda: isset($datos['desplazamiento_ida_min']) && $datos['desplazamiento_ida_min'] !== '' ? (int) $datos['desplazamiento_ida_min'] : null,
            desplazamientoVuelta: isset($datos['desplazamiento_vuelta_min']) && $datos['desplazamiento_vuelta_min'] !== '' ? (int) $datos['desplazamiento_vuelta_min'] : null,
        );
    }
}
