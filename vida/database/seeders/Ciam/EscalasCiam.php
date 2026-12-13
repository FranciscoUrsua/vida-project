<?php

namespace Database\Seeders\Ciam;

use Modules\Escalas\Models\TipoEscala;

/**
 * Paso 2: escalas de empoderamiento (E-EIIM, activa) y de malestares de género (CMGB-Interseccional,
 * inactiva: su módulo G tiene que poder marcarse «no aplica» y VIDA aún no admite secciones
 * opcionales). La RVD-BCN no se siembra (respuestas sin puntuación y licencia sin confirmar).
 *
 * Los seis ítems de interseccionalidad de la E-EIIM no puntúan: van en la ficha «Interseccionalidad».
 */
class EscalasCiam
{
    public const E_EIIM = 'e_eiim';

    public const CMGB = 'cmgb_interseccional';

    public function __construct(private readonly InformeConfiguracion $informe) {}

    public function aplicar(): void
    {
        foreach ([self::E_EIIM => self::eEiim(), self::CMGB => self::cmgb()] as $codigo => $datos) {
            $existente = TipoEscala::where('codigo', $codigo)->first();
            if ($existente !== null) {
                $this->informe->existente('Escala', $existente->nombre);

                continue;
            }

            TipoEscala::create(['codigo' => $codigo] + $datos);
            $this->informe->creado('Escala', $datos['nombre']);
        }
    }

    /**
     * @return array<model-property<TipoEscala>, mixed>
     */
    public static function eEiim(): array
    {
        $ejes = [
            'eje_a' => ['A. Agencia personal / Autoestima', 'Autoconcepto, capacidad de decisión y percepción de dignidad y legitimidad personal.', [
                'Control sobre decisiones de mi vida',
                'Confío en mi capacidad para afrontar dificultades',
                'Reconozco mis fortalezas',
                'Puedo proponer cambios en mi vida',
                'Merezco una vida digna y sin violencia',
            ]],
            'eje_b' => ['B. Bienestar físico / Autocuidado', 'Conexión cuerpo–emoción, acceso a recursos de salud y permiso para el autocuidado.', [
                'Escucho las señales de mi cuerpo',
                'Tengo información para cuidar mi salud',
                'Tengo energía para mis actividades',
                'Sé a qué recursos sanitarios acudir',
                'Me permito descansar sin culpa',
            ]],
            'eje_c' => ['C. Empoderamiento emocional / relacional', 'Identificación emocional, capacidad de expresión, límites, redes y relaciones seguras.', [
                'Identifico mis emociones',
                'Expreso lo que siento sin miedo',
                'Reconozco relaciones no sanas',
                'Pongo límites cuando lo necesito',
                'Tengo alguien a quien pedir apoyo',
                'Me siento escuchada y respetada',
            ]],
            'eje_d' => ['D. Empoderamiento jurídico / social', 'Conocimiento de derechos, capacidad de agencia institucional y confianza en el sistema.', [
                'Conozco mis derechos como mujer',
                'Sé a qué recurso legal acudir',
                'Me siento capaz de reclamar mis derechos',
                'Confío en el apoyo institucional',
            ]],
            'eje_e' => ['E. Empoderamiento digital', 'Autonomía tecnológica, acceso a información y seguridad digital.', [
                'Uso con seguridad tecnologías digitales',
                'Busco información útil en internet',
                'Realizo trámites digitales',
                'Protejo mi privacidad online',
            ]],
            'eje_f' => ['F. Empoderamiento laboral / económico', 'Identificación de capacidades, preparación para el empleo y autonomía económica.', [
                'Identifico mis habilidades laborales',
                'Me siento preparada para buscar empleo',
                'Conozco recursos laborales o formativos',
                // Errata del original corregida («economica»)
                'Manejo de manera adecuada mi economía',
            ]],
        ];

        $opciones = [
            ['valor' => 1, 'etiqueta' => 'Nada de acuerdo'],
            ['valor' => 2, 'etiqueta' => 'Un poco de acuerdo'],
            ['valor' => 3, 'etiqueta' => 'De acuerdo'],
            ['valor' => 4, 'etiqueta' => 'Bastante de acuerdo'],
            ['valor' => 5, 'etiqueta' => 'Totalmente de acuerdo'],
        ];
        $niveles = [
            ['desde' => 0, 'hasta' => 40, 'etiqueta' => 'Bajo', 'codigo' => 'bajo', 'tono' => 'alerta'],
            ['desde' => 41, 'hasta' => 70, 'etiqueta' => 'Medio', 'codigo' => 'medio', 'tono' => 'atencion'],
            ['desde' => 71, 'hasta' => 100, 'etiqueta' => 'Alto', 'codigo' => 'alto', 'tono' => 'favorable'],
        ];

        return [
            'nombre' => 'Escala de empoderamiento integral e interseccional (E-EIIM)',
            'descripcion' => 'Mide el empoderamiento de la mujer en seis ejes (agencia, autocuidado, emocional, jurídico, digital y laboral). Se lee por eje, nunca por el total.',
            'instrucciones_aplicacion' => 'La mujer valora cada afirmación de 1 (nada de acuerdo) a 5 (totalmente de acuerdo). Se aplica al inicio y al final de la intervención para acompañar el proceso, no para clasificar: no es un criterio de acceso ni de exclusión, ni sirve para comparar a unas mujeres con otras.',
            'confirmar_instrucciones' => false,
            'fuente' => 'CIAM, Ayuntamiento de Madrid. Escala E-EIIM y su manual de interpretación (documentos internos).',
            'contextos' => ['violencia_genero'],
            'activa' => true,
            'schema' => ['secciones' => self::secciones($ejes, $opciones, 'eeiim')],
            'rangos_interpretacion' => [
                'rangos' => [],
                'por_seccion' => array_map(fn () => ['modo' => 'porcentaje', 'rangos' => $niveles], $ejes),
                'nota_interpretacion' => 'Cada eje se lee en porcentaje sobre su máximo: bajo, intervención prioritaria; medio, acompañamiento; alto, fortaleza. Se interpreta siempre a la luz de la ficha de interseccionalidad: una puntuación baja no es falta de esfuerzo, puede ser una barrera estructural. No se prioriza el total.',
            ],
        ];
    }

    /**
     * @return array<model-property<TipoEscala>, mixed>
     */
    public static function cmgb(): array
    {
        $modulos = [
            'modulo_a' => ['A. Mandatos y roles de género', 'Malestar estructural de género. Puntuaciones altas orientan a trabajo grupal y comunitario, no a derivación psicológica.', [
                'Siento presión para anteponer el bienestar de otras personas al mío.',
                'Me preocupo por «quedar bien» incluso cuando me perjudica.',
                'Me siento culpable si digo «no» a peticiones de cuidado o apoyo.',
                'Creo que se espera que yo lleve el peso del cuidado doméstico/familiar.',
                'Me cuesta priorizar metas propias sin justificarme ante los demás.',
                'Siento que debo ser «fuerte» y no mostrar cansancio o tristeza.',
                'Me juzgo con dureza si no cumplo lo que creo que «debería» hacer.',
                'Pienso que mis necesidades son menos importantes que las de mi entorno.',
            ]],
            'modulo_b' => ['B. Silenciamiento y autocensura', 'Indicador de silenciamiento emocional. Muy alto: valorar atención psicológica individual.', [
                'Evito expresar lo que siento para no causar conflictos.',
                'Me callo cuando mis opiniones chocan con las de personas cercanas.',
                'Me cuesta identificar lo que yo quiero si otras personas piensan distinto.',
                'A veces aparento estar bien cuando por dentro estoy mal.',
                'Me responsabilizo de las emociones de los demás.',
                'Si mis necesidades chocan con las de mi pareja/familia, suelo ceder.',
                'Procuro no «dar problemas» aunque algo me haga daño.',
                'Me juzgo según cómo creo que me ven los demás.',
            ]],
            'modulo_c' => ['C. Cargas, doble presencia y precariedad', 'Malestar estructural de género.', [
                'La carga de tareas (hogar/cuidados) me desborda con frecuencia.',
                'Siento «doble jornada»: trabajo (remunerado o no) + responsabilidades en casa.',
                'La falta de tiempo propio afecta a mi descanso y ánimo.',
                'La inseguridad económica o laboral aumenta mi preocupación diaria.',
                'Me resulta difícil pedir y obtener corresponsabilidad en mi entorno.',
                'Siento que no llego a todo y eso me genera tensión o culpa.',
            ]],
            'modulo_d' => ['D. Sexismo cotidiano y microagresiones', 'Malestar estructural de género.', [
                'He sentido que mis opiniones eran menos valoradas por ser mujer.',
                'He recibido comentarios o «bromas» sobre mi aspecto o forma de ser que me incomodaron.',
                'He percibido que se esperaba de mí que fuese «agradable» o «sumisa».',
                'He notado trato desigual en el trabajo/estudios/servicios por ser mujer.',
                'He evitado espacios o personas para no sentirme juzgada o sexualizada.',
                'He sentido que mis logros se atribuían a otras personas o a la «suerte».',
            ]],
            'modulo_e' => ['E. Impacto en el bienestar emocional', 'Clave para decidir: si es alto o muy alto, intervención individual aunque los demás módulos sean sociales.', [
                'Cansancio o agotamiento que no mejora con el descanso.',
                'Preocupación persistente que te cuesta controlar.',
                'Dificultad para dormir o para mantener un sueño reparador.',
                'Desánimo o falta de interés por actividades que antes te motivaban.',
                'Irritabilidad o tensión corporal.',
                'Sensación de culpa o de no estar «a la altura».',
            ]],
            'modulo_f' => ['F. Racismo, xenofobia y antigitanismo', 'Malestar interseccional: discriminación estructural, no deterioro emocional. Respuesta institucional y comunitaria.', [
                'He sentido que me trataban con menos respeto por mi color de piel, origen o acento.',
                'He notado que otras personas hacen suposiciones sobre mí por mi origen cultural o racial.',
                'Me he sentido observada o cuestionada en espacios públicos o instituciones.',
                'He recibido comentarios o «bromas» sobre mi procedencia o cultura que me han molestado.',
                'He percibido que mi capacidad era puesta en duda por prejuicios raciales o culturales.',
                'He sentido que debo esforzarme más para recibir el mismo trato.',
                'He evitado espacios o trámites por miedo a discriminación.',
                'He sentido que se esperaba que representara a todas las personas de mi comunidad.',
            ]],
            'modulo_g' => ['G. Transfobia y cisnormatividad', 'Malestar interseccional. Solo si procede: VIDA aún no permite marcar este módulo como «no aplica».', [
                'He sentido que mi identidad de género era cuestionada.',
                'He evitado espacios por miedo a discriminación.',
                'He recibido curiosidad o preguntas invasivas.',
                'He sentido inseguridad al usar baños o espacios diferenciados.',
                'He sentido que debía justificar mi identidad para ser tratada con respeto.',
                'He sentido miedo ante trámites o atención sanitaria por posibles discriminaciones.',
                'He sufrido trato distante o deshumanizado.',
                'He ocultado partes de mi identidad para evitar rechazo.',
            ]],
            'modulo_h' => ['H. Precariedad administrativa y socioeconómica', 'Malestar interseccional: activar acceso a derechos.', [
                'Mi situación administrativa o laboral me genera preocupación constante.',
                'He sentido miedo a denunciar injusticias.',
                'Mi acceso a servicios está limitado por mi situación administrativa.',
                'He aceptado trabajos injustos por falta de alternativas.',
                'He vivido desigualdades que no ocurrirían a mujeres con más recursos.',
                'Mi energía se consume en trámites y supervivencia.',
                'He sentido que las instituciones no reconocen mis necesidades.',
                'Me preocupa no tener una red de apoyo suficiente.',
            ]],
            'modulo_i' => ['I. Estigma cultural y tensión identitaria', 'Malestar interseccional: mediación cultural.', [
                'He sentido tensión entre lo que mi comunidad espera de mí y mis deseos.',
                'He experimentado juicios hacia mi cultura.',
                'He sentido presión por representar a mi comunidad.',
                'He ocultado partes de mi identidad cultural.',
                'Las expectativas culturales generan conflicto o culpa.',
                'He sentido limitaciones por estereotipos culturales.',
                'Me preocupa cómo la discriminación afecta a mi comunidad.',
                'He percibido infantilización o trato paternalista.',
            ]],
        ];

        $opciones = [
            ['valor' => 0, 'etiqueta' => 'Nunca'],
            ['valor' => 1, 'etiqueta' => 'Pocas veces'],
            ['valor' => 2, 'etiqueta' => 'A veces'],
            ['valor' => 3, 'etiqueta' => 'A menudo'],
            ['valor' => 4, 'etiqueta' => 'Siempre'],
        ];
        // A más puntuación, más malestar
        $porcentaje = ['modo' => 'porcentaje', 'rangos' => [
            ['desde' => 0, 'hasta' => 25, 'etiqueta' => 'Bajo', 'codigo' => 'bajo', 'tono' => 'favorable'],
            ['desde' => 26, 'hasta' => 50, 'etiqueta' => 'Moderado', 'codigo' => 'moderado', 'tono' => 'neutro'],
            ['desde' => 51, 'hasta' => 75, 'etiqueta' => 'Alto', 'codigo' => 'alto', 'tono' => 'atencion'],
            ['desde' => 76, 'hasta' => 100, 'etiqueta' => 'Muy alto', 'codigo' => 'muy_alto', 'tono' => 'alerta'],
        ]];
        $porSeccion = array_map(fn () => $porcentaje, $modulos);
        // El módulo E se lee en puntos (manual, §5)
        $porSeccion['modulo_e'] = ['modo' => 'absoluto', 'rangos' => [
            ['desde' => 0, 'hasta' => 5, 'etiqueta' => 'Bajo: malestar leve', 'codigo' => 'bajo', 'tono' => 'favorable'],
            ['desde' => 6, 'hasta' => 10, 'etiqueta' => 'Moderado: afectación manejable', 'codigo' => 'moderado', 'tono' => 'neutro'],
            ['desde' => 11, 'hasta' => 17, 'etiqueta' => 'Alto: afectación clínica probable', 'codigo' => 'alto', 'tono' => 'atencion'],
            ['desde' => 18, 'hasta' => 24, 'etiqueta' => 'Muy alto: afectación severa', 'codigo' => 'muy_alto', 'tono' => 'alerta'],
        ]];

        return [
            'nombre' => 'Cuestionario de malestares de género y bienestar (CMGB-Interseccional)',
            'descripcion' => 'Malestares de género (módulos A a E) e interseccionales (F a I). Se lee por módulo: distingue el malestar emocional de la desigualdad estructural.',
            'instrucciones_aplicacion' => 'La mujer indica con qué frecuencia vive cada situación, de 0 (nunca) a 4 (siempre). El cuestionario no se interpreta mecánicamente, sino en diálogo con su relato.',
            'confirmar_instrucciones' => false,
            'fuente' => 'CIAM, Ayuntamiento de Madrid. CMGB-Interseccional y su manual técnico (documentos internos).',
            'contextos' => ['violencia_genero'],
            'activa' => false,
            'schema' => ['secciones' => self::secciones($modulos, $opciones, 'cmgb')],
            'rangos_interpretacion' => [
                'rangos' => [],
                'por_seccion' => $porSeccion,
                'nota_interpretacion' => 'El módulo E manda: si es alto o muy alto, intervención individual. A, C y D altos orientan a grupo; B muy alto, a atención individual; F a I altos, a acompañamiento institucional (no psicológico).',
            ],
        ];
    }

    /**
     * @param array<string, array{0: string, 1: string, 2: list<string>}> $bloques
     * @param list<array{valor: int, etiqueta: string}> $opciones
     *
     * @return list<array<string, mixed>>
     */
    private static function secciones(array $bloques, array $opciones, string $prefijo): array
    {
        $secciones = [];
        $n = 0;
        foreach (array_keys($bloques) as $i => $id) {
            [$titulo, $instrucciones, $textos] = $bloques[$id];
            $items = [];
            foreach ($textos as $j => $texto) {
                $n++;
                $items[] = ['id' => sprintf('%s_%02d', $prefijo, $n), 'texto' => $texto, 'orden' => $j + 1, 'opciones' => $opciones];
            }
            $secciones[] = ['id' => $id, 'titulo' => $titulo, 'instrucciones' => $instrucciones, 'orden' => $i + 1, 'items' => $items];
        }

        return $secciones;
    }
}
