<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Models\IndicadorCatalogo;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Servicios del paquete (D3, tarea 2.9): `servicios/<servicio>/`, la configuración de un servicio
 * (prestaciones, escalas, fichas de valoración y tipos de plan) que ofrece un tipo de centro. No
 * conoce ningún servicio concreto: todo sale de sus ficheros.
 *
 * Como el resto del cargador, crea lo que falta y no toca lo que existe, aunque difiera (se ha podido
 * editar en el backoffice). Los enlaces con el tipo de centro, los objetivos y las recomendaciones
 * de un tipo de plan solo se crean con él; los objetivos y las recomendaciones, además, solo si el
 * tipo aún no tiene ninguno. La única excepción es `configura_si_se_llama`.
 */
class CargaServicios implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'servicios';

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        foreach (glob($paquete->ruta('servicios/*/servicio.yaml')) ?: [] as $manifiesto) {
            $carpeta = 'servicios/'.basename(dirname($manifiesto));
            $servicio = $paquete->yaml("{$carpeta}/servicio.yaml");

            $tipoCentro = TipoCentro::where('codigo', $servicio['tipo_centro'])->first();
            if ($tipoCentro === null) {
                $informe->omitido(self::MODULO, "servicio {$servicio['nombre']}", "no existe el tipo de centro «{$servicio['tipo_centro']}»");

                continue;
            }
            if (! empty($servicio['validacion_pendiente'])) {
                $informe->aviso(self::MODULO, "{$servicio['nombre']}: {$servicio['validacion_pendiente']}");
            }

            $this->prestaciones($paquete, $carpeta, $tipoCentro, $informe);
            $this->escalas($paquete, $carpeta, $informe);
            $this->fichas($paquete, $carpeta, $tipoCentro, $informe);
            $this->tiposPlan($paquete, $carpeta, $tipoCentro, $informe);
        }
    }

    private function prestaciones(PaqueteMunicipal $paquete, string $carpeta, TipoCentro $tipoCentro, InformeCarga $informe): void
    {
        if (! $paquete->existe("{$carpeta}/prestaciones.yaml")) {
            return;
        }

        $fichero = $paquete->yaml("{$carpeta}/prestaciones.yaml");
        foreach ($fichero['prestaciones'] as $prestacion) {
            $datos = ['nombre' => $prestacion['nombre'], 'descripcion' => $prestacion['descripcion'], 'via_acceso' => $prestacion['via_acceso']];
            $existente = Prestacion::withTrashed()->where('codigo', $prestacion['codigo'])->first();
            if ($existente !== null) {
                $this->existente($informe, "prestación {$prestacion['codigo']}", $datos, $existente->only(array_keys($datos)));

                continue;
            }

            if (isset($prestacion['tramita_el_centro'])) {
                $uo = Centro::where('nombre', $prestacion['tramita_el_centro'])->value('unidad_organizativa_id');
                if ($uo === null) {
                    $informe->omitido(self::MODULO, "prestación {$prestacion['codigo']}", "sin el centro «{$prestacion['tramita_el_centro']}» no hay quien la tramite");

                    continue;
                }
                $datos += ['unidad_tramitadora_tipo' => 'uo', 'unidad_tramitadora_id' => $uo];
            }

            $comunes = $fichero['comunes'];
            $nueva = Prestacion::create($datos + [
                'codigo' => $prestacion['codigo'],
                'tipo_prestacion' => $comunes['tipo_prestacion'],
                'nivel_garantia' => $comunes['nivel_garantia'],
                'nivel_atencion' => $comunes['nivel_atencion'],
                'poblacion_destinataria' => $comunes['poblacion_destinataria'],
                'modalidades' => $comunes['modalidades'],
                'activa' => $comunes['activa'],
            ]);
            $tipoCentro->prestaciones()->syncWithoutDetaching([$nueva->id]);
            $informe->creado(self::MODULO, "prestación {$prestacion['codigo']}");
        }
    }

    private function escalas(PaqueteMunicipal $paquete, string $carpeta, InformeCarga $informe): void
    {
        if (! $paquete->existe("{$carpeta}/escalas.yaml")) {
            return;
        }

        foreach ($paquete->yaml("{$carpeta}/escalas.yaml")['escalas'] as $escala) {
            $existente = TipoEscala::where('codigo', $escala['codigo'])->first();
            if ($existente !== null) {
                $this->existente($informe, "escala {$escala['codigo']}", ['nombre' => $escala['nombre']], $existente->only(['nombre']));

                continue;
            }

            TipoEscala::create($escala);
            $informe->creado(self::MODULO, "escala {$escala['codigo']}");
        }
    }

    private function fichas(PaqueteMunicipal $paquete, string $carpeta, TipoCentro $tipoCentro, InformeCarga $informe): void
    {
        if (! $paquete->existe("{$carpeta}/fichas.yaml")) {
            return;
        }

        $fichero = $paquete->yaml("{$carpeta}/fichas.yaml");
        foreach ($fichero['fichas'] as $ficha) {
            $existente = TipoFicha::where('codigo', $ficha['codigo'])->first();
            if ($existente !== null) {
                $this->existente($informe, "ficha {$ficha['codigo']}", ['nombre' => $ficha['nombre']], $existente->only(['nombre']));

                continue;
            }

            $nueva = TipoFicha::create([
                'codigo' => $ficha['codigo'],
                'nombre' => $ficha['nombre'],
                'descripcion' => $ficha['descripcion'],
                'uso' => $fichero['uso'],
                'activo' => true,
                'schema' => ['campos' => $ficha['campos']],
            ]);
            $tipoCentro->tiposFicha()->syncWithoutDetaching([$nueva->id]);
            $informe->creado(self::MODULO, "ficha {$ficha['codigo']}");
        }

        foreach ($fichero['reutiliza'] ?? [] as $nombre) {
            $reutilizada = TipoFicha::where('nombre', $nombre)->where('uso', $fichero['uso'])->first();
            if ($reutilizada === null) {
                $informe->aviso(self::MODULO, "No existe la ficha «{$nombre}»: el tipo de centro «{$tipoCentro->codigo}» no la ofrecerá.");

                continue;
            }
            $tipoCentro->tiposFicha()->syncWithoutDetaching([$reutilizada->id]);
        }
    }

    private function tiposPlan(PaqueteMunicipal $paquete, string $carpeta, TipoCentro $tipoCentro, InformeCarga $informe): void
    {
        if (! $paquete->existe("{$carpeta}/tipos_plan.yaml")) {
            return;
        }

        $fichero = $paquete->yaml("{$carpeta}/tipos_plan.yaml");
        $fichas = $paquete->existe("{$carpeta}/fichas.yaml") ? $paquete->yaml("{$carpeta}/fichas.yaml") : [];
        foreach ($fichero['tipos_plan'] as $plan) {
            $comunes = $fichero['comunes'];
            $datos = [
                'nombre' => $plan['nombre'],
                'ambito' => $comunes['ambito'],
                'es_principal' => $comunes['es_principal'],
                'admite_entrada_directa' => $comunes['admite_entrada_directa'],
                'descripcion' => $plan['descripcion'],
                'activo' => $comunes['activo'],
                'titulo_documento' => $plan['titulo_documento'],
                'rotulo_diagnostico' => $comunes['rotulo_diagnostico'],
                'valoraciones_en_documento' => $comunes['valoraciones_en_documento'],
                'escalas_en_documento' => $plan['escalas_en_documento'],
                'periodicidad_defecto' => $plan['periodicidad_defecto'],
            ];

            $tipo = TipoPlan::where('slug', $plan['slug'])->first();
            if ($tipo === null) {
                $tipo = TipoPlan::create(['slug' => $plan['slug']] + $datos);
                $informe->creado(self::MODULO, "tipo de plan {$plan['slug']}");
            } elseif (isset($plan['configura_si_se_llama']) && $tipo->nombre === $plan['configura_si_se_llama']) {
                $tipo->update($datos);
                $informe->creado(self::MODULO, "tipo de plan {$plan['slug']} (configurado; se llamaba «{$plan['configura_si_se_llama']}»)");
            } else {
                $this->existente($informe, "tipo de plan {$plan['slug']}", ['nombre' => $plan['nombre']], $tipo->only(['nombre']));

                continue;
            }

            $tipoCentro->tiposPlan()->syncWithoutDetaching([$tipo->id]);
            $this->objetivos($tipo, $plan['objetivos'] ?? []);
            $this->recomendaciones($tipo, $plan['fichas'] ?? [], $fichas['reutiliza'] ?? [], $fichas['uso'] ?? 'valoracion', $plan['escalas'] ?? [], $informe);
        }
    }

    /**
     * Objetivos generales, cada uno con su indicador «conseguido, en proceso, no».
     *
     * @param list<string> $objetivos
     */
    private function objetivos(TipoPlan $tipo, array $objetivos): void
    {
        if ($tipo->objetivosCatalogo()->exists()) {
            return;
        }

        foreach ($objetivos as $i => $texto) {
            $objetivo = ObjetivoCatalogo::create(['tipo_plan_id' => $tipo->id, 'nivel' => 'general', 'texto' => $texto, 'activo' => true, 'orden' => $i + 1]);
            IndicadorCatalogo::create([
                'objetivo_catalogo_id' => $objetivo->id,
                // El indicador es el propio objetivo, sin el bloque que lo agrupa
                'descripcion' => str_contains($texto, ' — ') ? explode(' — ', $texto, 2)[1] : $texto,
                'tipo_valoracion' => 'conseguido_proceso_no',
            ]);
        }
    }

    /**
     * @param list<string> $fichas Códigos de fichas o nombres de las reutilizadas
     * @param list<string> $reutilizadas Nombres de las fichas que el servicio reutiliza, con ese uso
     * @param list<string> $escalas Códigos
     */
    private function recomendaciones(TipoPlan $tipo, array $fichas, array $reutilizadas, string $uso, array $escalas, InformeCarga $informe): void
    {
        if ($tipo->recomendacionesFicha()->exists() || $tipo->recomendacionesEscala()->exists()) {
            return;
        }

        foreach ($fichas as $i => $clave) {
            $ficha = in_array($clave, $reutilizadas, true)
                ? TipoFicha::where('nombre', $clave)->where('uso', $uso)->first()
                : TipoFicha::where('codigo', $clave)->first();
            if ($ficha === null || ! $ficha->activo) {
                $informe->aviso(self::MODULO, "La ficha «{$clave}» no existe o está inactiva: no se recomienda en «{$tipo->nombre}».");

                continue;
            }
            TipoPlanFichaRecomendada::create(['tipo_plan_id' => $tipo->id, 'tipo_ficha_id' => $ficha->id, 'orden' => $i + 1]);
        }

        foreach ($escalas as $i => $codigo) {
            $escala = TipoEscala::where('codigo', $codigo)->first();
            // Una escala inactiva no se recomienda
            if ($escala === null || ! $escala->activa) {
                continue;
            }
            TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $tipo->id, 'tipo_escala_id' => $escala->id, 'orden' => $i + 1]);
        }
    }

    /**
     * @param array<string, mixed> $paquete
     * @param array<string, mixed> $actual
     */
    private function existente(InformeCarga $informe, string $que, array $paquete, array $actual): void
    {
        $informe->existente(self::MODULO);
        $diferencias = $this->diferencias($paquete, $actual);
        if ($diferencias !== []) {
            $informe->distinto(self::MODULO, $que, $diferencias);
        }
    }
}
