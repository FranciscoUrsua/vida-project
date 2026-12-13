<?php

namespace Database\Seeders\Ciam;

use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Models\IndicadorCatalogo;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;

/**
 * Paso 4: tipos de plan del CIAM. Todos especializados, de entrada directa, ofrecidos por el tipo
 * de centro CIAM, con las valoraciones del documento por referencia, título «Plan individual de
 * atención — <área>» y rótulo «Valoración y diagnóstico».
 *
 * El `pia` existente (50 planes del mundo «Prueba CIAM») se renombra a «PIA · Área social» y se
 * configura una sola vez, mientras conserve su nombre original (DS-2026-12-13-03, 1). Los objetivos
 * del documento de cada área son objetivos generales con un indicador `conseguido_proceso_no`, y
 * solo se cargan si el tipo aún no tiene ninguno; sin objetivos específicos (ningún documento los
 * vincula a una valoración). La CMGB no se recomienda mientras esté inactiva.
 */
class TiposPlanCiam
{
    public const PIA_SOCIAL = 'pia';

    public const PIA_INFANTIL = 'pia_psicologica_infantil';

    /** Nombre del `pia` antes de esta configuración. */
    private const NOMBRE_ORIGINAL_PIA = 'PIA';

    public function __construct(private readonly TipoCentro $tipoCentro, private readonly InformeConfiguracion $informe) {}

    public function aplicar(): void
    {
        foreach (self::definiciones() as $slug => $definicion) {
            $tipo = $this->tipo($slug, $definicion);
            if ($tipo === null) {
                continue;
            }

            $this->tipoCentro->tiposPlan()->syncWithoutDetaching([$tipo->id]);
            $this->objetivos($tipo, $definicion['objetivos']);
            $this->recomendaciones($tipo, $definicion['fichas'], $definicion['escalas']);
        }
    }

    /**
     * @param array<string, mixed> $definicion
     */
    private function tipo(string $slug, array $definicion): ?TipoPlan
    {
        $datos = [
            'nombre' => $definicion['nombre'],
            'ambito' => 'especializado',
            'es_principal' => false,
            'admite_entrada_directa' => true,
            'descripcion' => $definicion['descripcion'],
            'activo' => true,
            'titulo_documento' => 'Plan individual de atención — '.$definicion['area'],
            'rotulo_diagnostico' => 'Valoración y diagnóstico',
            'valoraciones_en_documento' => ContenidoValoracionesDocumento::Referencia,
            'escalas_en_documento' => $definicion['escalas_en_documento'],
            'periodicidad_defecto' => $definicion['periodicidad'],
        ];

        $existente = TipoPlan::where('slug', $slug)->first();
        if ($existente === null) {
            $tipo = TipoPlan::create(['slug' => $slug] + $datos);
            $this->informe->creado('Tipo de plan', $tipo->nombre);

            return $tipo;
        }

        if ($slug === self::PIA_SOCIAL && $existente->nombre === self::NOMBRE_ORIGINAL_PIA) {
            $existente->update($datos);
            $this->informe->creado('Tipo de plan (renombrado)', $existente->nombre);

            return $existente;
        }

        $this->informe->existente('Tipo de plan', $existente->nombre);

        return null;
    }

    /**
     * @param list<string> $objetivos
     */
    private function objetivos(TipoPlan $tipo, array $objetivos): void
    {
        if ($tipo->objetivosCatalogo()->exists()) {
            return;
        }

        foreach ($objetivos as $i => $texto) {
            $objetivo = ObjetivoCatalogo::create([
                'tipo_plan_id' => $tipo->id,
                'nivel' => 'general',
                'texto' => $texto,
                'activo' => true,
                'orden' => $i + 1,
            ]);
            IndicadorCatalogo::create([
                'objetivo_catalogo_id' => $objetivo->id,
                // El indicador es el propio objetivo, sin el bloque que lo agrupa
                'descripcion' => str_contains($texto, ' — ') ? explode(' — ', $texto, 2)[1] : $texto,
                'tipo_valoracion' => 'conseguido_proceso_no',
            ]);
        }
    }

    /**
     * @param list<string> $fichas Códigos (o el nombre de la ficha de vivienda)
     * @param list<string> $escalas Códigos
     */
    private function recomendaciones(TipoPlan $tipo, array $fichas, array $escalas): void
    {
        if ($tipo->recomendacionesFicha()->exists() || $tipo->recomendacionesEscala()->exists()) {
            return;
        }

        foreach ($fichas as $i => $clave) {
            $ficha = $clave === FichasCiam::VIVIENDA
                ? TipoFicha::where('nombre', $clave)->where('uso', 'valoracion')->first()
                : TipoFicha::where('codigo', $clave)->first();
            if ($ficha === null || ! $ficha->activo) {
                $this->informe->aviso("La ficha «{$clave}» no existe o está inactiva: no se recomienda en «{$tipo->nombre}».");

                continue;
            }
            TipoPlanFichaRecomendada::create(['tipo_plan_id' => $tipo->id, 'tipo_ficha_id' => $ficha->id, 'orden' => $i + 1]);
        }

        foreach ($escalas as $i => $codigo) {
            $escala = TipoEscala::where('codigo', $codigo)->first();
            if ($escala === null || ! $escala->activa) {
                continue;
            }
            TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $tipo->id, 'tipo_escala_id' => $escala->id, 'orden' => $i + 1]);
        }
    }

    /**
     * @return array<string, array{nombre: string, area: string, descripcion: string, periodicidad: PeriodicidadSeguimiento, escalas_en_documento: ContenidoEscalasDocumento, fichas: list<string>, escalas: list<string>, objetivos: list<string>}>
     */
    public static function definiciones(): array
    {
        $semestral = PeriodicidadSeguimiento::Semestral;
        $no = ContenidoEscalasDocumento::No;
        $resultado = ContenidoEscalasDocumento::Resultado;

        return [
            self::PIA_SOCIAL => [
                'nombre' => 'PIA · Área social', 'area' => 'Área social', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Plan individual de atención social a mujeres víctimas de violencia de género.',
                'fichas' => [...FichasCiam::delGrupo('social'), FichasCiam::VIVIENDA], 'escalas' => [],
                'objetivos' => [
                    'Poner en conocimiento los derechos sociales, económicos, laborales y administrativos que le corresponden',
                    'Tramitar o apoyar en la gestión de prestaciones (ayudas económicas, vivienda, empleo…)',
                    'Velar por la seguridad, activando los recursos de emergencia, acogida, protección y seguridad',
                    'Ganar seguridad y confianza en los procesos de toma de decisiones',
                    'Potenciar la independencia económica y habitacional',
                    'Reforzar habilidades sociales y redes de apoyo',
                    'Acompañar procesos de inserción sociolaboral',
                    'Apoyar la reconstrucción de proyectos vitales propios',
                ],
            ],
            'pia_psicologica' => [
                'nombre' => 'PIA · Área psicológica', 'area' => 'Área psicológica', 'periodicidad' => $semestral, 'escalas_en_documento' => $resultado,
                'descripcion' => 'Plan individual de atención psicológica a mujeres víctimas de violencia de género.',
                'fichas' => [...FichasCiam::delGrupo('psicologica'), 'interseccionalidad'], 'escalas' => [EscalasCiam::E_EIIM],
                'objetivos' => self::objetivosPsicologicos(conMaternidad: true),
            ],
            'pia_juridica' => [
                'nombre' => 'PIA · Área jurídica', 'area' => 'Área jurídica', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Plan individual de atención jurídica a mujeres víctimas de violencia de género.',
                'fichas' => FichasCiam::delGrupo('juridica'), 'escalas' => [],
                'objetivos' => [
                    'Mejorar el conocimiento sobre los derechos legales reales',
                    'Favorecer la toma de decisiones libres, informadas y no condicionadas',
                    'Garantizar el acceso a medidas de protección y seguridad jurídica',
                    'Prevenir la revictimización',
                    'Acompañar el proceso judicial de forma continuada',
                    'Defender activamente los derechos de la mujer',
                    'Acompañar jurídicamente situaciones de especial complejidad',
                    'Proteger los derechos relacionados con hijas e hijos',
                ],
            ],
            self::PIA_INFANTIL => [
                'nombre' => 'PIA · Área psicológica infantil', 'area' => 'Área psicológica infantil', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Plan individual de atención psicológica a hijas e hijos menores de mujeres víctimas de violencia de género.',
                'fichas' => FichasCiam::delGrupo('infantil'), 'escalas' => [],
                'objetivos' => self::objetivosInfantiles('Reparar y fortalecer el vínculo materno-filial'),
            ],
            'pia_malestares' => [
                'nombre' => 'PIA · Malestares de género', 'area' => 'Malestares de género', 'periodicidad' => PeriodicidadSeguimiento::Trimestral, 'escalas_en_documento' => $resultado,
                'descripcion' => 'Plan individual de atención a malestares de género.',
                'fichas' => ['malestares_entrevista', 'interseccionalidad'], 'escalas' => [EscalasCiam::E_EIIM, EscalasCiam::CMGB],
                'objetivos' => [
                    'Comprender el malestar desde una perspectiva de género',
                    'Fortalecer la seguridad emocional y subjetiva',
                    'Visibilizar y cuestionar mandatos de género internalizados',
                    'Favorecer la regulación emocional y corporal',
                    'Reforzar recursos, capacidades y autoestima',
                    'Promover el empoderamiento personal y relacional',
                    'Reconectar con el deseo y el proyecto vital propio',
                    'Favorecer redes de apoyo y cuidados compartidos',
                ],
            ],
            'pia_familiares' => [
                'nombre' => 'PIA · Familiares de víctimas', 'area' => 'Familiares de víctimas', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Plan individual de atención psicológica a familiares de víctimas mortales y a hijas e hijos adultos de mujeres víctimas.',
                'fichas' => [...FichasCiam::delGrupo('familiares')], 'escalas' => [],
                'objetivos' => [
                    'Favorecer la elaboración del duelo traumático',
                    'Reducir el impacto del trauma asociado al asesinato',
                    'Restaurar la regulación emocional',
                    'Trabajar la culpa y redistribuir responsabilidades',
                    'Acompañar y legitimar la expresión emocional',
                    'Prevenir la cronificación del sufrimiento psicológico',
                    'Disminuir la sobrecarga del rol cuidador',
                    'Fortalecer recursos personales y redes de apoyo',
                    'Promover espacios de autocuidado y legitimación subjetiva',
                    'Facilitar la integración narrativa de lo ocurrido',
                    ...self::objetivosPsicologicos(conMaternidad: false),
                ],
            ],
            'pia_orfandad' => [
                'nombre' => 'PIA · Menores en orfandad por violencia de género', 'area' => 'Menores en orfandad por violencia de género', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Plan individual de atención psicológica a hijas e hijos menores de mujeres asesinadas por violencia de género.',
                'fichas' => FichasCiam::delGrupo('orfandad'), 'escalas' => [],
                'objetivos' => self::objetivosInfantiles('Reparar y fortalecer los vínculos de apego dañados'),
            ],
            'plan_seguridad' => [
                'nombre' => 'Plan de seguridad', 'area' => 'Plan de seguridad', 'periodicidad' => $semestral, 'escalas_en_documento' => $no,
                'descripcion' => 'Medidas de seguridad acordadas con la mujer para reducir el riesgo de nuevos episodios de violencia.',
                'fichas' => ['plan_seguridad'], 'escalas' => [],
                'objetivos' => [
                    'Medidas de seguridad en el domicilio',
                    'Medidas de seguridad en las comunicaciones',
                    'Medidas de seguridad en los desplazamientos',
                    'Medidas de protección para hijas e hijos',
                    'Apoyo de la red personal y de los recursos',
                ],
            ],
        ];
    }

    /**
     * Objetivos del área psicológica de mujeres; sin el bloque de maternidad para familiares e
     * hijos adultos (paso 4).
     *
     * @return list<string>
     */
    private static function objetivosPsicologicos(bool $conMaternidad): array
    {
        $bloques = [
            'Restablecer la seguridad psicológica' => ['Reducir la sensación de amenaza constante', 'Favorecer la estabilización emocional', 'Disminuir el estado de hiperalerta'],
            'Reconstruir y elaborar la historia traumática' => ['Comprender las reacciones traumáticas', 'Normalizar síntomas', 'Facilitar la integración progresiva de la experiencia traumática'],
            'Reducir la sintomatología emocional asociada' => ['Disminuir la ansiedad y los síntomas depresivos', 'Mejorar la calidad del sueño', 'Reducir somatizaciones'],
            'Reparar el daño en la autoestima y la identidad' => ['Desmontar el discurso culpabilizador', 'Reconstruir una imagen personal positiva', 'Fortalecer el sentimiento de valía personal'],
            'Trabajar la ambivalencia emocional hacia el agresor' => ['Validar emociones contradictorias', 'Favorecer el distanciamiento emocional', 'Romper el vínculo traumático sin forzar decisiones'],
            'Mejorar la regulación emocional' => ['Identificar emociones', 'Dotar de estrategias de afrontamiento', 'Incrementar la sensación de control interno'],
            'Fortalecer la autonomía psíquica' => ['Recuperar la capacidad de decisión', 'Aumentar la autoconfianza', 'Favorecer posiciones activas frente a la vida'],
            'Acompañar el impacto de la violencia en la maternidad' => ['Reducir la culpa materna', 'Reforzar la confianza en el rol', 'Favorecer la reparación del vínculo materno-filial'],
            'Favorecer la reconstrucción del proyecto vital' => ['Recuperar sueños e intereses propios', 'Construir expectativas de futuro realistas', 'Salir del modo supervivencia'],
        ];
        if (! $conMaternidad) {
            unset($bloques['Acompañar el impacto de la violencia en la maternidad']);
        }

        return self::numerar($bloques);
    }

    /**
     * Objetivos del área infantil; el bloque 6 cambia entre el PIA infantil y el de orfandad.
     *
     * @return list<string>
     */
    private static function objetivosInfantiles(string $bloqueVinculo): array
    {
        return self::numerar([
            'Restablecer la seguridad emocional' => ['Reducir la sensación de amenaza constante', 'Favorecer la relajación y la sensación de protección', 'Disminuir el estado de hiperalerta'],
            'Abordar el impacto traumático' => ['Ayudar a comprender las reacciones al trauma', 'Reducir síntomas de estrés postraumático', 'Facilitar la integración progresiva de la experiencia traumática'],
            'Favorecer la expresión emocional saludable' => ['Identificar emociones', 'Validar emociones complejas', 'Ampliar el repertorio expresivo (juego, dibujo, palabra)'],
            'Reducir sentimientos de culpa y responsabilidad' => ['Desmontar creencias erróneas', 'Reposicionar al menor como víctima, no responsable', 'Liberar del rol protector hacia la madre'],
            'Regular conductas y emociones' => ['Mejorar la autorregulación emocional', 'Aumentar la sensación de control interno', 'Reducir conductas desadaptativas'],
            $bloqueVinculo => ['Favorecer vínculos seguros', 'Reducir dinámicas de parentificación', 'Acompañar procesos de reparación relacional'],
            'Favorecer un desarrollo evolutivo sano' => ['Desbloquear regresiones', 'Apoyar la autonomía progresiva', 'Reforzar competencias propias de la edad'],
            'Prevenir la reproducción de la violencia' => ['Trabajar modelos relacionales no violentos', 'Promover habilidades de resolución pacífica de conflictos', 'Fomentar relaciones basadas en el respeto'],
            'Reforzar recursos y resiliencia' => ['Identificar fortalezas', 'Potenciar intereses y capacidades', 'Favorecer experiencias de disfrute y juego seguro'],
        ]);
    }

    /**
     * «1. Bloque — Objetivo», con el bloque al principio del texto.
     *
     * @param array<string, list<string>> $bloques
     *
     * @return list<string>
     */
    private static function numerar(array $bloques): array
    {
        $objetivos = [];
        foreach (array_keys($bloques) as $i => $bloque) {
            foreach ($bloques[$bloque] as $objetivo) {
                $objetivos[] = sprintf('%d. %s — %s', $i + 1, $bloque, $objetivo);
            }
        }

        return $objetivos;
    }
}
