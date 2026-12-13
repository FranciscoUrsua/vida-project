<?php

namespace Database\Seeders\Ciam;

use Illuminate\Support\Str;

/**
 * Construye el schema de una ficha con las reglas del paso 3.1: «Sí. Especificar / No» es un
 * booleano seguido de un texto «Especifique»; las intensidades de 0 a 3, un select de cuatro
 * opciones; nada es obligatorio salvo que se pida.
 */
class CamposFicha
{
    public const INTENSIDAD = ['0 · Ausente', '1 · Leve', '2 · Moderada', '3 · Alta'];

    public const FRECUENCIA = ['0 · Nada', '1 · Poco', '2 · Bastante', '3 · Mucho'];

    /** @var list<array<string, mixed>> */
    private array $campos = [];

    public static function nueva(): self
    {
        return new self;
    }

    public function texto(string $id, string $etiqueta, ?string $descripcion = null, bool $obligatorio = false): self
    {
        return $this->campo($id, 'texto', $etiqueta, $descripcion, $obligatorio);
    }

    public function booleano(string $id, string $etiqueta, ?string $descripcion = null): self
    {
        return $this->campo($id, 'booleano', $etiqueta, $descripcion);
    }

    public function fecha(string $id, string $etiqueta, ?string $descripcion = null): self
    {
        return $this->campo($id, 'fecha', $etiqueta, $descripcion);
    }

    public function numero(string $id, string $etiqueta, ?string $descripcion = null): self
    {
        return $this->campo($id, 'numero', $etiqueta, $descripcion);
    }

    /** «Sí. Especificar / No»: booleano y, a continuación, «Especifique». */
    public function siNo(string $id, string $etiqueta, ?string $descripcion = null): self
    {
        $this->campo($id, 'booleano', $etiqueta, $descripcion);

        return $this->campo($id.'_detalle', 'texto', 'Especifique');
    }

    /**
     * @param list<string> $opciones
     */
    public function select(string $id, string $etiqueta, array $opciones, ?string $descripcion = null, bool $obligatorio = false): self
    {
        return $this->campo($id, 'select', $etiqueta, $descripcion, $obligatorio, ['opciones' => $opciones]);
    }

    /**
     * Opción única entre «Sí», «No» y «Prefiere no contestar».
     */
    public function siNoPrefiere(string $id, string $etiqueta): self
    {
        return $this->select($id, $etiqueta, ['Sí', 'No', 'Prefiere no contestar']);
    }

    /**
     * @param list<string> $opciones
     */
    public function multiple(string $id, string $etiqueta, array $opciones, bool $conOtros = false, ?string $descripcion = null): self
    {
        $lista = array_map(fn (string $etiqueta) => ['valor' => self::valor($etiqueta), 'etiqueta' => $etiqueta], $opciones);

        return $this->campo($id, 'seleccion_multiple', $etiqueta, $descripcion, false, ['origen' => 'opciones', 'opciones' => $lista, 'permite_otro' => $conOtros]);
    }

    /** @return list<array<string, mixed>> */
    public function lista(): array
    {
        return $this->campos;
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function campo(string $id, string $tipo, string $etiqueta, ?string $descripcion = null, bool $obligatorio = false, array $extra = []): self
    {
        $this->campos[] = [
            'id' => $id,
            'tipo' => $tipo,
            'etiqueta' => $etiqueta,
            'descripcion' => $descripcion,
            'obligatorio' => $obligatorio,
            'orden' => count($this->campos) + 1,
        ] + $extra;

        return $this;
    }

    /** Valor estable de una opción de selección múltiple a partir de su etiqueta. */
    private static function valor(string $etiqueta): string
    {
        return Str::slug($etiqueta, '_');
    }
}
