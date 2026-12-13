<?php

namespace Database\Seeders\Ciam;

use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Models\TipoFicha;

/**
 * Paso 3: fichas de valoración, una por bloque del documento original (VIDA aún no tiene
 * encabezados de sección) y, si un bloque pasa de unos 25 campos, partido en varias.
 *
 * Minimización (paso 3.2): en el área social, la salud es un solo campo; nada sobre tratamientos
 * ni tóxicos fuera del área psicológica; datos penales solo como estado del procedimiento; del
 * presunto agresor, la relación y si conviven; el parte de lesiones es un documento de la
 * custodia; sin «resumen de ámbitos problemáticos» ni los checklists no aportados (07, 2.4).
 * La vivienda usa la ficha existente «Situación de vivienda».
 */
class FichasCiam
{
    /** Ficha existente que se reutiliza para la vivienda (no tiene código). */
    public const VIVIENDA = 'Situación de vivienda';

    public function __construct(private readonly TipoCentro $tipoCentro, private readonly InformeConfiguracion $informe) {}

    public function aplicar(): void
    {
        foreach (self::definiciones() as $codigo => [$grupo, $nombre, $descripcion, $campos]) {
            $existente = TipoFicha::where('codigo', $codigo)->first();
            if ($existente !== null) {
                $this->informe->existente('Ficha', $existente->nombre);

                continue;
            }

            $ficha = TipoFicha::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'uso' => 'valoracion',
                'activo' => true,
                'schema' => ['campos' => $campos->lista()],
            ]);
            $this->tipoCentro->tiposFicha()->syncWithoutDetaching([$ficha->id]);
            $this->informe->creado('Ficha', $nombre);
        }

        $vivienda = TipoFicha::where('nombre', self::VIVIENDA)->where('uso', 'valoracion')->first();
        if ($vivienda === null) {
            $this->informe->aviso('No existe la ficha «'.self::VIVIENDA.'»: el CIAM no la ofrecerá.');
        } else {
            $this->tipoCentro->tiposFicha()->syncWithoutDetaching([$vivienda->id]);
        }
    }

    /**
     * Códigos de las fichas de un grupo, en su orden.
     *
     * @return list<string>
     */
    public static function delGrupo(string $grupo): array
    {
        return array_keys(array_filter(self::definiciones(), fn (array $d) => $d[0] === $grupo));
    }

    /**
     * Código => [grupo, nombre, descripción, campos].
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}>
     */
    public static function definiciones(): array
    {
        return self::areaSocial() + self::areaPsicologica() + self::areaInfantil() + self::areaJuridica()
            + self::malestares() + self::hijosAdultos() + self::familiares() + self::orfandad()
            + self::seguridadEInterseccionalidad();
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function areaSocial(): array
    {
        $soloExtranjeras = 'Solo si es extranjera.';

        return [
            'vg_motivo_situacion_administrativa' => ['social', 'Valoración VG · Motivo y situación administrativa',
                'Motivo de consulta y demanda, situación administrativa y salud relevante para la intervención.',
                CamposFicha::nueva()
                    ->texto('motivo_demanda', 'Motivo de consulta y demanda', obligatorio: true)
                    ->select('tiempo_en_espana', 'Tiempo de permanencia en España', ['Menos de 1 año', 'Entre 1 y 2 años', 'Entre 2 y 5 años', 'Más de 5 años'], $soloExtranjeras)
                    ->select('situacion_administrativa', 'Situación administrativa', ['Regular', 'Irregular'], $soloExtranjeras)
                    ->siNo('salud_relevante', '¿Hay problemas de salud relevantes para la intervención?', 'Solo lo que afecte a la intervención social, en pocas palabras. Tratamientos y consumos se valoran en el área psicológica.')],

            'vg_situacion_economica_laboral' => ['social', 'Valoración VG · Situación económica y laboral',
                'Ingresos, prestaciones, pensiones, gestiones en curso y deudas.',
                CamposFicha::nueva()
                    ->siNo('ingresos_trabajo', 'Ingresos por actividad laboral')
                    ->siNo('prestaciones_recibidas', 'Prestaciones recibidas')
                    ->siNo('pension_alimentos', 'Pensión de alimentos')
                    ->siNo('pension_compensatoria', 'Pensión compensatoria')
                    ->siNo('tramitacion_recursos', 'Tramitación o gestión de recursos económicos en curso')
                    ->siNo('deudas', 'Deudas pendientes', 'Hacienda, Seguridad Social, compañías telefónicas…')],

            'vg_historia_relacion_violencia' => ['social', 'Valoración VG · Historia de la relación y tipología de la violencia',
                'Historia de la relación en la que se produce la violencia y tipología. Del presunto agresor solo se recoge la relación y si conviven.',
                CamposFicha::nueva()
                    ->siNo('antecedentes_vitales', 'Antecedentes vitales significativos')
                    ->select('relacion_agresor', 'Relación con el presunto agresor', ['Pareja', 'Expareja', 'Otra relación'])
                    ->booleano('convive_agresor', 'Convive actualmente con el presunto agresor')
                    ->texto('tiempo_relacion', 'Tiempo de relación')
                    ->texto('inicio_violencia', 'Inicio de la violencia', 'Desde cuándo.')
                    ->texto('frecuencia', 'Frecuencia')
                    ->texto('manifestaciones', 'Manifestaciones de la violencia')
                    ->multiple('tipologia', 'Tipología de la violencia', ['Física', 'Psicológica', 'Sexual', 'Económica', 'Vicaria', 'Digital'], true)],

            'vg_red_apoyo_afrontamiento' => ['social', 'Valoración VG · Red de apoyo y afrontamiento',
                'Esfera social, redes de apoyo, barreras para una vida autónoma y afrontamiento.',
                CamposFicha::nueva()
                    ->siNo('autonomia_cotidiana', 'Autonomía en tareas cotidianas, ocio, tiempo libre y transporte', 'Especifique tanto si la tiene como si no.')
                    ->siNo('habilidades_sociales', 'Habilidades sociales y de comunicación', 'Especifique tanto si las tiene como si no.')
                    ->siNo('apoyo_familiar', 'Familiares y amistades de apoyo')
                    ->siNo('grupos_apoyo', 'Grupos de apoyo o asociaciones')
                    ->siNo('aislamiento', 'Situación de aislamiento')
                    ->siNo('servicios_previos', 'Recibe o ha recibido servicios profesionales con motivo de la violencia', 'Jurídicos, apoyo psicológico…')
                    ->siNo('barreras', 'Barreras actuales para una vida autónoma', 'Económicas, culturales, legales, emocionales.')
                    ->texto('afrontamiento', 'Afrontamiento ante situaciones de conflicto')],

            'vg_menores_a_cargo' => ['social', 'Valoración VG · Menores a cargo',
                'Hijas e hijos, experiencia de la violencia, custodia, visitas y escolarización.',
                CamposFicha::nueva()
                    ->siNo('hijos', 'Hijas e hijos de esta u otras relaciones')
                    ->select('experiencia_maltrato', 'Experiencia de maltrato de las hijas e hijos', ['Maltrato directo', 'Testigos de las agresiones a la madre'])
                    ->texto('experiencia_maltrato_detalle', 'Especifique', 'Si es directo: físico, insultos, intimidación…')
                    ->select('custodia', 'Patria potestad y custodia', ['Compartida', 'Exclusiva de la madre', 'Exclusiva del padre', 'Partida o distributiva', 'Por terceros'])
                    ->texto('custodia_terceros', 'Si la custodia es de terceros, de quién', 'Administración, tíos, abuelos…')
                    ->select('visitas', 'Visitas a las hijas e hijos', ['Reguladas', 'Libres', 'En punto de encuentro'])
                    ->texto('centro_escolar', 'Centro de escolarización')
                    ->siNo('problemas_academicos', 'Problemas académicos')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function areaPsicologica(): array
    {
        return [
            'vg_psi_estado_emocional' => ['psicologica', 'Valoración psicológica VG · Estado emocional y sintomatología',
                'Historia de salud mental, consumos y evaluación psicológica básica (se complementa con escalas).',
                self::saludMental(CamposFicha::nueva())
                    ->multiple('emociones', 'Emociones actuales', self::EMOCIONES)
                    ->siNo('cambios_animo', 'Cambios en el estado de ánimo')
                    ->multiple('estres_postraumatico', 'Síntomas de estrés postraumático', ['Flashbacks', 'Hipervigilancia', 'Evitación'])
                    ->multiple('pensamientos', 'Pensamientos habituales', self::pensamientos('hacia sí misma'))
                    ->texto('autoimagen', 'Autoimagen')
                    ->multiple('conductas', 'Conductas', ['Aislamiento social', 'Evitación', 'Impulsividad', 'Conductas de protección'])
                    ->texto('lesiones', 'Lesiones recientes o pasadas', 'El parte de lesiones, si lo hay, va a los documentos de la persona.')
                    ->texto('somatizaciones', 'Somatizaciones')
                    ->texto('sueno_apetito_energia', 'Calidad del sueño, apetito y energía')],

            'vg_psi_historia_personal' => ['psicologica', 'Valoración psicológica VG · Historia personal y factores de protección',
                'Autonomía psíquica y proyecto vital, historia personal y recursos.',
                self::autonomiaPsiquica(CamposFicha::nueva())
                    ->texto('historia_familiar', 'Historia familiar y modelos de relación aprendidos')
                    ->siNo('experiencias_traumaticas', 'Experiencias traumáticas previas')
                    ->siNo('relaciones_anteriores', 'Relaciones anteriores')
                    ->texto('recursos_personales', 'Recursos personales: resiliencia y fortalezas')],

            'vg_psi_maternidad' => ['psicologica', 'Valoración psicológica VG · Impacto en la maternidad',
                'Relación materno-filial y cambios observados en las hijas e hijos.',
                CamposFicha::nueva()
                    ->select('relacion_materno_filial', 'Relación materno-filial', ['Preservada-funcional', 'Tensionada', 'Deteriorada por la violencia', 'Fragilizada por violencia vicaria', 'En proceso de reconstrucción', 'Mediada por intervención institucional'])
                    ->booleano('cambios_hijos', 'Cambios significativos observados recientemente en sus hijas e hijos')
                    ->multiple('cambios_hijos_cuales', 'Qué cambios', ['Regresión evolutiva', 'Alteraciones del sueño', 'Problemas de conducta', 'Aislamiento social', 'Dificultades escolares', 'Somatizaciones', 'Reacciones emocionales intensas relacionadas con la violencia'], true)
                    ->siNo('explicacion_ruptura', 'Si hay ruptura de la pareja, ¿se ha explicado la nueva situación a las hijas e hijos?')
                    ->siNo('necesitan_apoyo', '¿Podrían necesitar apoyo psicológico?', 'Especifique para qué.')
                    ->booleano('derivacion_psicologa_infantil', 'Derivación a psicología infantil')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function areaInfantil(): array
    {
        $prefijo = 'Valoración psicológica infantil VG · ';

        return [
            'vg_infantil_seguridad_trauma' => ['infantil', $prefijo.'Seguridad emocional, trauma y emociones',
                'Seguridad emocional y percepción de riesgo, impacto del trauma y ámbito emocional.',
                CamposFicha::nueva()
                    ->booleano('sensacion_seguridad', 'Sensación subjetiva de seguridad')
                    ->booleano('miedo_agresor', 'Miedo al agresor (explícito o implícito)')
                    ->booleano('hipervigilancia', 'Hipervigilancia')
                    ->booleano('dificultad_relajarse', 'Dificultad para relajarse')
                    ->booleano('alerta_constante', 'Conductas de alerta constante')
                    ->booleano('preocupacion_madre', 'Preocupación excesiva por la madre')
                    ->booleano('estres_postraumatico', 'Síntomas de estrés postraumático')
                    ->multiple('estres_postraumatico_cuales', 'Cuáles', ['Pesadillas', 'Flashbacks', 'Juego traumático repetitivo', 'Evitación'])
                    ->siNo('ansiedad', 'Reacciones de ansiedad')
                    ->siNo('sintomas_depresivos', 'Síntomas depresivos')
                    ->siNo('somatizaciones', 'Somatizaciones')
                    ->siNo('disociacion', 'Disociación')
                    ->siNo('identifica_emociones', 'Capacidad para identificar emociones')
                    ->siNo('expresion_inhibida_desbordada', 'Expresión emocional inhibida o desbordada')
                    ->siNo('confusion_emocional', 'Confusión emocional')
                    ->siNo('dificultad_palabras', 'Dificultad para poner en palabras lo vivido')
                    ->multiple('emociones_dominantes', 'Emociones dominantes', ['Miedo', 'Rabia', 'Culpa', 'Tristeza'])],

            'vg_infantil_conducta_desarrollo' => ['infantil', $prefijo.'Conducta, culpa y desarrollo evolutivo',
                'Ámbito conductual, culpa y responsabilización, y desarrollo evolutivo.',
                self::desarrolloEvolutivo(CamposFicha::nueva()
                    ->multiple('conductas_externalizantes', 'Conductas externalizantes', ['Agresividad', 'Desobediencia', 'Impulsividad'])
                    ->multiple('conductas_internalizantes', 'Conductas internalizantes', ['Aislamiento', 'Inhibición', 'Regresiones'])
                    ->siNo('cambios_tras_violencia', 'Cambios conductuales tras episodios de violencia')
                    ->siNo('hipermaduracion', 'Conductas de control o hipermaduración')
                    ->multiple('culpa', 'Culpa y responsabilización', ['Creencias de haber causado la violencia', 'Sentimiento de responsabilidad por la protección de la madre', 'Autoexigencia excesiva']))
                    ->siNo('impacto_etapa', 'Impacto según edad y etapa evolutiva')],

            'vg_infantil_escuela_relato' => ['infantil', $prefijo.'Escuela, relato y recursos',
                'Ámbito escolar y social, narrativa y significado, y recursos y fortalezas.',
                self::recursosInfantiles(self::escolar(CamposFicha::nueva())
                    ->siNo('relato_violencia', 'Relato de la violencia')
                    ->siNo('distorsiones', 'Distorsiones cognitivas')
                    ->siNo('normalizacion', 'Normalización de la violencia')
                    ->siNo('mitos', 'Mitos sobre el amor, el poder y el miedo')
                    ->siNo('silencios', 'Silencios protectores'))],

            'vg_infantil_relacion_materno_filial' => ['infantil', $prefijo.'Relación materno-filial',
                'Ámbito vincular y relacional: relación con la madre, con el agresor y con iguales.',
                CamposFicha::nueva()
                    ->select('apego', 'Tipo de apego con la madre', ['Seguro', 'Inseguro', 'Desorganizado'])
                    ->siNo('inversion_roles', 'Sobreprotección o inversión de roles')
                    ->multiple('relacion_agresor', 'Relación con el agresor', ['Miedo', 'Confusión', 'Idealización', 'Conflictos de lealtades'])
                    ->siNo('problemas_iguales', 'Problemas en las relaciones con iguales')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function areaJuridica(): array
    {
        return [
            'vg_juridica_penal' => ['juridica', 'Valoración jurídica VG · Situación jurídica penal',
                'Estado del procedimiento penal, sin datos de antecedentes ni del presunto agresor.',
                CamposFicha::nueva()
                    ->select('estado_procedimiento', 'Estado del procedimiento', ['Sin denuncia', 'Denuncia interpuesta', 'Procedimiento en curso', 'Orden de protección vigente', 'Sentencia firme'])
                    ->booleano('juicio_rapido', 'Juicio rápido')
                    ->select('sentido_sentencia', 'Sentido de la sentencia firme', ['Absolutoria', 'Condenatoria'], 'Solo si hay sentencia firme.')
                    ->booleano('incumplimiento_orden', 'Incumplimiento de la orden de protección')],

            'vg_juridica_civil' => ['juridica', 'Valoración jurídica VG · Situación jurídica civil',
                'Separación o divorcio, convenio regulador y medidas civiles (custodia, régimen de visitas, pensiones).',
                CamposFicha::nueva()
                    ->booleano('demanda_separacion', 'Ha interpuesto demanda de separación o divorcio')
                    ->booleano('convenio_regulador', 'Tienen convenio regulador')
                    ->texto('medidas_civiles', 'Medidas civiles', 'Custodia, régimen de visitas, pensiones.')
                    ->siNo('medidas_cumplen', 'Se cumplen las medidas previstas', 'Especifique tanto si se cumplen como si no.')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function malestares(): array
    {
        return [
            'malestares_entrevista' => ['malestares', 'Entrevista de malestares de género',
                'Exploración cualitativa de los bloques activados del cuestionario de malestares. Los valores 3 y 4 indican experiencias frecuentes; los 2 orientan la escucha. No se interpreta mecánicamente, sino en diálogo con el relato de la mujer.',
                CamposFicha::nueva()
                    ->texto('bloque_a', 'A. Mandatos y roles de género', 'Explorar si hay 2 o más ítems con 3 o 4. ¿Desde cuándo sientes esta presión por cuidar, cumplir o estar disponible? ¿Qué ocurre cuando intentas priorizarte? ¿Dónde pesan más? Hipótesis: culpa normativa, autoexigencia internalizada, dificultad de legitimar necesidades.')
                    ->texto('bloque_b', 'B. Silenciamiento y autocensura', 'Explorar si hay 3 o más ítems con 2 relacionados entre sí. ¿En qué situaciones te callas más? ¿Qué temes que pase si lo expresas? ¿Qué precio tiene callar? Foco: asertividad, límites, miedo al conflicto o al rechazo.')
                    ->texto('bloque_c', 'C. Cargas, doble presencia y precariedad', 'Explorar si un ítem nuclear está en 4. ¿Cómo es un día normal? ¿Quién se ocupa de qué y cómo te sientes con ese reparto? ¿Qué emociones predominan cuando sientes que no llegas?')
                    ->texto('bloque_d', 'D. Sexismo cotidiano y microagresiones', 'Explorar si hay 2 o más ítems marcados. ¿Qué situaciones recuerdas como injustas o incómodas? ¿Las interpretas como algo personal o estructural? ¿Qué haces para protegerte y te funciona?')
                    ->texto('bloque_e', 'E. Impacto en el bienestar emocional', 'Explorar siempre. ¿Qué es lo que más te limita ahora? ¿Sientes que el cansancio, la preocupación o la culpa tienen sentido con lo que vives? Diferenciar: malestar contextual, sintomatología ansiosa o depresiva, agotamiento de cuidados.')
                    ->texto('bloques_f_i', 'F a I. Bloques interseccionales', 'Solo los bloques con algún ítem en 3 o 4. ¿Cómo se suman estas experiencias a tu malestar? ¿Sientes que necesitas estar más alerta o justificarte más que otras personas? ¿Qué estrategias de resistencia has desarrollado?')
                    ->texto('recursos_agencia', 'Recursos, agencia y soportes', '¿Qué te ha ayudado a sostenerte? ¿Con quién o dónde te sientes más tú misma? ¿Qué pequeños cambios desearías?')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function hijosAdultos(): array
    {
        $prefijo = 'Valoración psicológica de hijas e hijos adultos de víctimas · ';

        return [
            'vg_hijos_adultos_salud_mental' => ['familiares', $prefijo.'Motivo, salud mental y estado emocional',
                'Hijas e hijos adultos de mujeres víctimas de violencia de género: motivo, salud mental y evaluación psicológica básica.',
                self::saludMental(CamposFicha::nueva()
                    ->texto('motivo_demanda', 'Motivo de consulta y demanda', obligatorio: true)
                    ->select('tiempo_en_espana', 'Tiempo de permanencia en España', ['Menos de 1 año', 'Entre 1 y 2 años', 'Entre 2 y 5 años', 'Más de 5 años'], 'Solo si es extranjera o extranjero.')
                    ->select('situacion_administrativa', 'Situación administrativa', ['Regular', 'Irregular'], 'Solo si es extranjera o extranjero.'))
                    ->multiple('emociones', 'Emociones actuales', self::EMOCIONES)
                    ->siNo('cambios_animo', 'Cambios en el estado de ánimo')
                    ->multiple('estres_postraumatico', 'Síntomas de estrés postraumático', ['Flashbacks', 'Hipervigilancia', 'Evitación'])
                    ->multiple('pensamientos', 'Pensamientos habituales', self::pensamientos('hacia sí misma o sí mismo'))
                    ->texto('autoimagen', 'Autoimagen')
                    ->multiple('conductas', 'Conductas', ['Aislamiento social', 'Evitación', 'Impulsividad', 'Conductas de protección'])
                    ->texto('somatizaciones', 'Somatizaciones')
                    ->texto('sueno_apetito_energia', 'Calidad del sueño, apetito y energía')],

            'vg_hijos_adultos_historia_red' => ['familiares', $prefijo.'Autonomía, historia personal y red de apoyo',
                'Autonomía psíquica y proyecto vital, historia personal y redes de apoyo.',
                self::autonomiaPsiquica(CamposFicha::nueva())
                    ->texto('historia_familiar', 'Historia familiar y modelos de relación aprendidos')
                    ->siNo('experiencias_traumaticas', 'Experiencias traumáticas previas')
                    ->siNo('repercusion_pareja', 'Repercusión en sus relaciones de pareja', 'Si procede.')
                    ->texto('recursos_personales', 'Recursos personales: resiliencia y fortalezas')
                    ->texto('afrontamiento', 'Afrontamiento ante situaciones de conflicto')
                    ->siNo('apoyo_familiar', 'Familiares y amistades de apoyo')
                    ->siNo('grupos_apoyo', 'Grupos de apoyo o asociaciones')
                    ->siNo('aislamiento', 'Situación de aislamiento')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function familiares(): array
    {
        $prefijo = 'Valoración psicológica de familiares de víctimas mortales · ';
        $nivel = ['Baja', 'Media', 'Alta'];

        return [
            'vg_familiares_duelo' => ['familiares', $prefijo.'Contexto, exposición y duelo',
                'Parentesco, cambios vitales, exposición al hecho traumático y duelo.',
                CamposFicha::nueva()
                    ->select('parentesco', 'Parentesco con la mujer asesinada', ['Madre', 'Padre', 'Hermana', 'Hermano', 'Abuela o abuelo', 'Otro'])
                    ->select('rol_menores', 'Rol actual con menores', ['Cuidador/a principal', 'Cuidador/a secundario/a', 'Apoyo ocasional', 'Ninguno'], 'Si procede.')
                    ->select('cambios_vitales', 'Cambios vitales significativos tras el asesinato', ['Ninguno', '1', '2', '3 o más'])
                    ->select('afectacion_funcional', 'Afectación funcional global', ['Leve', 'Moderada', 'Grave'])
                    ->texto('cambios_cotidianos', 'Cambios percibidos en su vida cotidiana')
                    ->texto('antes_despues', 'Vivencia subjetiva del antes y el después')
                    ->select('forma_conocimiento', 'Forma en que conoció el asesinato', ['Por terceros', 'Por las autoridades', 'Presencia posterior'])
                    ->select('conocimiento_detalles', 'Conocimiento de los detalles', ['No', 'Parcial', 'Extenso'])
                    ->booleano('violencia_previa_conocida', 'Conocía la violencia previa')
                    ->texto('relato_momento', 'Relato del momento en que se entera')
                    ->texto('recuerdos_persistentes', 'Imágenes, recuerdos o escenas que persisten')
                    ->select('tristeza', 'Tristeza persistente', CamposFicha::INTENSIDAD)
                    ->select('negacion', 'Negación o incredulidad', CamposFicha::INTENSIDAD)
                    ->select('rabia_duelo', 'Rabia o ira', CamposFicha::INTENSIDAD)
                    ->select('culpa_duelo', 'Culpa', CamposFicha::INTENSIDAD)
                    ->select('bloqueo', 'Bloqueo emocional o vacío', CamposFicha::INTENSIDAD)
                    ->select('tipo_duelo', 'Tipo de duelo (orientativo)', ['En curso', 'Bloqueado', 'Complicado'])
                    ->texto('forma_hablar', 'Forma de hablar de la mujer asesinada')
                    ->texto('significado_perdida', 'Significado personal de la pérdida')],

            'vg_familiares_sintomatologia' => ['familiares', $prefijo.'Sintomatología, regulación emocional y culpa',
                'Sintomatología traumática, regulación emocional, culpa, responsabilidad y rabia.',
                CamposFicha::nueva()
                    ->select('insomnio', 'Insomnio', CamposFicha::FRECUENCIA)
                    ->select('pesadillas', 'Pesadillas', CamposFicha::FRECUENCIA)
                    ->select('hipervigilancia', 'Hipervigilancia', CamposFicha::FRECUENCIA)
                    ->select('evitacion', 'Evitación', CamposFicha::FRECUENCIA)
                    ->select('reexperimentacion', 'Reexperimentación', CamposFicha::FRECUENCIA)
                    ->select('irritabilidad', 'Irritabilidad', CamposFicha::FRECUENCIA)
                    ->siNo('ansiedad', 'Reacciones de ansiedad')
                    ->siNo('sintomas_depresivos', 'Síntomas depresivos')
                    ->booleano('ideacion_suicida', 'Ideación suicida')
                    ->texto('vivencia_malestar', 'Vivencia subjetiva del malestar')
                    ->texto('estrategias_afrontamiento', 'Estrategias actuales de afrontamiento')
                    ->select('identificacion_emocional', 'Identificación emocional', ['Baja', 'Media', 'Adecuada'])
                    ->select('expresion_emocional', 'Expresión emocional', ['Inhibida', 'Oscilante', 'Desbordada'])
                    ->select('autorregulacion', 'Capacidad de autorregulación', ['Limitada', 'Media', 'Adecuada'])
                    ->texto('gestion_emocional', 'Forma predominante de gestión emocional')
                    ->texto('somatizacion', 'Somatización o síntomas físicos')
                    ->select('culpa_percibida', 'Culpa percibida', ['No', 'Leve', 'Moderada', 'Alta'])
                    ->select('rabia', 'Rabia', ['Inhibida', 'Contenida', 'Expresada'])
                    ->texto('autorreproche', 'Narrativas de autorreproche o responsabilidad')
                    ->texto('posicion_agresor', 'Posición subjetiva frente al agresor')],

            'vg_familiares_red_recursos' => ['familiares', $prefijo.'Función cuidadora, red de apoyo y recursos',
                'Función cuidadora y sobrecarga, red de apoyo, recursos personales y valoración para la intervención grupal.',
                CamposFicha::nueva()
                    ->select('cuidado_menores', 'Responsabilidad diaria de cuidado de menores', ['No', 'Parcial', 'Principal'])
                    ->select('sobrecarga', 'Sobrecarga percibida', $nivel)
                    ->select('autocuidado', 'Autocuidado actual', ['Nulo', 'Escaso', 'Adecuado'])
                    ->texto('vivencia_rol', 'Vivencia del rol cuidador')
                    ->texto('dificultades_menores', 'Dificultades con los menores')
                    ->select('apoyos', 'Apoyos significativos reales', ['Ninguno', '1 o 2', 'Más de 2'])
                    ->select('aislamiento', 'Aislamiento social', $nivel)
                    ->booleano('recursos_institucionales', 'Usa recursos institucionales')
                    ->texto('vivencia_apoyo', 'Vivencia del apoyo o de su falta')
                    ->texto('revictimizacion', 'Experiencias de revictimización')
                    ->select('capacidad_reflexiva', 'Capacidad reflexiva', $nivel)
                    ->select('motivacion', 'Motivación para la intervención', $nivel)
                    ->select('adherencia', 'Adherencia previsible', $nivel)
                    ->texto('recursos_personales', 'Recursos personales identificados')
                    ->texto('sentido_memoria', 'Elementos de sentido, valores o memoria')
                    ->booleano('estabilidad_minima', 'Estabilidad emocional mínima para un grupo', 'Si procede valorar la intervención grupal.')
                    ->select('capacidad_escucha', 'Capacidad de escucha', $nivel)
                    ->texto('inclusion_grupo', 'Observaciones sobre la inclusión en un grupo')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function orfandad(): array
    {
        $prefijo = 'Valoración de menores en orfandad por violencia de género · ';

        return [
            'vg_orfandad_contexto_duelo' => ['orfandad', $prefijo.'Contexto, exposición y duelo',
                'Datos de contexto, cambios desde el asesinato, exposición al hecho violento y duelo.',
                CamposFicha::nueva()
                    ->select('escolarizacion', 'Escolarización actual', ['Educación infantil', 'Primaria', 'Secundaria', 'FP', 'No escolarizado'])
                    ->select('cuidadora_principal', 'Persona cuidadora principal', ['Abuela o abuelo', 'Otro familiar', 'Acogimiento', 'Otra'])
                    ->select('tiempo_transcurrido', 'Tiempo transcurrido desde el asesinato', ['Menos de 6 meses', 'Entre 6 y 12 meses', 'Más de 12 meses'])
                    ->select('cambios_significativos', 'Cambios significativos desde el asesinato', ['Ninguno', '1', '2', '3 o más'])
                    ->numero('cambios_domicilio', 'Cambios de domicilio', 'Número; 0 si no ha cambiado.')
                    ->booleano('cambio_centro_escolar', 'Cambio de centro escolar')
                    ->texto('cambios_cotidianos', 'Cambios percibidos en su vida cotidiana')
                    ->texto('vivencia_cambios', 'Vivencia subjetiva de los cambios (según la edad)')
                    ->select('nivel_exposicion', 'Nivel de exposición', ['0. No conocimiento', '1. Conocimiento indirecto', '2. Presenció las consecuencias', '3. Testigo directo'])
                    ->select('conocimiento_actual', 'Conocimiento actual de lo ocurrido', ['Confuso', 'Parcial', 'Ajustado a la realidad'])
                    ->booleano('conocia_violencia', 'Conocía la violencia hacia la madre')
                    ->texto('relato_espontaneo', 'Relato espontáneo sobre lo ocurrido', 'Nivel de detalle, carga emocional, silencios, desorganización del relato…')
                    ->select('tristeza', 'Tristeza persistente', CamposFicha::INTENSIDAD)
                    ->select('negacion', 'Negación o incredulidad', CamposFicha::INTENSIDAD)
                    ->select('culpa_duelo', 'Culpa', CamposFicha::INTENSIDAD)
                    ->select('rabia', 'Rabia', CamposFicha::INTENSIDAD)
                    ->select('bloqueo', 'Bloqueo emocional', CamposFicha::INTENSIDAD)
                    ->select('estado_duelo', 'Estado del duelo (orientativo)', ['No iniciado', 'En curso', 'Bloqueado o complicado'])
                    ->texto('forma_hablar_madre', 'Forma de hablar de la madre')
                    ->texto('significado_muerte', 'Significado que atribuye a la muerte')
                    ->texto('fantasias_regreso', 'Fantasías de regreso o permanencia')],

            'vg_orfandad_sintomas_emociones' => ['orfandad', $prefijo.'Sintomatología, emociones y culpa',
                'Sintomatología traumática, ámbito emocional y culpa.',
                CamposFicha::nueva()
                    ->select('pesadillas', 'Pesadillas', CamposFicha::FRECUENCIA)
                    ->select('recuerdos_intrusivos', 'Recuerdos intrusivos', CamposFicha::FRECUENCIA)
                    ->select('hipervigilancia', 'Hipervigilancia', CamposFicha::FRECUENCIA)
                    ->select('evitacion', 'Evitación', CamposFicha::FRECUENCIA)
                    ->select('disociacion', 'Disociación o desconexión', CamposFicha::FRECUENCIA)
                    ->siNo('ansiedad', 'Reacciones de ansiedad')
                    ->siNo('sintomas_depresivos', 'Síntomas depresivos')
                    ->booleano('ideacion_suicida', 'Ideación suicida')
                    ->siNo('somatizaciones', 'Somatizaciones')
                    ->texto('miedos', 'Miedos actuales')
                    ->texto('manifestaciones', 'Manifestaciones traumáticas observadas', 'En el juego, el dibujo o la conducta.')
                    ->select('identificacion_emocional', 'Identificación emocional', ['Baja', 'Media', 'Adecuada'])
                    ->select('expresion_emocional', 'Expresión emocional', ['Inhibida', 'Oscilante', 'Desbordada'])
                    ->select('autorregulacion', 'Capacidad de autorregulación', ['Limitada', 'Media', 'Adecuada'])
                    ->texto('expresion_malestar', 'Formas habituales de expresar el malestar')
                    ->texto('emociones_intensas', 'Reacciones ante emociones intensas')
                    ->select('ideas_culpa', 'Ideas de culpa', ['No', 'Leve', 'Moderada', 'Alta'])
                    ->texto('narrativas_responsabilidad', 'Narrativas de responsabilidad', '«Si yo…», «por mi culpa…»')
                    ->texto('fantasias_control', 'Fantasías de control o reparación')],

            'vg_orfandad_desarrollo_vinculos' => ['orfandad', $prefijo.'Desarrollo, vínculos y vida cotidiana',
                'Desarrollo evolutivo, vínculo con la madre y con el agresor, y funcionamiento cotidiano.',
                self::desarrolloEvolutivo(CamposFicha::nueva())
                    ->select('vinculo_materno', 'Calidad del vínculo materno previo', ['Buena', 'Ambivalente', 'Conflictiva'])
                    ->select('vinculo_cuidador', 'Vínculo con la persona cuidadora actual', ['Adecuado', 'Inestable', 'Dificultoso'])
                    ->booleano('idealizacion_madre', 'Idealización extrema de la madre')
                    ->select('contacto_agresor', 'Contacto actual con el agresor', ['Frecuente', 'Escaso', 'Nulo'], 'Si está vivo.')
                    ->multiple('relacion_agresor', 'Relación con el agresor', ['Miedo', 'Confusión', 'Idealización', 'Conflictos de lealtades'])
                    ->texto('recuerdos_madre', 'Recuerdos significativos de la relación con la madre')
                    ->texto('cambios_vinculos', 'Cambios en los vínculos tras el asesinato')
                    ->select('cambios_sueno', 'Cambios en el sueño', ['Ninguno', 'Leve', 'Moderado', 'Grave'])
                    ->select('cambios_alimentacion', 'Cambios en la alimentación', ['Ninguno', 'Leve', 'Moderado', 'Grave'])
                    ->select('cambios_conducta', 'Cambios en la conducta', ['Ninguno', 'Leve', 'Moderado', 'Grave'])
                    ->texto('dia_a_dia', 'Relato del día a día')
                    ->texto('actividades_perdidas', 'Actividades evitadas o perdidas')],

            'vg_orfandad_escuela_recursos' => ['orfandad', $prefijo.'Escuela, familia, procedimientos y recursos',
                'Ámbito escolar y social, ámbito familiar, impacto de los procedimientos judiciales y recursos.',
                self::escolar(CamposFicha::nueva())
                    ->select('figuras_apoyo', 'Figuras de apoyo', ['Ninguna', '1', '2 o más'])
                    ->select('sensacion_proteccion', 'Sensación de protección', ['Baja', 'Media', 'Alta'])
                    ->texto('vivencia_apoyo', 'Vivencia del apoyo recibido')
                    ->texto('incomprension', 'Experiencias de incomprensión o sobreprotección')
                    ->siNo('procedimientos_abiertos', 'Procedimientos judiciales abiertos', 'Cómo los está viviendo.')
                    ->siNo('declaraciones', 'Declaraciones, juicios, medios', 'Cómo los está viviendo.')
                    ->siNo('revictimizacion', 'Revictimización institucional', 'Cómo la está viviendo.')
                    ->texto('vinculos_seguros', 'Vínculos afectivos seguros')
                    ->texto('recursos_personales', 'Recursos personales')
                    ->booleano('capacidad_disfrute', 'Capacidad de disfrute')
                    ->texto('estrategias_afrontamiento', 'Estrategias propias de afrontamiento')],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: CamposFicha}> */
    private static function seguridadEInterseccionalidad(): array
    {
        return [
            'plan_seguridad' => ['seguridad', 'Plan de seguridad',
                'Solo lo acordado con la mujer. Las observaciones internas del equipo van en un apunte, no aquí.',
                CamposFicha::nueva()
                    ->multiple('situaciones_riesgo', 'Situaciones de mayor riesgo identificadas', ['Domicilio', 'Espacios públicos', 'Trabajo', 'Comunicaciones', 'Hijas e hijos'], true)
                    ->texto('situaciones_riesgo_detalle', 'Detalle de las situaciones de riesgo')
                    ->texto('medidas_acordadas', 'Medidas de seguridad acordadas', '¿Qué hará si el riesgo aumenta?', true)
                    ->texto('personas_apoyo', 'Personas y recursos de apoyo')
                    ->texto('medidas_hijos', 'Medidas específicas para hijas e hijos')
                    ->texto('recursos_activados', 'Recursos institucionales activados', 'Seguimiento, coordinación, derivaciones, acompañamiento.')
                    ->texto('telefonos_clave', 'Teléfonos clave')],

            'interseccionalidad' => ['interseccionalidad', 'Interseccionalidad',
                'Factores estructurales que contextualizan la escala de empoderamiento. No puntúan: se leen junto a ella.',
                CamposFicha::nueva()
                    ->siNoPrefiere('discriminacion', 'He experimentado discriminación por uno o varios motivos (origen, edad, género, orientación, discapacidad, nivel económico, otros)')
                    ->siNoPrefiere('situacion_administrativa', 'Mi situación administrativa actual limita el acceso a derechos o recursos')
                    ->siNoPrefiere('cuidados', 'Mis responsabilidades de cuidados afectan a mi autonomía personal o laboral')
                    ->siNoPrefiere('barreras_linguisticas', 'He tenido barreras lingüísticas o culturales para acceder a servicios')
                    ->siNoPrefiere('salud_diversidad', 'Mi estado de salud o diversidad funcional condiciona mi día a día')
                    ->siNoPrefiere('factores_combinados', 'Considero que varios factores se combinan para generar desigualdad en mi vida')],
        ];
    }

    private const EMOCIONES = ['Tristeza', 'Miedo', 'Culpa', 'Vergüenza', 'Rabia', 'Sentimiento de inutilidad o poca valía', 'Nerviosismo constante', 'Frustración y desesperación'];

    /** @return list<string> */
    private static function pensamientos(string $haciaSi): array
    {
        return ['Creencias de culpa', 'Indefensión', 'Expectativas negativas de futuro (bloqueo, desesperanza…)', 'Normalización de la violencia',
            'Creencias distorsionadas sobre el amor y la pareja', 'Atribuciones de responsabilidad '.$haciaSi, 'Ideación suicida o autolesiva'];
    }

    private static function saludMental(CamposFicha $campos): CamposFicha
    {
        return $campos
            ->siNo('historia_psiquiatrica', 'Historia psiquiátrica o psicológica')
            ->siNo('sintomatologia_actual', 'Sintomatología actual')
            ->siNo('tratamiento_psicofarmacologico', 'Tratamiento psicofarmacológico actual')
            ->siNo('tratamientos_psicologicos', 'Tratamientos psicológicos anteriores o actuales')
            ->siNo('consumo_toxicos', 'Consumo de tóxicos', 'Alcohol, fármacos, drogas; también el uso funcional (para dormir, para calmarse…).');
    }

    private static function autonomiaPsiquica(CamposFicha $campos): CamposFicha
    {
        return $campos
            ->siNo('futuro_propio', 'Capacidad de imaginar un futuro propio')
            ->siNo('decisiones_autonomas', 'Toma de decisiones autónomas')
            ->siNo('motivacion_cambio', 'Motivación para el cambio')
            ->siNo('bloqueo_vital', 'Bloqueo vital')
            ->siNo('expectativas_recuperacion', 'Expectativas realistas de recuperación');
    }

    private static function desarrolloEvolutivo(CamposFicha $campos): CamposFicha
    {
        return $campos
            ->siNo('hitos_evolutivos', 'Alteraciones en hitos evolutivos')
            ->siNo('regresiones', 'Regresiones')
            ->siNo('bloqueos_emocionales', 'Bloqueos en el desarrollo emocional')
            ->siNo('autonomia_progresiva', 'Dificultades de autonomía progresiva');
    }

    private static function escolar(CamposFicha $campos): CamposFicha
    {
        return $campos
            ->siNo('dificultades_academicas', 'Dificultades académicas')
            ->siNo('atencion_concentracion', 'Problemas de atención y concentración')
            ->siNo('conductas_escolares', 'Conductas problemáticas en el entorno escolar')
            ->siNo('relaciones_iguales', 'Dificultades en las relaciones con iguales')
            ->siNo('acoso_retraimiento', 'Señales de acoso o retraimiento');
    }

    private static function recursosInfantiles(CamposFicha $campos): CamposFicha
    {
        return $campos
            ->texto('capacidades_resilientes', 'Capacidades resilientes')
            ->texto('vinculos_protectores', 'Vínculos protectores')
            ->texto('intereses', 'Intereses personales')
            ->booleano('capacidad_disfrute', 'Capacidad de disfrute')
            ->texto('estrategias_afrontamiento', 'Estrategias propias de afrontamiento');
    }
}
