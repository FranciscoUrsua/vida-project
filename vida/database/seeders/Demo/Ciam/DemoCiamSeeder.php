<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\Ciam\TiposPlanCiam;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Centro\Services\Actividades\CicloVidaActividadService;
use Modules\Centro\Services\PrescripcionService;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Services\UnidadConvivenciaService;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\ImpresionEncuesta;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\Actuaciones\FichaPersonaService;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\UsuarioRol;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Datos de la demo del CIAM del 21 de diciembre (paso 5 de
 * docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md): la psicóloga infantil que faltaba
 * y las escenas de Carmen y Mario, Lucía, Nerea, Inés y Rosario. Lo que necesita la custodia de
 * documentos (el consentimiento de Alba y su PIA infantil) está en `DemoCiamConsentimientosSeeder`,
 * que se lanza desde la copia de staging.
 *
 * Exige la configuración del CIAM (`ConfiguracionCiamSeeder`) y el mundo «Prueba CIAM». La
 * contraseña de la usuaria nueva sale de DEMO_CIAM_PASSWORD o se genera y se muestra una vez:
 * las contraseñas de la demo se apuntan en SESSION.md, no en el código. Con CIAM_DEMO_DRY_RUN=1
 * lo hace todo y lo deshace.
 */
class DemoCiamSeeder extends EscenasCiam
{
    public const PSICOLOGA_INFANTIL = 'psicologa.infantil.ciam@vida.local';

    private User $tsCss;

    private User $ts;

    private User $psicologa;

    private User $infantil;

    private User $direccion;

    private User $recepcion;

    protected function cargar(): void
    {
        $this->tsCss = $this->usuario('ts1.css@vida.local');
        $this->ts = $this->usuario('ts1.ciam@vida.local');
        $this->psicologa = $this->usuario('psicologa.ciam@vida.local');
        $this->direccion = $this->usuario('dir.ciam@vida.local');
        $this->recepcion = $this->usuario('aux1.ciam@vida.local');

        $this->momento('2026-08-03 09:00');
        $this->infantil = $this->psicologaInfantil();
        $this->repuntarRequisitoPlanInfantil();

        $this->carmenYMario();
        $this->lucia();
        $this->ines();
        $this->rosario();
        $this->nerea();
    }

    /** Psicóloga infantil del CIAM (`intervencion`), como las del mundo «Prueba CIAM». */
    private function psicologaInfantil(): User
    {
        $uo = $this->ciam->unidad_organizativa_id;

        $profesional = $this->registrador->obtenerOCrear('ciam_demo.psicologa_infantil.profesional', Profesional::class, fn () => Profesional::create([
            'nombre' => 'Irene',
            'apellido1' => 'Salvador',
            'apellido2' => 'Muñoz',
            'sexo' => 'F',
            'cargo_id' => Cargo::where('nombre', 'Psicólogo/a infantil')->value('id'),
            'tipo_relacion_id' => TipoRelacionProfesional::where('nombre', 'like', '%Funcionario%')->value('id') ?? TipoRelacionProfesional::activos()->value('id'),
            'email_profesional' => self::PSICOLOGA_INFANTIL,
            'fecha_inicio' => today(),
            'activo' => true,
            'unidad_organizativa_id' => $uo,
        ]));

        $usuario = $this->registrador->obtenerOCrear('ciam_demo.psicologa_infantil.usuario', User::class, function () use ($profesional): User {
            $password = getenv('DEMO_CIAM_PASSWORD') ?: Str::password(14, symbols: false);
            // Sin profesional_id al crear: User::booted() daría consulta_basica a un usuario con profesional y sin roles
            $usuario = User::create([
                'email' => self::PSICOLOGA_INFANTIL,
                'password' => $password,
                'email_verified_at' => now(),
                'primer_acceso' => false,
            ]);
            $usuario->update(['name' => 'Irene Salvador Muñoz', 'profesional_id' => $profesional->id]);
            if (getenv('DEMO_CIAM_PASSWORD') === false) {
                $this->command->warn('Contraseña de '.self::PSICOLOGA_INFANTIL.": {$password} (apúntala en SESSION.md)");
            }

            return $usuario;
        });

        $this->registrador->obtenerOCrear('ciam_demo.psicologa_infantil.adscripcion', UsuarioUo::class, fn () => UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $uo,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today(),
        ]));

        $rol = Role::where('name', 'intervencion')->where('guard_name', 'web')->firstOrFail();
        $this->registrador->obtenerOCrear('ciam_demo.psicologa_infantil.rol.intervencion', UsuarioRol::class, fn () => UsuarioRol::create([
            'usuario_id' => $usuario->id,
            'rol_id' => $rol->id,
            'fecha_inicio' => today(),
            'estado' => 'activo',
        ]));
        if (! $usuario->load('roles')->hasRole('intervencion')) {
            $usuario->assignRole('intervencion');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $usuario->refresh();
    }

    /**
     * El requisito de consentimiento para abrir el plan psicológico infantil apuntaba a «Plan
     * Psicológico», que ningún centro ofrece; pasa al PIA infantil (DS-2026-12-13-03, punto 2).
     */
    private function repuntarRequisitoPlanInfantil(): void
    {
        $requisito = $this->delMundo('consentimientos.requisito.plan', RequisitoAccion::class);
        $tipo = TipoPlan::where('slug', TiposPlanCiam::PIA_INFANTIL)->firstOrFail();

        if ($requisito !== null && $requisito->ambito_tipo === AmbitoRequisito::TipoPlan && $requisito->ambito_id !== $tipo->id) {
            $requisito->update(['ambito_id' => $tipo->id]);
            $this->command->info("Requisito de consentimiento para abrir plan: ahora del tipo «{$tipo->nombre}».");
        }
    }

    /**
     * Carmen y Mario: alta en el CSS en julio, con PISO activo de la TS del CSS. Nada en el CIAM:
     * en la demo llega al CIAM y recepción la encuentra.
     */
    private function carmenYMario(): void
    {
        $this->momento('2026-07-14 10:30');
        $this->como($this->tsCss);

        $carmen = $this->persona('ciam_demo.carmen', [
            'nombre' => 'Carmen', 'apellido1' => 'Ruiz', 'apellido2' => 'Dorado', 'fecha_nacimiento' => '1988-04-22', 'sexo' => 'F',
            'direccion_texto' => 'Calle de la Ronda del Sur, 14, 3º B, 28053 Madrid', 'tipo_via' => 'Calle', 'nombre_via' => 'Ronda del Sur',
            'tipo_numeracion' => 'numero', 'numero' => '14', 'piso' => '3º', 'puerta' => 'B', 'codigo_postal' => '28053',
            'telefono' => '611204387', 'telefono_hash' => hash('sha256', '611204387'),
        ]);
        $mario = $this->persona('ciam_demo.mario', [
            'nombre' => 'Mario', 'apellido1' => 'Sánchez', 'apellido2' => 'Ruiz', 'fecha_nacimiento' => '2017-02-09', 'sexo' => 'M',
            'direccion_texto' => 'Calle de la Ronda del Sur, 14, 3º B, 28053 Madrid', 'codigo_postal' => '28053',
        ]);
        $this->registrador->obtenerOCrear('ciam_demo.carmen.nif', CiudadanoIdentificador::class, fn () => CiudadanoIdentificador::create([
            'ciudadano_id' => $carmen->id, 'tipo' => 'nif', 'valor' => '50873142B', 'fecha_inicio' => today()->toDateString(),
            'verificado' => true, 'fuente' => 'manual',
        ]));
        $this->progenitor('ciam_demo.mario.madre', $mario, $carmen);

        $this->registrador->obtenerOCrear('ciam_demo.carmen.convivencia', UnidadConvivencia::class, function () use ($carmen, $mario): UnidadConvivencia {
            $servicio = app(UnidadConvivenciaService::class);
            $uc = $servicio->crear($carmen);
            $servicio->anadirMiembro($this->tsCss, $uc, $mario->id);

            return $uc;
        });

        $this->registrador->obtenerOCrear('ciam_demo.carmen.sociodemografica', Ficha::class, fn () => app(FichaPersonaService::class)->registrar(
            $carmen, TipoFicha::where('codigo', 'sociodemografica')->firstOrFail(), $this->tsCss, [
                'pais_nacimiento' => 'ESP', 'nacionalidad' => 'ESP', 'idioma_principal' => 'es', 'nivel_estudios' => '33',
                'situacion_laboral' => 'SIDAC-2', 'ingresos_netos_mensuales' => 480, 'numero_pagas' => 12, 'fecha_referencia_ingresos' => '2026-07-01',
            ],
        ));

        $historia = $this->historia('ciam_demo.carmen', $carmen, $this->css, $this->tsCss);
        $this->entrevista('ciam_demo.carmen.entrevista_inicial', $historia, $this->tsCss, TipoEntrevista::Inicial,
            'Acude por dificultades económicas tras separarse hace dos meses. Vive de alquiler con su hijo Mario (9 años). Busca empleo; trabajó en hostelería. Refiere una relación anterior «muy controladora», sin querer entrar en detalles por ahora.');

        $this->momento('2026-07-28 11:00');
        $piso = $this->plan('ciam_demo.carmen.piso', $historia, 'piso', $this->css, $this->tsCss, [],
            'Unidad monoparental con ingresos insuficientes tras la separación. Riesgo de pérdida de vivienda si no se estabilizan los ingresos. Indicios de control coercitivo en la relación anterior que la usuaria aún no verbaliza: se explora con cuidado.', 3);

        $this->momento('2026-10-27 10:00');
        $this->seguimiento('ciam_demo.carmen.piso.seguimiento_1', $piso, $this->tsCss,
            'Ha solicitado el IMV y está en un curso de ayudante de cocina. Comenta que su expareja la sigue llamando y que tiene miedo cuando recoge a Mario del colegio. Se le informa de los recursos de atención a la violencia de género; valora acudir al CIAM.',
            ['en_proceso', 'en_proceso', 'no_conseguido'], '2027-01-27');
    }

    /**
     * Lucía: recorrido completo en el CIAM. Valoraciones social y psicológica, E-EIIM pre
     * (septiembre) y post (diciembre), plan de seguridad y PIA social y psicológico activos con
     * responsables distintas. Alba, su hija, en `DemoCiamConsentimientosSeeder`.
     */
    private function lucia(): void
    {
        $this->momento('2026-08-31 10:00');
        $lucia = $this->persona('ciam_demo.lucia', [
            'nombre' => 'Lucía', 'apellido1' => 'Moreno', 'apellido2' => 'Gil', 'fecha_nacimiento' => '1984-03-11', 'sexo' => 'F',
            'direccion_texto' => 'Avenida de la Albufera, 212, 5º A, 28038 Madrid', 'tipo_via' => 'Avenida', 'nombre_via' => 'Albufera',
            'tipo_numeracion' => 'numero', 'numero' => '212', 'piso' => '5º', 'puerta' => 'A', 'codigo_postal' => '28038',
            'telefono' => '622915034', 'telefono_hash' => hash('sha256', '622915034'),
        ]);
        $historia = $this->historia('ciam_demo.lucia', $lucia, $this->ciam, $this->ts);
        $this->proteger($lucia, $this->ts, 'Víctima de violencia de género atendida en el CIAM (datos de la demo)');

        $this->entrevista('ciam_demo.lucia.entrevista_inicial', $historia, $this->ts, TipoEntrevista::Inicial,
            'Derivada por el SAVG 24h tras una agresión de su expareja. Ha denunciado; hay orden de protección. Vive con su hija Alba (11 años). Muy angustiada, duerme mal, teme encontrárselo al salir del trabajo.');
        $motivo = $this->ficha('ciam_demo.lucia.ficha_motivo', $historia, $this->ts, 'vg_motivo_situacion_administrativa', [
            'motivo_demanda' => 'Apoyo tras la agresión y la denuncia; orientación sobre el procedimiento y protección para ella y su hija.',
            'tiempo_en_espana' => 'Más de 5 años', 'situacion_administrativa' => 'Regular', 'salud_relevante' => false,
        ]);
        $relacion = $this->ficha('ciam_demo.lucia.ficha_relacion', $historia, $this->ts, 'vg_historia_relacion_violencia', [
            'antecedentes_vitales' => false, 'relacion_agresor' => 'Expareja', 'convive_agresor' => false,
            'tiempo_relacion' => '14 años; separados desde marzo de 2026.',
            'inicio_violencia' => 'Control económico y aislamiento desde el nacimiento de Alba; insultos y amenazas en los dos últimos años.',
            'frecuencia' => 'Semanal en el último año; la agresión física, tras la separación.',
            'manifestaciones' => 'Control del dinero y del teléfono, desvalorización constante, amenazas con quitarle a la niña, empujones y una agresión en agosto.',
            'tipologia' => ['seleccion' => ['fisica', 'psicologica', 'economica'], 'otro' => null],
        ]);
        $this->momento('2026-09-02 12:00');
        $emocional = $this->ficha('ciam_demo.lucia.ficha_emocional', $historia, $this->psicologa, 'vg_psi_estado_emocional', [
            'historia_psiquiatrica' => false, 'sintomatologia_actual' => true,
            'sintomatologia_actual_detalle' => 'Insomnio de conciliación, sobresaltos, llanto frecuente.',
            'tratamiento_psicofarmacologico' => false, 'tratamientos_psicologicos' => false, 'consumo_toxicos' => false,
            'emociones' => ['seleccion' => ['miedo', 'culpa', 'tristeza', 'nerviosismo_constante'], 'otro' => null],
            'cambios_animo' => true, 'cambios_animo_detalle' => 'Irritabilidad que luego le genera culpa con su hija.',
            'estres_postraumatico' => ['seleccion' => ['hipervigilancia', 'flashbacks'], 'otro' => null],
            'pensamientos' => ['seleccion' => ['creencias_de_culpa', 'expectativas_negativas_de_futuro_bloqueo_desesperanza'], 'otro' => null],
            'autoimagen' => '«No sé hacer nada sola». Se percibe torpe y dependiente.',
            'conductas' => ['seleccion' => ['aislamiento_social', 'conductas_de_proteccion'], 'otro' => null],
            'sueno_apetito_energia' => 'Duerme 4-5 horas; ha perdido peso; cansancio continuo.',
        ]);
        $this->pase('ciam_demo.lucia.eeiim_pre', $historia, $this->psicologa, 'e_eiim',
            ['eje_a' => 2, 'eje_b' => 2, 'eje_c' => 2, 'eje_d' => 3, 'eje_e' => 3, 'eje_f' => 2],
            'Agencia y autoestima, autocuidado, relaciones y red (eje C) y autonomía económica en nivel bajo: todavía se atribuye parte de la culpa, no decide nada sin pensar en cómo reaccionará él y depende de su expareja para los gastos de la niña. Lo jurídico-social y lo digital, en medio: conoce sus derechos y ha denunciado, y ese es el punto de apoyo. Prioridades: seguridad, recuperar la capacidad de decisión y la red; lo económico, con el área social.');

        $this->momento('2026-09-04 10:00');
        $seguridad = $this->ficha('ciam_demo.lucia.ficha_seguridad', $historia, $this->ts, 'plan_seguridad', [
            'situaciones_riesgo' => ['seleccion' => ['espacios_publicos', 'trabajo', 'hijas_e_hijos'], 'otro' => null],
            'situaciones_riesgo_detalle' => 'Salida del trabajo (turno de tarde) y entrega de Alba en el colegio.',
            'medidas_acordadas' => 'Cambiar el turno a mañana; salir acompañada por una compañera; el colegio tiene copia de la orden de protección y solo entrega a Alba a Lucía o a su hermana.',
            'personas_apoyo' => 'Su hermana Pilar y una compañera de trabajo.',
            'medidas_hijos' => 'Alba conoce la palabra clave y el teléfono de su tía.',
            'recursos_activados' => 'ATENPRO solicitado; contacto con la Unidad de Atención y Protección a la Familia (UAPFAM).',
            'telefonos_clave' => '016, 112, teléfono de la UAPFAM y de su hermana.',
        ]);
        $this->plan('ciam_demo.lucia.plan_seguridad', $historia, 'plan_seguridad', $this->ciam, $this->ts, [$seguridad],
            'Riesgo medio por la reacción del agresor a la orden de protección. Los momentos de más exposición son la salida del trabajo y el colegio de Alba.', 3);

        $this->momento('2026-09-07 10:00');
        $this->plan('ciam_demo.lucia.pia_social', $historia, TiposPlanCiam::PIA_SOCIAL, $this->ciam, $this->ts, [$motivo, $relacion],
            'Violencia física, psicológica y económica de su expareja durante la relación y tras la separación. Con orden de protección. Trabaja a media jornada; sin ahorros y con deudas a nombre de los dos. Red de apoyo reducida a su hermana.', 3,
            ['Psicóloga' => $this->psicologa]);
        $this->momento('2026-09-07 12:30');
        $this->plan('ciam_demo.lucia.pia_psicologica', $historia, 'pia_psicologica', $this->ciam, $this->psicologa, [$emocional],
            'Sintomatología postraumática (hipervigilancia, reexperimentación) y culpa. Autoestima muy dañada. La E-EIIM inicial lo confirma en los ejes de agencia y autoestima, autocuidado y relaciones.', 4,
            ['Trabajadora social' => $this->ts]);

        $this->momento('2026-12-09 11:00');
        $this->pase('ciam_demo.lucia.eeiim_post', $historia, $this->psicologa, 'e_eiim',
            ['eje_a' => 4, 'eje_b' => 3, 'eje_c' => 4, 'eje_d' => 4, 'eje_e' => 3, 'eje_f' => 3],
            'Tres meses después, agencia personal y empoderamiento relacional pasan a nivel alto: ya no se atribuye la responsabilidad, decide sola y ha retomado el contacto con dos amigas. Lo jurídico-social sube a alto tras el juicio. Autocuidado y autonomía económica suben a medio: duerme mejor, pero sigue sin tiempo propio y con las deudas comunes. Siguiente paso: asesoramiento laboral y gestión de las deudas con el área social.');
    }

    /** Inés: malestares de género, PIA trimestral, taller grupal y encuesta de satisfacción. */
    private function ines(): void
    {
        $this->momento('2026-08-24 16:00');
        $ines = $this->persona('ciam_demo.ines', [
            'nombre' => 'Inés', 'apellido1' => 'Navarro', 'apellido2' => 'Lozano', 'fecha_nacimiento' => '1997-01-30', 'sexo' => 'F',
            'direccion_texto' => 'Calle de Puerto de Canencia, 9, 1º C, 28038 Madrid', 'codigo_postal' => '28038',
            'telefono' => '633480215', 'telefono_hash' => hash('sha256', '633480215'),
        ]);
        $historia = $this->historia('ciam_demo.ines', $ines, $this->ciam, $this->psicologa);
        $this->entrevista('ciam_demo.ines.entrevista_inicial', $historia, $this->psicologa, TipoEntrevista::Inicial,
            'Acude por ansiedad y agotamiento. Se siente responsable del cuidado de su madre y de su hermano pequeño, además del trabajo. Cree que «exagera» y que «otras están peor».');
        $entrevista = $this->ficha('ciam_demo.ines.ficha_malestares', $historia, $this->psicologa, 'malestares_entrevista', [
            'bloque_a' => 'Cansancio constante, cefaleas tensionales, contracturas.',
            'bloque_b' => 'Ansiedad anticipatoria los domingos; sensación de no llegar a todo.',
            'bloque_c' => 'Asume en solitario los cuidados de su madre; su hermano no participa.',
            'bloque_d' => 'Mandatos de buena hija y de disponibilidad permanente.',
            'bloque_e' => 'Ha dejado sus actividades y amistades.',
            'bloques_f_i' => 'Sin violencia en la pareja actual. Comentarios sexistas en el trabajo que normaliza.',
            'recursos_agencia' => 'Muy buena capacidad de análisis; quiere «aprender a decir que no».',
        ]);
        $this->momento('2026-08-26 16:00');
        $this->pase('ciam_demo.ines.eeiim_pre', $historia, $this->psicologa, 'e_eiim',
            ['eje_a' => 2, 'eje_b' => 2, 'eje_c' => 3, 'eje_d' => 3, 'eje_e' => 3, 'eje_f' => 3],
            'Agencia y autoestima y bienestar físico y autocuidado en nivel bajo: se confirma lo que relata, se pone siempre en último lugar y no atiende a las señales de su cuerpo. El resto, en medio. Encaja con un malestar de género por sobrecarga de cuidados más que con un cuadro clínico: grupo y trabajo individual sobre límites y reparto de cuidados.');

        $this->momento('2026-08-28 16:00');
        $pia = $this->plan('ciam_demo.ines.pia_malestares', $historia, 'pia_malestares', $this->ciam, $this->psicologa, [$entrevista],
            'Malestar de género asociado a la sobrecarga de cuidados y a mandatos de disponibilidad. Somatizaciones y ansiedad. Sin violencia actual en la pareja.', 3);

        $sesiones = $this->tallerMalestares();
        $this->momento('2026-09-10 16:30');
        foreach ($sesiones as $n => $sesion) {
            $this->registrador->obtenerOCrear("ciam_demo.ines.taller.sesion_{$n}", Prescripcion::class, fn () => app(PrescripcionService::class)->crear([
                'profesional_id' => $this->psicologa->profesional_id,
                'ciudadano_id' => $ines->id,
                'plan_intervencion_id' => $pia->id,
                'tipo_destino' => 'sesion_actividad',
                'destino_id' => $sesion->id,
                'fecha_prescripcion' => today()->toDateString(),
                'fecha_inicio' => $sesion->fecha,
            ], $this->como($this->psicologa), inscribirEnCentro: true));
        }
        foreach ($sesiones as $sesion) {
            if ($sesion->estado === 'programada') {
                $this->momento($sesion->fecha->toDateString().' 19:00');
                app(CicloVidaActividadService::class)->marcarCelebrada($sesion, $this->como($this->direccion));
            }
        }

        $this->momento('2026-10-23 10:00');
        $this->encuestaTaller($sesiones[0]->actividad_id);

        $this->momento('2026-11-27 16:00');
        $this->seguimiento('ciam_demo.ines.pia_malestares.seguimiento_1', $pia, $this->psicologa,
            'Ha terminado el taller. Ha pedido a su hermano que se ocupe de su madre dos tardes a la semana y ha retomado la natación. Persisten las cefaleas, menos frecuentes.',
            ['conseguido', 'en_proceso', 'en_proceso'], '2027-02-26');

        $this->momento('2026-12-02 16:00');
        $this->pase('ciam_demo.ines.eeiim_post', $historia, $this->psicologa, 'e_eiim',
            ['eje_a' => 3, 'eje_b' => 4, 'eje_c' => 4, 'eje_d' => 3, 'eje_e' => 3, 'eje_f' => 3],
            'El autocuidado pasa de bajo a alto y lo relacional a alto: pone límites a su familia y ha recuperado espacios propios. Agencia y autoestima suben a medio, pero todavía dependen de cómo responda su familia: lo seguimos en las sesiones individuales hasta la revisión de febrero.');
    }

    /**
     * Taller grupal de malestares, solo por prescripción: seis sesiones semanales de septiembre
     * a octubre, ya celebradas.
     *
     * @return list<SesionActividad>
     */
    private function tallerMalestares(): array
    {
        $this->momento('2026-09-01 09:00');
        $actividad = $this->registrador->obtenerOCrear('ciam_demo.taller_malestares', Actividad::class, fn () => Actividad::create([
            'centro_id' => $this->ciam->id,
            'tipo_actividad_id' => TipoActividad::where('slug', 'grupo-terapeutico')->value('id'),
            'prestacion_id' => Prestacion::where('codigo', 'intervencion_grupal')->value('id'),
            'nombre' => 'Grupo «Cuerpo, cuidados y malestar»',
            'descripcion' => 'Grupo de seis sesiones para mujeres con malestares de género: sobrecarga de cuidados, mandatos y autocuidado.',
            'modo_acceso' => 'prescripcion',
            'aforo_total' => 10,
            'aforo_prescripcion' => 10,
            'requiere_inscripcion_centro' => false,
            'activa' => true,
            'fecha_alta' => today(),
        ]));

        $sesiones = [];
        foreach (['2026-09-17', '2026-09-24', '2026-10-01', '2026-10-08', '2026-10-15', '2026-10-22'] as $n => $fecha) {
            $sesiones[] = $this->registrador->obtenerOCrear("ciam_demo.taller_malestares.sesion_{$n}", SesionActividad::class, fn () => SesionActividad::create([
                'actividad_id' => $actividad->id,
                'fecha' => $fecha,
                'hora_inicio' => '17:00',
                'hora_fin' => '18:30',
                'estado' => 'programada',
            ]));
        }

        return array_map(fn (SesionActividad $s) => $s->refresh(), $sesiones);
    }

    /** Una hoja de satisfacción del taller impresa y grabada por recepción (anónima). */
    private function encuestaTaller(int $actividadId): void
    {
        $this->registrador->obtenerOCrear('ciam_demo.ines.encuesta.impresion', ImpresionEncuesta::class, function () use ($actividadId): ImpresionEncuesta {
            $antes = EncuestaFolio::where('centro_id', $this->ciam->id)->pluck('id')->all();
            app(ImpresionService::class)->imprimir($this->ciam, 1, null, $actividadId, $this->como($this->recepcion));
            $folio = EncuestaFolio::where('centro_id', $this->ciam->id)->whereNotIn('id', $antes)->sole();

            app(GrabacionService::class)->grabar($this->ciam, new DatosGrabacion(
                canal: CanalEncuesta::Papel,
                responde: QuienResponde::PersonaAtendida,
                folio: $folio->codigo,
                actividadId: $actividadId,
                respuestas: ['global' => 9, 'trato' => 10, 'claridad' => 9, 'escucha' => 10, 'utilidad' => 9, 'instalaciones' => 7, 'espera' => 8, 'recomienda' => 'si'],
            ), $this->recepcion);

            return ImpresionEncuesta::where('centro_id', $this->ciam->id)->where('usuario_id', $this->recepcion->id)->latest('id')->firstOrFail();
        });
    }

    /** Rosario: madre de una víctima mortal; valoración de duelo y PIA de familiares. */
    private function rosario(): void
    {
        $this->momento('2026-10-05 11:00');
        $rosario = $this->persona('ciam_demo.rosario', [
            'nombre' => 'Rosario', 'apellido1' => 'Delgado', 'apellido2' => 'Fuentes', 'fecha_nacimiento' => '1965-06-18', 'sexo' => 'F',
            'direccion_texto' => 'Calle de Martínez de la Riva, 47, 2º D, 28053 Madrid', 'codigo_postal' => '28053',
            'telefono' => '644172093', 'telefono_hash' => hash('sha256', '644172093'),
        ]);
        $historia = $this->historia('ciam_demo.rosario', $rosario, $this->ciam, $this->psicologa);
        $this->proteger($rosario, $this->psicologa, 'Familiar de una víctima mortal de violencia de género (datos de la demo)');
        $this->entrevista('ciam_demo.rosario.entrevista_inicial', $historia, $this->psicologa, TipoEntrevista::Inicial,
            'Su hija fue asesinada por su pareja en junio. Se ocupa de sus dos nietos. Llega derivada por la Oficina de Asistencia a las Víctimas. Habla poco; dice que «tiene que estar bien por los niños».');
        $duelo = $this->ficha('ciam_demo.rosario.ficha_duelo', $historia, $this->psicologa, 'vg_familiares_duelo', [
            'parentesco' => 'Madre', 'rol_menores' => 'Cuidador/a principal', 'cambios_vitales' => '3 o más', 'afectacion_funcional' => 'Moderada',
            'cambios_cotidianos' => 'Ha dejado su trabajo para cuidar a los nietos; se ha mudado a la casa de su hija.',
            'forma_conocimiento' => 'Por las autoridades', 'conocimiento_detalles' => 'Parcial', 'violencia_previa_conocida' => true,
            'recuerdos_persistentes' => 'Las últimas conversaciones con su hija; se reprocha no haber insistido en que lo dejara.',
            'tristeza' => '3 · Alta', 'negacion' => '1 · Leve', 'rabia_duelo' => '2 · Moderada', 'culpa_duelo' => '3 · Alta', 'bloqueo' => '2 · Moderada',
            'tipo_duelo' => 'Complicado',
            'forma_hablar' => 'En presente; evita nombrar lo ocurrido delante de los nietos.',
        ]);
        $this->momento('2026-10-13 11:00');
        $this->plan('ciam_demo.rosario.pia_familiares', $historia, 'pia_familiares', $this->ciam, $this->psicologa, [$duelo],
            'Duelo traumático con riesgo de complicación: culpa muy intensa por no haber podido proteger a su hija y sobrecarga por el cuidado de sus dos nietos. Sin espacio propio para el duelo.', 3,
            ['Trabajadora social' => $this->ts]);
    }

    /**
     * Nerea (14): historia abierta en el CIAM, con su madre registrada y sin consentimiento de
     * los progenitores. En la demo se enseña el requisito al abrir el PIA infantil o al inscribirla.
     */
    private function nerea(): void
    {
        $this->momento('2026-12-01 17:00');
        $madre = $this->persona('ciam_demo.nerea.madre', [
            'nombre' => 'Yolanda', 'apellido1' => 'Campos', 'apellido2' => 'Ortiz', 'fecha_nacimiento' => '1983-09-04', 'sexo' => 'F',
            'codigo_postal' => '28018',
        ]);
        $nerea = $this->persona('ciam_demo.nerea', [
            'nombre' => 'Nerea', 'apellido1' => 'Vidal', 'apellido2' => 'Campos', 'fecha_nacimiento' => '2012-05-16', 'sexo' => 'F',
            'codigo_postal' => '28018',
        ]);
        $this->progenitor('ciam_demo.nerea.madre_relacion', $nerea, $madre);
        $historia = $this->historia('ciam_demo.nerea', $nerea, $this->ciam, $this->infantil);
        $this->asignarCentro('ciam_demo.nerea', $nerea, $this->ciam);
        $this->entrevista('ciam_demo.nerea.entrevista_inicial', $historia, $this->infantil, TipoEntrevista::Inicial,
            'Acude con su madre. Su madre es víctima de violencia de género por parte de su actual pareja. Nerea está retraída en el instituto. Se explica a la madre que la atención psicológica de Nerea necesita su autorización; se lleva la hoja para leerla.');

        Auth::forgetUser();
    }
}
