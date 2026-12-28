<?php

namespace App\Services\Municipios\Validacion;

use App\Enums\TipoNumeracion;
use App\Services\Geocodificacion\Callejero\ImportadoresCallejero;
use App\Services\Municipios\GuiaPrestaciones;
use App\Services\Municipios\PaqueteMunicipal;
use BackedEnum;
use Database\Seeders\TiposUnidadOrganizativaSeeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Services\Padron\PadronService;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Support\Condicion;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Valida un paquete municipal sin tocar la base de datos (separación del municipio,
 * tarea 2.2): el esquema de cada fichero y las referencias cruzadas entre ficheros del paquete.
 *
 * Paquete parcial (D1): que falte un fichero, una UO o un centro, o que se referencie una UO o un
 * centro que el paquete no trae, es un aviso. Es un error un dato mal formado o una referencia a
 * algo que el paquete sí declara y no existe (p. ej. un centro de un tipo que no está en
 * `tipos_centro.yaml`).
 */
class ValidadorPaquete
{
    public const MODULOS = ['configuracion', 'organizacion', 'territorio', 'tipos_centro', 'tipos_plan', 'prestaciones', 'centros', 'ambitos', 'consentimientos', 'servicios', 'requisitos'];

    private const UO = 'organizacion/uo.yaml';

    private const SERVICIOS_EMERGENCIA = 'organizacion/servicios_emergencia.yaml';

    private const TIPOS_CENTRO = 'centros/tipos_centro.yaml';

    private const CENTROS = 'centros/centros.yaml';

    private const AMBITOS = 'centros/ambitos.yaml';

    private const TIPOS_PLAN = 'intervencion/tipos_plan.yaml';

    private const CONSENTIMIENTOS = 'consentimientos/tipos.yaml';

    private const REQUISITOS = 'consentimientos/requisitos.yaml';

    private const DISTRITOS = 'territorio/distritos.csv';

    private const BARRIOS = 'territorio/barrios.csv';

    private const SECCIONES = 'territorio/secciones_censales.csv';

    private const CATEGORIAS = 'prestaciones/categorias.csv';

    private const PRESTACIONES = 'prestaciones/prestaciones.csv';

    /** Claves de una UO que se cargan y metadatos que se conservan sin cargar. */
    private const CLAVES_UO = ['codigo', 'nombre', 'tipo', 'parent', 'nombre_corto', 'codigo_oficial', 'alias_repo', 'distrito_codigo', 'nombre_oficial', 'codigo_rpt', 'fuente', 'pendiente_verificar', 'nota', 'origen', 'rpt_pagina', 'tipo_nuevo'];

    /** Claves de un centro que son columnas de `centros` y metadatos que se conservan sin cargar. */
    private const CLAVES_CENTRO = [
        'codigo', 'nombre', 'tipo_centro', 'uo', 'tipo_gestion', 'direccion_texto', 'tipo_via', 'nombre_via', 'tipo_numeracion',
        'numero', 'escalera', 'piso', 'puerta', 'codigo_postal', 'municipio', 'coordenadas_lat', 'coordenadas_lng',
        'distrito_codigo', 'barrio_codigo', 'telefono', 'email', 'web', 'origen_direccion',
        'titularidad', 'telefono_texto_fuente', 'tipo_nuevo', 'fuente', 'fuentes_complementarias', 'pendiente_verificar', 'nota',
    ];

    private const TIPOS_GESTION = ['municipal_directo', 'municipal_concertado', 'privado_concertado', 'privado_puro'];

    /** Configuración de un tipo de centro que el paquete puede declarar. */
    private const CONFIGURACION_TIPO_CENTRO = ['inscripcion_libre', 'modo_asignacion_referencia', 'ventana_reparto_meses', 'meses_inactividad_caso', 'permite_restriccion_en_centro', 'intervencion_comunitaria'];

    /** Módulo del manifiesto al que pertenece cada fichero: solo se avisa de que falta si el módulo se declara. */
    private const MODULO_DE = [
        'configuracion.yaml' => 'configuracion',
        self::UO => 'organizacion',
        self::SERVICIOS_EMERGENCIA => 'organizacion',
        self::DISTRITOS => 'territorio',
        self::BARRIOS => 'territorio',
        self::SECCIONES => 'territorio',
        self::TIPOS_CENTRO => 'tipos_centro',
        self::AMBITOS => 'ambitos',
        self::TIPOS_PLAN => 'tipos_plan',
        self::CATEGORIAS => 'prestaciones',
        self::PRESTACIONES => 'prestaciones',
        self::CENTROS => 'centros',
        self::CONSENTIMIENTOS => 'consentimientos',
        self::REQUISITOS => 'requisitos',
    ];

    private ResultadoValidacion $resultado;

    /** @var list<string> */
    private array $modulos = [];

    /** @var array<string, bool> Códigos de tipo de centro del paquete. */
    private array $tiposCentro = [];

    /** @var array<string, bool> Los que el paquete declara con `admite_ambito` (DS-2026-12-26-06). */
    private array $tiposConAmbito = [];

    /** @var array<string, bool> Códigos de UO del paquete. */
    private array $uo = [];

    /** @var array<string, bool> Nombres y alias de las UO del paquete. */
    private array $nombresUo = [];

    /** @var array<string, bool> */
    private array $centros = [];

    /** @var array<string, bool> */
    private array $distritos = [];

    /** @var array<string, string> Código de centro → código de su tipo. */
    private array $tipoDeCentro = [];

    /** @var array<string, string> Código de barrio → código de distrito. */
    private array $barrios = [];

    public function validar(PaqueteMunicipal $paquete): ResultadoValidacion
    {
        $this->resultado = new ResultadoValidacion;
        $this->tiposCentro = $this->tiposConAmbito = $this->uo = $this->nombresUo = $this->centros = $this->tipoDeCentro = $this->distritos = $this->barrios = [];

        $manifiesto = $this->leerYaml($paquete, 'municipio.yaml', obligatorio: true);
        if ($manifiesto === null) {
            return $this->resultado;
        }
        $this->manifiesto($manifiesto);
        $this->modulos = array_values(array_filter((array) ($manifiesto['modulos'] ?? []), 'is_string'));
        $this->sinPassword($paquete);

        // En el orden en que se referencian: cada fichero conoce los códigos de los anteriores
        $this->configuracion($paquete);
        $this->organizacion($paquete);
        $this->territorio($paquete);
        $this->tiposCentro($paquete);
        $this->tiposPlan($paquete);
        $this->prestaciones($paquete);
        $this->centros($paquete);
        $this->ambitos($paquete);
        $this->consentimientos($paquete);
        $this->servicios($paquete);
        $this->requisitos($paquete);

        return $this->resultado;
    }

    /** @param array<string, mixed> $manifiesto */
    private function manifiesto(array $manifiesto): void
    {
        if (is_int($manifiesto['codigo_ine'] ?? null)) {
            $manifiesto['codigo_ine'] = (string) $manifiesto['codigo_ine'];
        }

        $this->reglas('municipio.yaml', '', $manifiesto, [
            'slug' => ['required', 'string', 'regex:/^[a-z0-9_-]+$/'],
            'nombre' => ['required', 'string'],
            'codigo_ine' => ['required', 'string', 'regex:/^\d{5}$/'],
            'version' => ['required', 'integer', 'min:1'],
            'identidad' => ['required', 'array'],
            'identidad.entidad' => ['required', 'string'],
            'identidad.municipio' => ['required', 'string'],
            'identidad.responsable_tratamiento' => ['nullable', 'string'],
            'identidad.delegado_proteccion_datos' => ['nullable', 'string'],
            'localidades' => ['array'],
            'localidades.*' => ['string'],
            'modulos' => ['required', 'array'],
            'modulos.*' => ['string', 'in:'.implode(',', self::MODULOS)],
            'ficheros' => ['array'],
        ], ['codigo_ine.regex' => 'el código INE del municipio tiene 5 cifras']);

        $importador = $manifiesto['adaptadores']['importador_callejero'] ?? null;
        if ($importador !== null && (! is_string($importador) || app(ImportadoresCallejero::class)->porNombre($importador) === null)) {
            $this->resultado->error('municipio.yaml', 'adaptadores.importador_callejero', 'no hay ningún importador del callejero con ese nombre (config/municipios/<nombre>.php, clave importador_callejero)');
        }

        $padron = $manifiesto['adaptadores']['padron'] ?? null;
        if ($padron !== null && (! is_string($padron) || PadronService::conectorDelAdaptador($padron) === null)) {
            $this->resultado->error('municipio.yaml', 'adaptadores.padron', 'no hay ningún conector del Padrón con ese nombre (config/municipios/<nombre>.php, clave conector_padron)');
        }
    }

    private function configuracion(PaqueteMunicipal $paquete): void
    {
        $datos = $this->leerYaml($paquete, 'configuracion.yaml');
        foreach ($this->lista($datos, 'configuracion', 'configuracion.yaml') as $i => $fila) {
            $this->reglas('configuracion.yaml', 'configuracion['.$i.']', $fila, ['clave' => ['required', 'string'], 'valor' => ['present']]);
        }
    }

    private function organizacion(PaqueteMunicipal $paquete): void
    {
        $tiposUo = array_column(TiposUnidadOrganizativaSeeder::TIPOS, 'codigo');
        $unidades = $this->lista($this->leerYaml($paquete, self::UO), 'unidades_organizativas', self::UO);
        if ($unidades === [] && $paquete->existe(self::UO)) {
            $this->resultado->aviso(self::UO, '', 'el paquete no trae ninguna UO');
        }

        $padres = [];
        $nombres = [];
        foreach ($unidades as $i => $uo) {
            $donde = $this->donde('unidades_organizativas', $i, $uo['codigo'] ?? null);
            $this->reglas(self::UO, $donde, $uo, [
                'codigo' => ['required', 'string'],
                'nombre' => ['required', 'string', 'max:255'],
                'tipo' => ['required', 'string', 'in:'.implode(',', $tiposUo)],
                'parent' => ['nullable', 'string'],
                'nombre_corto' => ['nullable', 'string', 'max:100'],
            ], ['tipo.in' => 'el tipo de UO no existe ('.implode(', ', $tiposUo).')']);
            $this->clavesConocidas(self::UO, $donde, $uo, self::CLAVES_UO);

            $codigo = (string) ($uo['codigo'] ?? '');
            if ($codigo !== '' && isset($this->uo[$codigo])) {
                $this->resultado->error(self::UO, $donde, "el código {$codigo} está repetido");
            }
            $this->uo[$codigo] = true;
            // El cargador reconoce una UO existente por su nombre: dos con el mismo nombre serían la misma
            $this->repetido(self::UO, $donde, $nombres, (string) ($uo['nombre'] ?? ''));
            $this->nombresUo[(string) ($uo['nombre'] ?? '')] = true;
            if (isset($uo['alias_repo'])) {
                $this->nombresUo[(string) $uo['alias_repo']] = true;
            }
            $padres[$codigo] = isset($uo['parent']) ? (string) $uo['parent'] : null;
        }

        foreach ($padres as $codigo => $padre) {
            if ($padre !== null && ! isset($this->uo[$padre])) {
                $this->resultado->error(self::UO, $codigo, "la UO padre {$padre} no está en el fichero");
            }
            $visto = [$codigo => true];
            for ($actual = $padre; $actual !== null && isset($padres[$actual]); $actual = $padres[$actual]) {
                if (isset($visto[$actual])) {
                    $this->resultado->error(self::UO, $codigo, 'la cadena de UO padre forma un ciclo');
                    break;
                }
                $visto[$actual] = true;
            }
        }

        foreach ($this->lista($this->leerYaml($paquete, self::SERVICIOS_EMERGENCIA), 'servicios_emergencia', self::SERVICIOS_EMERGENCIA) as $i => $servicio) {
            $this->reglas(self::SERVICIOS_EMERGENCIA, $this->donde('servicios_emergencia', $i, $servicio['slug'] ?? null), $servicio, [
                'slug' => ['required', 'string'], 'nombre' => ['required', 'string'], 'descripcion' => ['nullable', 'string'], 'activo' => ['boolean'],
            ]);
        }
    }

    private function territorio(PaqueteMunicipal $paquete): void
    {
        foreach ($this->leerCsv($paquete, self::DISTRITOS, ';') as $n => $fila) {
            $this->reglas(self::DISTRITOS, 'fila '.$n, $fila, ['codigo' => ['required', 'regex:/^\d{2}$/'], 'nombre' => ['required']]);
            $this->distritos[$fila['codigo'] ?? ''] = true;
        }

        $barrios = $this->leerCsv($paquete, self::BARRIOS, ';');
        $this->columnas(self::BARRIOS, $barrios, ['codigo', 'codigo_distrito', 'codigo_en_distrito', 'nombre']);
        foreach ($barrios as $n => $fila) {
            $this->reglas(self::BARRIOS, 'fila '.$n, $fila, ['codigo' => ['required', 'max:10'], 'codigo_en_distrito' => ['required', 'max:5'], 'nombre' => ['required']]);
            $distrito = $fila['codigo_distrito'] ?? '';
            $barrio = $fila['codigo'] ?? '';
            if (! isset($this->distritos[$distrito])) {
                $this->resultado->error(self::BARRIOS, 'fila '.$n, "el barrio {$barrio} es del distrito {$distrito}, que no está en ".self::DISTRITOS);
            }
            $this->barrios[$barrio] = $distrito;
        }

        $secciones = $this->leerCsv($paquete, self::SECCIONES, ';');
        $this->columnas(self::SECCIONES, $secciones, ['codigo_ine', 'codigo_distrito', 'codigo_barrio', 'codigo_en_distrito']);
        $municipio = (string) ($paquete->manifiesto()['codigo_ine'] ?? '');
        foreach ($secciones as $n => $fila) {
            $distrito = $fila['codigo_distrito'] ?? '';
            $barrio = $fila['codigo_barrio'] ?? '';
            $codigoIne = $fila['codigo_ine'] ?? '';
            $this->reglas(self::SECCIONES, 'fila '.$n, $fila, ['codigo_en_distrito' => ['required', 'max:5']]);
            if (preg_match('/^\d{10}$/', $codigoIne) !== 1 || ! str_starts_with($codigoIne, $municipio)) {
                $this->resultado->error(self::SECCIONES, 'fila '.$n, "el código INE {$codigoIne} no son 10 cifras que empiecen por el código del municipio ({$municipio})");
            }
            if (! isset($this->distritos[$distrito])) {
                $this->resultado->error(self::SECCIONES, 'fila '.$n, "el distrito {$distrito} no está en ".self::DISTRITOS);
            }
            if (! isset($this->barrios[$barrio])) {
                $this->resultado->error(self::SECCIONES, 'fila '.$n, "el barrio {$barrio} no está en ".self::BARRIOS);
            } elseif ($this->barrios[$barrio] !== $distrito) {
                $this->resultado->error(self::SECCIONES, 'fila '.$n, "el barrio {$barrio} es del distrito {$this->barrios[$barrio]}, no del {$distrito}");
            }
        }
    }

    private function tiposCentro(PaqueteMunicipal $paquete): void
    {
        foreach ($this->lista($this->leerYaml($paquete, self::TIPOS_CENTRO), 'tipos_centro', self::TIPOS_CENTRO) as $i => $tipo) {
            $donde = $this->donde('tipos_centro', $i, $tipo['codigo'] ?? null);
            $this->reglas(self::TIPOS_CENTRO, $donde, $tipo, [
                'codigo' => ['required', 'string', 'regex:/^[a-z0-9_]+$/', 'max:50'],
                'nombre' => ['required', 'string', 'max:255'],
                'siglas' => ['required', 'string', 'max:20'],
                'orden' => ['nullable', 'integer'],
                'uo_funcional' => ['nullable', 'string'],
                'configuracion' => ['array'],
                'admite_ambito' => ['nullable', 'boolean'],
            ]);
            $this->repetido(self::TIPOS_CENTRO, $donde, $this->tiposCentro, (string) ($tipo['codigo'] ?? ''));
            if (($tipo['admite_ambito'] ?? null) === true) {
                $this->tiposConAmbito[(string) ($tipo['codigo'] ?? '')] = true;
            }
            foreach (array_keys((array) ($tipo['configuracion'] ?? [])) as $clave) {
                if (! in_array($clave, self::CONFIGURACION_TIPO_CENTRO, true)) {
                    $this->resultado->error(self::TIPOS_CENTRO, $donde, "configuración desconocida «{$clave}»");
                }
            }
            $uoFuncional = $tipo['uo_funcional'] ?? null;
            if (is_string($uoFuncional) && ! isset($this->nombresUo[$uoFuncional])) {
                $this->resultado->aviso(self::TIPOS_CENTRO, $donde, "la UO funcional «{$uoFuncional}» no está en el paquete: si no existe al cargar, el tipo cuelga de la UO raíz");
            }
        }
    }

    private function tiposPlan(PaqueteMunicipal $paquete): void
    {
        $slugs = [];
        foreach ($this->lista($this->leerYaml($paquete, self::TIPOS_PLAN), 'tipos_plan', self::TIPOS_PLAN) as $i => $plan) {
            $donde = $this->donde('tipos_plan', $i, $plan['slug'] ?? null);
            $this->reglas(self::TIPOS_PLAN, $donde, $plan, [
                'slug' => ['required', 'string', 'regex:/^[a-z0-9_]+$/'],
                'nombre' => ['required', 'string', 'max:255'],
                'sigla' => ['nullable', 'string', 'max:30'],
                'ambito' => ['required', 'in:asp,especializado'],
                'descripcion' => ['nullable', 'string'],
                'principal' => ['boolean'],
                'ofrecido_en' => ['array'],
            ]);
            $this->repetido(self::TIPOS_PLAN, $donde, $slugs, (string) ($plan['slug'] ?? ''));
            foreach ((array) ($plan['ofrecido_en'] ?? []) as $tipoCentro) {
                if (! isset($this->tiposCentro[$tipoCentro])) {
                    $this->resultado->error(self::TIPOS_PLAN, $donde, "se ofrece en el tipo de centro «{$tipoCentro}», que no está en ".self::TIPOS_CENTRO);
                }
            }
        }
    }

    private function prestaciones(PaqueteMunicipal $paquete): void
    {
        $categorias = [];
        foreach ($this->leerCsv($paquete, self::CATEGORIAS) as $n => $fila) {
            $this->reglas(self::CATEGORIAS, 'fila '.$n, $fila, ['clave' => ['required'], 'etiqueta' => ['required']]);
            $this->repetido(self::CATEGORIAS, 'fila '.$n, $categorias, $fila['clave'] ?? '');
        }

        // Optativo: sin él, las prestaciones quedan con la clave de su objetivo sin etiqueta
        $objetivos = [];
        foreach ($paquete->existe(GuiaPrestaciones::OBJETIVOS) ? $this->leerCsv($paquete, GuiaPrestaciones::OBJETIVOS) : [] as $n => $fila) {
            $this->reglas(GuiaPrestaciones::OBJETIVOS, 'fila '.$n, $fila, ['clave' => ['required'], 'etiqueta' => ['required']]);
            $this->repetido(GuiaPrestaciones::OBJETIVOS, 'fila '.$n, $objetivos, $fila['clave'] ?? '');
        }

        $codigos = [];
        foreach ($this->leerCsv($paquete, self::PRESTACIONES) as $n => $fila) {
            $donde = 'fila '.$n.(isset($fila['codigo']) ? " ({$fila['codigo']})" : '');
            $this->reglas(self::PRESTACIONES, $donde, $fila, [
                'codigo' => ['required'], 'nombre' => ['required'], 'activa' => ['required', 'in:true,false'],
            ]);
            $this->repetido(self::PRESTACIONES, $donde, $codigos, $fila['codigo'] ?? '');
            if (($fila['categoria_especifica'] ?? '') !== '' && $categorias !== [] && ! isset($categorias[$fila['categoria_especifica']])) {
                $this->resultado->error(self::PRESTACIONES, $donde, "la categoría «{$fila['categoria_especifica']}» no está en ".self::CATEGORIAS);
            }
            if (($fila['objetivo_general'] ?? '') !== '' && $objetivos !== [] && ! isset($objetivos[$fila['objetivo_general']])) {
                $this->resultado->error(self::PRESTACIONES, $donde, "el objetivo general «{$fila['objetivo_general']}» no está en ".GuiaPrestaciones::OBJETIVOS);
            }
            $tipos = ($fila['tipos_centro'] ?? '') === '' ? [] : explode(GuiaPrestaciones::SEPARADOR_LISTA, $fila['tipos_centro']);
            foreach ($tipos as $tipoCentro) {
                if (! isset($this->tiposCentro[$tipoCentro])) {
                    $this->resultado->error(self::PRESTACIONES, $donde, "el tipo de centro «{$tipoCentro}» no está en ".self::TIPOS_CENTRO);
                }
            }
        }
    }

    private function centros(PaqueteMunicipal $paquete): void
    {
        $datos = $this->leerYaml($paquete, self::CENTROS);
        $centros = $this->lista($datos, 'centros', self::CENTROS);
        if ($centros === [] && $datos !== null) {
            $this->resultado->aviso(self::CENTROS, '', 'el paquete no trae ningún centro');
        }

        if ($datos !== null) {
            $this->reglas(self::CENTROS, '', $datos, [
                'tipos_numeracion' => ['nullable', 'array'],
                'tipos_numeracion.*' => [Rule::enum(TipoNumeracion::class)],
            ]);
        }

        $nombresCentro = [];
        foreach ($centros as $i => $centro) {
            $donde = $this->donde('centros', $i, $centro['codigo'] ?? null);
            $this->reglas(self::CENTROS, $donde, $centro, [
                'codigo' => ['required', 'string'],
                'nombre' => ['required', 'string', 'max:255'],
                'tipo_centro' => ['required', 'string'],
                'uo' => ['nullable', 'string'],
                'tipo_gestion' => ['nullable', 'in:'.implode(',', self::TIPOS_GESTION)],
                'distrito_codigo' => ['nullable', 'regex:/^\d{2}$/'],
                'barrio_codigo' => ['nullable', 'regex:/^\d{3}$/'],
                'coordenadas_lat' => ['nullable', 'numeric'],
                'coordenadas_lng' => ['nullable', 'numeric'],
                'origen_direccion' => ['nullable', 'prohibited'],
                'tipo_nuevo' => ['boolean'],
            ], ['origen_direccion.prohibited' => 'origen_direccion va siempre vacío: ninguno de los orígenes describe estos datos']);
            $this->clavesConocidas(self::CENTROS, $donde, $centro, self::CLAVES_CENTRO);
            $this->repetido(self::CENTROS, $donde, $this->centros, (string) ($centro['codigo'] ?? ''));
            // Como en las UO: un centro existente se reconoce por su nombre
            $this->repetido(self::CENTROS, $donde, $nombresCentro, (string) ($centro['nombre'] ?? ''));

            $tipo = $centro['tipo_centro'] ?? null;
            if (is_string($tipo)) {
                $this->tipoDeCentro[(string) ($centro['codigo'] ?? '')] = $tipo;
            }
            if (is_string($tipo) && ! isset($this->tiposCentro[$tipo])) {
                $this->resultado->error(self::CENTROS, $donde, "el tipo de centro «{$tipo}» no está en ".self::TIPOS_CENTRO);
            }
            $uo = $centro['uo'] ?? null;
            if (is_string($uo) && ! isset($this->uo[$uo])) {
                $this->resultado->aviso(self::CENTROS, $donde, "la UO {$uo} no está en el paquete");
            }
            $distrito = $centro['distrito_codigo'] ?? null;
            if (is_string($distrito) && $this->distritos !== [] && ! isset($this->distritos[$distrito])) {
                $this->resultado->error(self::CENTROS, $donde, "el distrito {$distrito} no está en ".self::DISTRITOS);
            }
            $barrio = $centro['barrio_codigo'] ?? null;
            if (is_string($barrio) && $this->barrios !== [] && ($this->barrios[$barrio] ?? null) !== $distrito) {
                $this->resultado->error(self::CENTROS, $donde, "el barrio {$barrio} no es del distrito {$distrito} en ".self::BARRIOS);
            }
        }
    }

    /** Ámbitos por barrios: de un centro cuyo tipo los admite, con barrios del paquete y sin que un barrio esté en dos centros. */
    private function ambitos(PaqueteMunicipal $paquete): void
    {
        $vistos = [];
        /** @var array<string, string> $centroDe código de barrio => centro que lo declara */
        $centroDe = [];
        foreach ($this->lista($this->leerYaml($paquete, self::AMBITOS), 'ambitos', self::AMBITOS) as $i => $ambito) {
            $centro = $ambito['centro'] ?? null;
            $donde = $this->donde('ambitos', $i, $centro);
            $this->reglas(self::AMBITOS, $donde, $ambito, [
                'centro' => ['required', 'string'],
                'tipo' => ['required', 'in:barrios'],
                'barrios' => ['required', 'array', 'min:1'],
                'barrios.*' => ['string', 'regex:/^\d{3}$/'],
            ]);
            $this->clavesConocidas(self::AMBITOS, $donde, $ambito, ['centro', 'tipo', 'barrios']);
            if (! is_string($centro)) {
                continue;
            }
            $this->repetido(self::AMBITOS, $donde, $vistos, $centro);
            if (! isset($this->tipoDeCentro[$centro])) {
                $this->resultado->aviso(self::AMBITOS, $donde, "el centro {$centro} no está en el paquete: su ámbito solo se carga si ya se cargó antes");
            } elseif (! isset($this->tiposConAmbito[$this->tipoDeCentro[$centro]])) {
                $this->resultado->error(self::AMBITOS, $donde, "el centro {$centro} es de tipo «{$this->tipoDeCentro[$centro]}», que no admite ámbito (admite_ambito: true en ".self::TIPOS_CENTRO.')');
            }
            foreach (array_filter((array) ($ambito['barrios'] ?? []), 'is_string') as $barrio) {
                if ($this->barrios !== [] && ! isset($this->barrios[$barrio])) {
                    $this->resultado->error(self::AMBITOS, $donde, "el barrio {$barrio} no está en ".self::BARRIOS);
                }
                if (isset($centroDe[$barrio])) {
                    $this->resultado->error(self::AMBITOS, $donde, "el barrio {$barrio} ya está en el ámbito de {$centroDe[$barrio]}");
                }
                $centroDe[$barrio] = $centro;
            }
        }
    }

    private function consentimientos(PaqueteMunicipal $paquete): void
    {
        $codigos = [];
        foreach ($this->lista($this->leerYaml($paquete, self::CONSENTIMIENTOS), 'tipos_consentimiento', self::CONSENTIMIENTOS) as $i => $tipo) {
            $donde = $this->donde('tipos_consentimiento', $i, $tipo['codigo'] ?? null);
            $this->reglas(self::CONSENTIMIENTOS, $donde, $tipo, [
                'codigo' => ['required', 'string'],
                'centro' => ['required_without:centro_nombre', 'nullable', 'string'],
                'centro_nombre' => ['nullable', 'string'],
                'nombre' => ['required', 'string'],
                'naturaleza' => ['required', 'in:'.$this->valores(NaturalezaConsentimiento::class)],
                'ambito_representacion' => ['nullable', 'in:'.$this->valores(AmbitoRepresentacion::class)],
                'efecto_cambio_otorgante' => ['nullable', 'in:'.$this->valores(EfectoCambioOtorgante::class)],
                'reglas' => ['required', 'array', 'min:1'],
                'reglas.*.condicion.tipo' => ['required', 'string'],
                'reglas.*.otorgante' => ['required', 'in:'.$this->valores(RolOtorgante::class)],
                'reglas.*.firma_persona' => ['boolean'],
                'vias' => ['array'],
                'vias.*' => ['in:'.$this->valores(ViaAlternativa::class)],
                'apartados' => ['array'],
                'apartados.*.codigo' => ['required', 'string'],
                'apartados.*.texto' => ['required', 'string'],
                'texto' => ['required', 'string'],
            ]);
            $this->repetido(self::CONSENTIMIENTOS, $donde, $codigos, (string) ($tipo['codigo'] ?? '').'@'.($tipo['centro'] ?? $tipo['centro_nombre'] ?? ''));

            $centro = $tipo['centro'] ?? null;
            if (is_string($centro) && ! isset($this->centros[$centro])) {
                $this->resultado->aviso(self::CONSENTIMIENTOS, $donde, "el centro {$centro} no está en el paquete: se busca en la base por su nombre y, si no existe, el tipo no se crea");
            }

            $fichero = 'consentimientos/'.($tipo['texto'] ?? '');
            if (! is_string($tipo['texto'] ?? null)) {
                continue;
            }
            if (! $paquete->existe($fichero)) {
                $this->resultado->error(self::CONSENTIMIENTOS, $donde, "falta el texto {$fichero}");

                continue;
            }
            preg_match_all('/\{\{\s*([^}]*?)\s*\}\}/', (string) file_get_contents($paquete->ruta($fichero)), $etiquetas);
            foreach (array_unique($etiquetas[1]) as $etiqueta) {
                if (! in_array($etiqueta, HojaConsentimientoPdf::ETIQUETAS, true)) {
                    $this->resultado->error($fichero, '', "merge tag desconocido {{{$etiqueta}}} (se conocen: ".implode(', ', HojaConsentimientoPdf::ETIQUETAS).')');
                }
            }
        }
    }

    private function requisitos(PaqueteMunicipal $paquete): void
    {
        $codigos = [];
        foreach ($this->lista($this->leerYaml($paquete, self::REQUISITOS), 'requisitos', self::REQUISITOS) as $i => $datos) {
            $donde = $this->donde('requisitos', $i, $datos['codigo'] ?? null);
            $this->reglas(self::REQUISITOS, $donde, $datos, [
                'codigo' => ['required', 'string'],
                'centro' => ['required', 'string'],
                'consentimiento' => ['required', 'string'],
                'accion' => ['required', 'in:'.$this->valores(AccionRequisito::class)],
                'ambito' => ['required', 'in:centro,tipo_plan'],
                'tipo_plan' => ['required_if:ambito,tipo_plan', 'string'],
                'nivel' => ['required', 'in:'.$this->valores(NivelRequisito::class)],
                'condicion' => ['nullable', 'array'],
            ]);
            $this->repetido(self::REQUISITOS, $donde, $codigos, (string) ($datos['codigo'] ?? ''));
            $accion = AccionRequisito::tryFrom((string) ($datos['accion'] ?? ''));
            $ambito = AmbitoRequisito::tryFrom((string) ($datos['ambito'] ?? ''));
            if ($accion !== null && $ambito !== null && ! $accion->admiteAmbito($ambito)) {
                $this->resultado->error(self::REQUISITOS, $donde, 'la acción no admite el ámbito');
            }
            if (is_array($datos['condicion'] ?? null)) {
                try {
                    Condicion::desdeArray($datos['condicion']);
                } catch (\DomainException $e) {
                    $this->resultado->error(self::REQUISITOS, $donde, $e->getMessage());
                }
            }
        }
    }

    /**
     * Cada servicio (`servicios/<servicio>/`, D3): su tipo de centro está en el paquete, y los planes
     * solo recomiendan fichas y escalas del propio servicio o fichas que reutiliza.
     */
    private function servicios(PaqueteMunicipal $paquete): void
    {
        foreach (glob($paquete->ruta('servicios/*/servicio.yaml')) ?: [] as $manifiesto) {
            $carpeta = 'servicios/'.basename(dirname($manifiesto));
            $servicio = $this->leerYaml($paquete, "{$carpeta}/servicio.yaml") ?? [];
            $this->reglas("{$carpeta}/servicio.yaml", '', $servicio, ['nombre' => ['required', 'string'], 'tipo_centro' => ['required', 'string'], 'validacion_pendiente' => ['nullable', 'string']]);
            if (is_string($servicio['tipo_centro'] ?? null) && ! isset($this->tiposCentro[$servicio['tipo_centro']])) {
                $this->resultado->error("{$carpeta}/servicio.yaml", '', "el tipo de centro «{$servicio['tipo_centro']}» no está en ".self::TIPOS_CENTRO);
            }

            $fichero = "{$carpeta}/prestaciones.yaml";
            foreach ($paquete->existe($fichero) ? $this->lista($this->leerYaml($paquete, $fichero), 'prestaciones', $fichero) : [] as $i => $prestacion) {
                $this->reglas($fichero, $this->donde('prestaciones', $i, $prestacion['codigo'] ?? null), $prestacion, [
                    'codigo' => ['required', 'string'], 'nombre' => ['required', 'string'], 'descripcion' => ['nullable', 'string'],
                    'via_acceso' => ['required', 'in:'.$this->valores(ViaAcceso::class)], 'tramita_el_centro' => ['nullable', 'string'],
                ]);
            }

            $escalas = [];
            $fichero = "{$carpeta}/escalas.yaml";
            foreach ($paquete->existe($fichero) ? $this->lista($this->leerYaml($paquete, $fichero), 'escalas', $fichero) : [] as $i => $escala) {
                $donde = $this->donde('escalas', $i, $escala['codigo'] ?? null);
                $this->reglas($fichero, $donde, $escala, ['codigo' => ['required', 'string'], 'nombre' => ['required', 'string'], 'activa' => ['boolean'], 'schema.secciones' => ['required', 'array']]);
                $this->repetido($fichero, $donde, $escalas, (string) ($escala['codigo'] ?? ''));
            }

            $fichas = [];
            $fichero = "{$carpeta}/fichas.yaml";
            $datosFichas = $paquete->existe($fichero) ? $this->leerYaml($paquete, $fichero) : null;
            foreach ($this->lista($datosFichas, 'fichas', $fichero) as $i => $ficha) {
                $donde = $this->donde('fichas', $i, $ficha['codigo'] ?? null);
                $this->reglas($fichero, $donde, $ficha, ['codigo' => ['required', 'string'], 'nombre' => ['required', 'string'], 'campos' => ['required', 'array']]);
                $this->repetido($fichero, $donde, $fichas, (string) ($ficha['codigo'] ?? ''));
            }
            foreach ((array) ($datosFichas['reutiliza'] ?? []) as $nombre) {
                $fichas[(string) $nombre] = true;
            }

            $fichero = "{$carpeta}/tipos_plan.yaml";
            foreach ($paquete->existe($fichero) ? $this->lista($this->leerYaml($paquete, $fichero), 'tipos_plan', $fichero) : [] as $i => $plan) {
                $donde = $this->donde('tipos_plan', $i, $plan['slug'] ?? null);
                $this->reglas($fichero, $donde, $plan, [
                    'slug' => ['required', 'string'], 'nombre' => ['required', 'string'], 'titulo_documento' => ['required', 'string'],
                    'periodicidad_defecto' => ['required', 'in:'.$this->valores(PeriodicidadSeguimiento::class)],
                    'escalas_en_documento' => ['required', 'in:'.$this->valores(ContenidoEscalasDocumento::class)],
                    'fichas' => ['array'], 'escalas' => ['array'], 'objetivos' => ['array'], 'objetivos.*' => ['string'],
                ]);
                foreach ((array) ($plan['fichas'] ?? []) as $ficha) {
                    if (! isset($fichas[$ficha])) {
                        $this->resultado->error($fichero, $donde, "recomienda la ficha «{$ficha}», que no está en el servicio");
                    }
                }
                foreach ((array) ($plan['escalas'] ?? []) as $escala) {
                    if (! isset($escalas[$escala])) {
                        $this->resultado->error($fichero, $donde, "recomienda la escala «{$escala}», que no está en el servicio");
                    }
                }
            }
        }
    }

    /** Ninguna clave del paquete se llama `password`: las contraseñas no van en un paquete (ni en un mundo). */
    private function sinPassword(PaqueteMunicipal $paquete): void
    {
        foreach (Finder::create()->files()->in($paquete->directorio)->name(['*.yaml', '*.yml']) as $fichero) {
            try {
                $datos = Yaml::parseFile($fichero->getPathname());
            } catch (ParseException) {
                continue;
            }
            foreach ($this->rutasPassword($datos, '') as $ruta) {
                $this->resultado->error($fichero->getRelativePathname(), $ruta, 'ninguna clave puede llamarse password');
            }
        }
        foreach (Finder::create()->files()->in($paquete->directorio)->name('*.csv') as $fichero) {
            $cabecera = strtolower((string) fgets(fopen($fichero->getPathname(), 'r') ?: throw new RuntimeException('No se puede leer '.$fichero)));
            if (preg_match('/(^|[,;"])password([,;"\r\n]|$)/', $cabecera) === 1) {
                $this->resultado->error($fichero->getRelativePathname(), 'cabecera', 'ninguna columna puede llamarse password');
            }
        }
    }

    /** @return list<string> */
    private function rutasPassword(mixed $datos, string $prefijo): array
    {
        if (! is_array($datos)) {
            return [];
        }
        $rutas = [];
        foreach ($datos as $clave => $valor) {
            $ruta = $prefijo === '' ? (string) $clave : $prefijo.'.'.$clave;
            if (is_string($clave) && strtolower($clave) === 'password') {
                $rutas[] = $ruta;
            }
            array_push($rutas, ...$this->rutasPassword($valor, $ruta));
        }

        return $rutas;
    }

    /** @return array<string, mixed>|null null si no existe (aviso, o error si es obligatorio) o no se puede leer (error) */
    private function leerYaml(PaqueteMunicipal $paquete, string $fichero, bool $obligatorio = false): ?array
    {
        if (! $paquete->existe($fichero)) {
            if ($obligatorio) {
                $this->resultado->error($fichero, '', 'falta el fichero');
            } else {
                $this->faltaFichero($fichero);
            }

            return null;
        }
        try {
            return $paquete->yaml($fichero);
        } catch (Throwable $e) {
            $this->resultado->error($fichero, '', 'no se puede leer: '.$e->getMessage());

            return null;
        }
    }

    private function faltaFichero(string $fichero): void
    {
        if (in_array(self::MODULO_DE[$fichero] ?? null, $this->modulos, true)) {
            $this->resultado->aviso($fichero, '', 'el paquete no trae este fichero');
        }
    }

    /**
     * Un CSV del territorio lleva exactamente las columnas del proyecto, separadas por `;`: con otro
     * separador, la cabecera se lee como una sola columna y tampoco casa.
     *
     * @param array<int, array<string, string>> $filas
     * @param list<string> $columnas
     */
    private function columnas(string $fichero, array $filas, array $columnas): void
    {
        $primera = $filas === [] ? null : reset($filas);
        if ($primera !== null && array_keys($primera) !== $columnas) {
            $this->resultado->error($fichero, 'cabecera', 'las columnas tienen que ser '.implode(';', $columnas).' (separadas por «;»)');
        }
    }

    /**
     * Filas numeradas como en el fichero (la cabecera es la fila 1).
     *
     * @return array<int, array<string, string>>
     */
    private function leerCsv(PaqueteMunicipal $paquete, string $fichero, string $separador = ','): array
    {
        if (! $paquete->existe($fichero)) {
            $this->faltaFichero($fichero);

            return [];
        }
        try {
            $filas = $paquete->csv($fichero, $separador);
        } catch (Throwable $e) {
            $this->resultado->error($fichero, '', 'no se puede leer: '.$e->getMessage());

            return [];
        }

        return array_combine(range(2, count($filas) + 1), $filas) ?: [];
    }

    /**
     * @param array<string, mixed>|null $datos
     *
     * @return list<array<string, mixed>>
     */
    private function lista(?array $datos, string $clave, string $fichero): array
    {
        if ($datos === null) {
            return [];
        }
        $lista = $datos[$clave] ?? null;
        if (! is_array($lista) || ! array_is_list($lista)) {
            $this->resultado->error($fichero, $clave, 'tiene que ser una lista');

            return [];
        }

        return array_values(array_filter($lista, function ($fila, $i) use ($fichero, $clave) {
            if (is_array($fila)) {
                return true;
            }
            $this->resultado->error($fichero, "{$clave}[{$i}]", 'tiene que ser un mapa');

            return false;
        }, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, list<string>> $reglas
     * @param array<string, string> $mensajes
     */
    private function reglas(string $fichero, string $donde, array $datos, array $reglas, array $mensajes = []): void
    {
        $validador = Validator::make($datos, $reglas, $mensajes);
        foreach ($validador->errors()->messages() as $campo => $errores) {
            foreach ($errores as $error) {
                $this->resultado->error($fichero, trim($donde.' '.$campo), $error);
            }
        }
    }

    /**
     * @param array<string, mixed> $datos
     * @param list<string> $conocidas
     */
    private function clavesConocidas(string $fichero, string $donde, array $datos, array $conocidas): void
    {
        foreach (array_diff(array_keys($datos), $conocidas) as $clave) {
            $this->resultado->aviso($fichero, $donde, "clave desconocida «{$clave}»: no se carga");
        }
    }

    /** @param array<string, bool> $vistos */
    private function repetido(string $fichero, string $donde, array &$vistos, string $clave): void
    {
        if ($clave === '') {
            return;
        }
        if (isset($vistos[$clave])) {
            $this->resultado->error($fichero, $donde, "«{$clave}» está repetido");
        }
        $vistos[$clave] = true;
    }

    private function donde(string $lista, int $i, mixed $codigo): string
    {
        return $lista.'['.$i.']'.(is_scalar($codigo) ? ' ('.$codigo.')' : '');
    }

    /** @param class-string<BackedEnum> $enum */
    private function valores(string $enum): string
    {
        return implode(',', array_map(fn (BackedEnum $caso) => $caso->value, $enum::cases()));
    }
}
