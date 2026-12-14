<?php

namespace Modules\Organizacion\Services;

/**
 * Identidad del municipio que despliega VIDA (separación del municipio de Madrid, tarea 2.6). Es el
 * único sitio que lee estas claves de la configuración: las crea vacías el seeder general, les da
 * valor el paquete del municipio y se editan en el backoffice. Una clave sin valor devuelve ''.
 */
class IdentidadMunicipio
{
    public function __construct(private readonly ConfiguracionService $configuracion) {}

    public function entidad(): string
    {
        return $this->valor('nombre_organizacion');
    }

    public function municipio(): string
    {
        return $this->valor('municipio');
    }

    public function codigoIne(): string
    {
        return $this->valor('codigo_ine');
    }

    public function responsableTratamiento(): string
    {
        return $this->valor('responsable_tratamiento');
    }

    public function delegadoProteccionDatos(): string
    {
        return $this->valor('delegado_proteccion_datos');
    }

    private function valor(string $clave): string
    {
        return trim((string) $this->configuracion->get($clave, ''));
    }
}
