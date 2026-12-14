<?php

namespace App\Services\Municipios\Carga;

/**
 * Lo que hizo (o haría, con `--dry-run`) una carga de un paquete municipal, módulo a módulo:
 * creados, ya existentes, distintos del paquete (existen y no se tocan), omitidos con su motivo y
 * avisos de paquete parcial. Lo imprime el comando y su resumen se guarda en `municipio_paquetes`.
 */
final class InformeCarga
{
    /** @var array<string, array{creados: list<string>, existentes: int, distintos: list<string>, omitidos: list<string>, avisos: list<string>}> */
    private array $modulos = [];

    /** @var list<string> UO y centros que el paquete marca como pendientes de verificar. */
    private array $pendientesVerificar = [];

    /** Para que un módulo sin nada que contar salga también en el informe. */
    public function empezar(string $modulo): void
    {
        $this->asegurar($modulo);
    }

    public function creado(string $modulo, string $que): void
    {
        $this->asegurar($modulo)->modulos[$modulo]['creados'][] = $que;
    }

    public function existente(string $modulo, int $cuantos = 1): void
    {
        $this->asegurar($modulo)->modulos[$modulo]['existentes'] += $cuantos;
    }

    /** Varios creados iguales (barrios, secciones censales). */
    public function creados(string $modulo, string $que, int $cuantos): void
    {
        array_push($this->asegurar($modulo)->modulos[$modulo]['creados'], ...array_fill(0, $cuantos, $que));
    }

    /** @param list<string> $campos */
    public function distinto(string $modulo, string $que, array $campos): void
    {
        $this->asegurar($modulo)->modulos[$modulo]['distintos'][] = $que.' ('.implode(', ', $campos).')';
    }

    public function omitido(string $modulo, string $que, string $motivo): void
    {
        $this->asegurar($modulo)->modulos[$modulo]['omitidos'][] = $que.': '.$motivo;
    }

    public function aviso(string $modulo, string $mensaje): void
    {
        $this->asegurar($modulo)->modulos[$modulo]['avisos'][] = $mensaje;
    }

    public function pendienteVerificar(string $que): void
    {
        $this->pendientesVerificar[] = $que;
    }

    /** @return array<string, array{creados: list<string>, existentes: int, distintos: list<string>, omitidos: list<string>, avisos: list<string>}> */
    public function modulos(): array
    {
        return $this->modulos;
    }

    /** @return list<string> */
    public function pendientesVerificar(): array
    {
        return $this->pendientesVerificar;
    }

    /**
     * Lo que se guarda en `municipio_paquetes`: los creados como recuento (la lista de secciones
     * censales no aporta nada) y lo demás entero.
     *
     * @return array{modulos: array<string, array{creados: int, existentes: int, distintos: list<string>, omitidos: list<string>, avisos: list<string>}>, pendientes_verificar: list<string>}
     */
    public function resumen(): array
    {
        return [
            'modulos' => array_map(fn (array $m) => [...$m, 'creados' => count($m['creados'])], $this->modulos),
            'pendientes_verificar' => $this->pendientesVerificar,
        ];
    }

    private function asegurar(string $modulo): self
    {
        $this->modulos[$modulo] ??= ['creados' => [], 'existentes' => 0, 'distintos' => [], 'omitidos' => [], 'avisos' => []];

        return $this;
    }
}
