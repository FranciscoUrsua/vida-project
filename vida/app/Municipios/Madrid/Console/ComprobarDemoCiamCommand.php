<?php

namespace App\Municipios\Madrid\Console;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Database\Seeders\Demo\DemoRegistrador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\PlanPdfService;

/**
 * Comprueba, sin cambiar nada, que staging está como lo da por hecho el guion de la demo del
 * CIAM del 21 dic: escena por escena, ✔ o ✘ con el motivo (instrucción
 * `2026-12-datos-demo-ciam.md`, paso 5). Se lanza después de cada restauración y la mañana de
 * cada demo. Todo lo que hace va dentro de una transacción que se deshace, también el documento
 * del plan que genera para mirarlo. Nunca muestra contraseñas.
 */
class ComprobarDemoCiamCommand extends Command
{
    public const CIAM = 'CIAM Puente de Vallecas';

    public const CSS = 'Centro de Servicios Sociales Entrevías';

    public const MESA = 'Mesa de Igualdad de Puente de Vallecas (prueba)';

    /** Guion §1: roles que tiene que tener cada usuario y centro al que está adscrito. */
    public const USUARIOS = [
        'aux1.ciam@vida.local' => [['consulta_basica'], self::CIAM],
        'ts1.ciam@vida.local' => [['intervencion'], self::CIAM],
        'ts1.css@vida.local' => [['intervencion'], self::CSS],
        'psicologa.ciam@vida.local' => [['intervencion'], self::CIAM],
        'abogada.ciam@vida.local' => [['intervencion'], self::CIAM],
        'psicologa.infantil.ciam@vida.local' => [['intervencion'], self::CIAM],
        'dir.ciam@vida.local' => [['intervencion', 'supervision'], self::CIAM],
        'admin@vida.local' => [['adm_sistema'], null],
    ];

    /** @var string */
    protected $signature = 'demo:ciam:comprobar';

    /** @var string */
    protected $description = 'Comprueba (solo lectura) que los datos de la demo del CIAM están como dice el guion.';

    /** @var list<array{0: string, 1: string, 2: string, 3: string}> */
    private array $filas = [];

    private int $fallos = 0;

    private DemoRegistrador $registrador;

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('La demo no existe en producción.');

            return self::FAILURE;
        }

        $this->registrador = new DemoRegistrador('TEST_CIAM');
        $usuarioAntes = Auth::user();

        DB::beginTransaction();
        try {
            $ciam = Centro::where('nombre', self::CIAM)->first();
            $css = Centro::where('nombre', self::CSS)->first();
            if ($ciam === null || $css === null) {
                $this->anotar('—', 'Centros de la demo', false, 'falta el CIAM o el CSS');
            } else {
                $this->usuarios();
                $this->carmen($ciam);
                $this->agenda($ciam);
                $this->lucia();
                $this->menores($ciam);
                $this->actividadNerea($ciam);
                $this->ines();
                $this->comunitaria($ciam);
                $this->administracion();
                $this->documentoLucia();
            }
        } finally {
            DB::rollBack();
            $usuarioAntes instanceof User ? Auth::setUser($usuarioAntes) : Auth::forgetUser();
        }

        $this->table(['Escena', 'Comprobación', '', 'Motivo'], $this->filas);
        if ($this->fallos > 0) {
            $this->error("{$this->fallos} comprobación(es) con ✘.");

            return self::FAILURE;
        }
        $this->info('Todo ✔.');

        return self::SUCCESS;
    }

    private function usuarios(): void
    {
        $credenciales = $this->credenciales();
        foreach (self::USUARIOS as $email => [$roles, $centro]) {
            $usuario = User::where('email', $email)->first();
            if ($usuario === null) {
                $this->anotar('§1', $email, false, 'no existe');

                continue;
            }

            $tiene = $usuario->getRoleNames()->sort()->values()->all();
            $faltan = array_diff($roles, $tiene);
            $sobran = array_diff($tiene, $roles, ['adm_usuarios']);
            $uos = DB::table('usuario_uo')->join('centros', 'centros.unidad_organizativa_id', '=', 'usuario_uo.unidad_organizativa_id')
                ->where('usuario_id', $usuario->id)->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', today()))
                ->pluck('centros.nombre')->all();

            $motivos = [];
            if ($usuario->desactivado_en !== null) {
                $motivos[] = 'desactivado';
            }
            if ($faltan !== []) {
                $motivos[] = 'le falta '.implode(', ', $faltan);
            }
            if ($sobran !== []) {
                $motivos[] = 'le sobra '.implode(', ', $sobran);
            }
            if ($centro !== null && ! in_array($centro, $uos, true)) {
                $motivos[] = "no está adscrito a {$centro}";
            }
            $contrasena = $credenciales[$email] ?? null;
            if ($contrasena !== null && ! Hash::check($contrasena, (string) $usuario->password)) {
                $motivos[] = 'la contraseña de credenciales-demo.json no es la suya';
            }

            $this->anotar('§1', $email, $motivos === [], implode('; ', $motivos));
            if ($contrasena === null && $credenciales !== null) {
                $this->filas[] = ['§1', $email, '⚠', 'sin contraseña en credenciales-demo.json'];
            }
        }
    }

    private function carmen(Centro $ciam): void
    {
        $carmen = $this->persona('carmen');
        if ($carmen === null) {
            $this->anotar('1', 'Carmen Ruiz Dorado', false, 'no existe');

            return;
        }

        $historias = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $carmen->id)->pluck('id');
        $enCiam = [];
        if ($carmen->colectivo_extra_protegido) {
            $enCiam[] = 'está protegida';
        }
        if (HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $carmen->id)->where('unidad_organizativa_id', $ciam->unidad_organizativa_id)->exists()) {
            $enCiam[] = 'tiene historia en el CIAM';
        }
        $planes = PlanDeIntervencion::withoutGlobalScopes()->whereIn('historia_id', $historias)->where('centro_id', $ciam->id)->count();
        if ($planes > 0) {
            $enCiam[] = "{$planes} plan(es) del CIAM";
        }
        $citas = DB::table('citas')->where('ciudadano_id', $carmen->id)->where('centro_id', $ciam->id)->whereNull('deleted_at')->whereNotIn('estado', ['cancelada'])->count();
        if ($citas > 0) {
            $enCiam[] = "{$citas} cita(s) en el CIAM";
        }
        $this->anotar('1', 'Carmen sin nada en el CIAM y sin proteger', $enCiam === [], implode('; ', $enCiam));

        $tsCss = User::where('email', 'ts1.css@vida.local')->value('id');
        $piso = PlanDeIntervencion::withoutGlobalScopes()->whereIn('historia_id', $historias)
            ->whereHas('tipoPlan', fn ($q) => $q->where('slug', 'piso'))->where('estado', 'activo')->first();
        $referencia = DB::table('asignaciones_profesional')->whereIn('historia_id', $historias)->where('profesional_id', $tsCss)->whereNull('fecha_fin')->exists();
        $this->anotar('1, 3', 'Carmen con PISO activo de ts1.css, su referencia', $piso !== null && $piso->profesional_responsable_id === $tsCss && $referencia,
            $piso === null ? 'sin PISO activo' : ($referencia ? 'el PISO es de otra profesional' : 'ts1.css no es su referencia'));
    }

    private function agenda(Centro $ciam): void
    {
        $ts = User::where('email', 'ts1.ciam@vida.local')->value('id');
        $dias = [];
        for ($dia = today(); count($dias) < 3; $dia = $dia->addDay()) {
            if ($dia->isWeekday()) {
                $dias[] = $dia->toDateString();
            }
        }
        $sinHueco = array_values(array_filter($dias, fn (string $dia) => ! DB::table('slots')->where('usuario_id', $ts)->where('centro_id', $ciam->id)
            ->where('fecha', $dia)->where('estado', 'disponible')->exists()));
        $this->anotar('1', 'Huecos libres de ts1.ciam en los 3 próximos días hábiles', $sinHueco === [], 'sin huecos el '.implode(', ', $sinHueco));
    }

    private function lucia(): void
    {
        $lucia = $this->persona('lucia');
        if ($lucia === null) {
            $this->anotar('4', 'Lucía Moreno Gil', false, 'no existe');

            return;
        }
        $historias = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $lucia->id)->pluck('id');
        $planes = PlanDeIntervencion::withoutGlobalScopes()->whereIn('historia_id', $historias)->where('estado', 'activo')
            ->with('tipoPlan')->get()->pluck('tipoPlan.slug')->all();
        $faltan = array_diff(['plan_seguridad', 'pia', 'pia_psicologica'], $planes);
        $pases = $this->pasesConValoracion($historias->all());

        $motivos = [];
        if (! $lucia->colectivo_extra_protegido) {
            $motivos[] = 'no está protegida';
        }
        if ($faltan !== []) {
            $motivos[] = 'le falta '.implode(', ', $faltan);
        }
        if ($pases < 2) {
            $motivos[] = "{$pases} pase(s) de E-EIIM con valoración";
        }
        $this->anotar('4', 'Lucía protegida, con sus tres planes y dos pases con valoración', $motivos === [], implode('; ', $motivos));
    }

    private function menores(Centro $ciam): void
    {
        $alba = $this->persona('alba');
        $motivos = [];
        if ($alba === null) {
            $motivos[] = 'Alba no existe (lanza DemoCiamConsentimientosSeeder)';
        } else {
            if (! $this->consentimientoOtorgado($alba->id)) {
                $motivos[] = 'sin consentimiento de atención psicológica otorgado';
            }
            if (! $this->planActivo($alba->id, 'pia_psicologica_infantil')) {
                $motivos[] = 'sin PIA infantil activo';
            }
        }
        $this->anotar('5', 'Alba con consentimiento otorgado y PIA infantil', $motivos === [], implode('; ', $motivos));

        $nerea = $this->persona('nerea');
        $motivos = [];
        if ($nerea === null) {
            $motivos[] = 'Nerea no existe';
        } elseif (DB::table('consentimientos')->where('titular_id', $nerea->id)->exists()) {
            $motivos[] = 'Nerea tiene algún consentimiento';
        }
        $infantil = DB::table('tipos_plan')->where('slug', 'pia_psicologica_infantil')->value('id');
        if (! $this->requisito('crear_plan', 'tipo_plan', (int) $infantil, 'bloqueante', 'atencion_psicologica_menores')) {
            $motivos[] = 'falta el requisito bloqueante de crear el PIA infantil';
        }
        if (! $this->requisito('inscribir_actividad', 'centro', $ciam->id, 'salvable', 'autorizacion_actividades_menores')) {
            $motivos[] = 'falta el requisito salvable de inscribir en actividades';
        }
        $this->anotar('5, 6', 'Nerea sin consentimiento y con los dos requisitos activos', $motivos === [], implode('; ', $motivos));
    }

    private function actividadNerea(Centro $ciam): void
    {
        $nerea = $this->persona('nerea');
        $actividad = $this->registrador->buscar('ciam_demo.taller_adolescentes', Actividad::class);
        if ($actividad === null) {
            $this->anotar('6', 'Actividad abierta del CIAM con plazas para Nerea', false, 'no existe el taller para adolescentes (DemoCiamGuionSeeder)');

            return;
        }
        $sesion = DB::table('sesiones_actividad as s')->join('actividades as a', 'a.id', '=', 's.actividad_id')
            ->where('a.id', $actividad->id)->where('a.centro_id', $ciam->id)->where('a.activa', true)->whereNull('a.deleted_at')->whereNull('a.fecha_baja')
            ->whereIn('a.modo_acceso', ['libre', 'mixta'])->whereNull('s.deleted_at')->where('s.estado', 'programada')
            ->where('s.fecha', '>', today()->toDateString())
            ->whereRaw('coalesce(s.aforo_total, a.aforo_total) > (select count(*) from inscripciones_sesion i where i.sesion_actividad_id = s.id and i.estado = ?)', ['inscrita'])
            ->when($nerea !== null, fn ($q) => $q->whereNotExists(fn ($e) => $e->from('inscripciones_sesion as i')
                ->join('sesiones_actividad as s2', 's2.id', '=', 'i.sesion_actividad_id')
                ->whereColumn('s2.actividad_id', 'a.id')->where('i.ciudadano_id', $nerea->id)->where('i.estado', 'inscrita')))
            ->orderBy('s.fecha')->first(['a.nombre', 's.fecha']);
        $this->anotar('6', 'Actividad abierta del CIAM con plazas para Nerea', $sesion !== null,
            "«{$actividad->nombre}» no tiene una sesión futura con plazas en la que Nerea no esté ya inscrita");
    }

    private function ines(): void
    {
        $ines = $this->persona('ines');
        if ($ines === null) {
            $this->anotar('7', 'Inés Navarro Lozano', false, 'no existe');

            return;
        }
        $historias = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $ines->id)->pluck('id')->all();
        $actividad = DB::table('actividades')->where('nombre', 'like', 'Grupo «Cuerpo, cuidados y malestar»%')->value('id');
        $inscripciones = DB::table('inscripciones_sesion as i')->join('sesiones_actividad as s', 's.id', '=', 'i.sesion_actividad_id')
            ->where('s.actividad_id', $actividad)->where('i.ciudadano_id', $ines->id)->where('i.estado', 'inscrita')->count();
        $encuestas = $actividad === null ? 0 : DB::table('encuesta_respuestas')->where('actividad_id', $actividad)->count();
        $pases = $this->pasesConValoracion($historias);

        $motivos = [];
        if (! $this->planActivo($ines->id, 'pia_malestares')) {
            $motivos[] = 'sin PIA de malestares activo';
        }
        if ($inscripciones < 6) {
            $motivos[] = "{$inscripciones} sesiones del grupo";
        }
        if ($encuestas < 1) {
            $motivos[] = 'sin encuesta del taller grabada';
        }
        if ($pases < 2) {
            $motivos[] = "{$pases} pase(s) con valoración";
        }
        $this->anotar('7', 'Inés con PIA, seis sesiones, encuesta y dos pases', $motivos === [], implode('; ', $motivos));
    }

    private function comunitaria(Centro $ciam): void
    {
        $mesa = DB::table('espacios_comunitarios')->where('nombre', self::MESA)->first();
        $motivos = [];
        if ($mesa === null) {
            $motivos[] = 'no existe la Mesa de Igualdad';
        } else {
            $contactos = DB::table('contactos_comunitarios')->where('contactable_type', 'espacio_comunitario')->where('contactable_id', $mesa->id)->where('activo', true)->count();
            if ($contactos < 2) {
                $motivos[] = "{$contactos} contacto(s)";
            }
            $reunion = DB::table('reuniones_comunitarias as r')->join('vinculos_comunitarios as v', 'v.id', '=', 'r.vinculo_comunitario_id')
                ->where('v.vinculable_type', 'espacio_comunitario')->where('v.vinculable_id', $mesa->id)
                ->whereNotNull('r.cerrada_en')->whereNotNull('r.acuerdos')->exists();
            if (! $reunion) {
                $motivos[] = 'sin reunión cerrada con acuerdos';
            }
        }
        $sensibilizacion = DB::table('actividades_comunitarias as a')->join('sesiones_actividad_comunitaria as s', 's.actividad_comunitaria_id', '=', 'a.id')
            ->where('a.centro_id', $ciam->id)->where('a.titulo', 'ilike', '%sensibilización%')->where('s.estado', 'realizada')
            ->whereRaw('coalesce(s.asistentes_mujeres, 0) + coalesce(s.asistentes_hombres, 0) + coalesce(s.asistentes_otros, 0) > 0')->exists();
        if (! $sensibilizacion) {
            $motivos[] = 'sin actividad de sensibilización con asistentes por sexo';
        }
        $this->anotar('8', 'Mesa de Igualdad, reunión y actividad comunitarias', $motivos === [], implode('; ', $motivos));

        $lucia = $this->persona('lucia');
        $accesos = $lucia === null ? 0 : DB::table('audits')->where('ciudadano_id', $lucia->id)
            ->whereIn('accion', ['ver', 'acceso_restringido'])->distinct()->count('user_id');
        $this->anotar('8', 'Accesos de varias profesionales a Lucía en la auditoría', $accesos >= 2, "{$accesos} profesional(es)");
    }

    private function administracion(): void
    {
        $cmgb = DB::table('tipo_escalas')->where('codigo', 'cmgb_interseccional')->first();
        $this->anotar('9', 'Escala CMGB configurada e inactiva', $cmgb !== null && ! $cmgb->activa, $cmgb === null ? 'no existe' : 'está activa');

        $numerados = DB::table('objetivos_catalogo as o')->join('tipos_plan as t', 't.id', '=', 'o.tipo_plan_id')
            ->whereIn('t.id', DB::table('tipo_centro_tipo_plan as tt')->join('tipos_centro as tc', 'tc.id', '=', 'tt.tipo_centro_id')->where('tc.codigo', 'ciam')->select('tt.tipo_plan_id'))
            ->where('o.texto', '~', '^[0-9]+\. ')->count();
        $this->anotar('2, 9', 'Objetivos del catálogo del CIAM sin número delante', $numerados === 0, "{$numerados} con número");
    }

    /** El documento del PIA psicológico de Lucía, generado como su psicóloga y mirado como texto. */
    private function documentoLucia(): void
    {
        $lucia = $this->persona('lucia');
        $plan = $lucia === null ? null : PlanDeIntervencion::withoutGlobalScopes()
            ->whereIn('historia_id', HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $lucia->id)->pluck('id'))
            ->whereHas('tipoPlan', fn ($q) => $q->where('slug', 'pia_psicologica'))->first();
        $psicologa = User::where('email', 'psicologa.ciam@vida.local')->first();
        if ($plan === null || $psicologa === null) {
            $this->anotar('4', 'Documento del PIA psicológico de Lucía', false, 'falta el plan o la psicóloga');

            return;
        }

        Auth::setUser($psicologa);
        $ruta = (string) tempnam(sys_get_temp_dir(), 'demo-ciam-');
        try {
            file_put_contents($ruta, app(PlanPdfService::class)->generar($plan));
            $texto = (string) shell_exec('pdftotext -enc UTF-8 '.escapeshellarg($ruta).' - 2>/dev/null');
        } catch (\Throwable $e) {
            $this->anotar('4', 'Documento del PIA psicológico de Lucía', false, 'no se genera: '.$e->getMessage());

            return;
        } finally {
            @unlink($ruta);
        }
        $texto = mb_strtolower((string) preg_replace('/\s+/u', ' ', $texto));

        $motivos = [];
        $calle = mb_strtolower(trim((string) preg_split('/,/', (string) $lucia->direccion_texto)[0]));
        if ($texto === '') {
            $motivos[] = 'pdftotext no ha devuelto texto';
        } else {
            if ($calle === '' || ! str_contains($texto, $calle)) {
                $motivos[] = 'no contiene el domicilio';
            }
            if (str_contains($texto, '{{')) {
                $motivos[] = 'contiene «{{»';
            }
            if (preg_match('/\b\d+\. \d+\. /u', $texto) === 1) {
                $motivos[] = 'contiene objetivos con doble número («1. 1.»)';
            }
        }
        $this->anotar('4', 'Documento del PIA psicológico de Lucía: domicilio, sin «{{» ni «1. 1.»', $motivos === [], implode('; ', $motivos));
    }

    private function persona(string $clave): ?Ciudadano
    {
        return $this->registrador->buscar("ciam_demo.{$clave}", Ciudadano::class);
    }

    /** @param list<int> $historias */
    private function pasesConValoracion(array $historias): int
    {
        return DB::table('pases_escala as p')->join('tipo_escalas as t', 't.id', '=', 'p.tipo_escala_id')
            ->whereIn('p.historia_id', $historias)->where('t.codigo', 'e_eiim')->where('p.estado', 'completado')
            ->whereNotNull('p.valoracion_profesional')->where('p.valoracion_profesional', '<>', '')->count();
    }

    private function planActivo(int $ciudadanoId, string $slug): bool
    {
        return PlanDeIntervencion::withoutGlobalScopes()->where('estado', 'activo')
            ->whereIn('historia_id', HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $ciudadanoId)->pluck('id'))
            ->whereHas('tipoPlan', fn ($q) => $q->where('slug', $slug))->exists();
    }

    private function consentimientoOtorgado(int $ciudadanoId): bool
    {
        return DB::table('consentimientos as c')->join('tipos_consentimiento as t', 't.id', '=', 'c.tipo_consentimiento_id')
            ->where('c.titular_id', $ciudadanoId)->where('t.codigo', 'atencion_psicologica_menores')->where('c.estado', 'otorgado')->exists();
    }

    private function requisito(string $accion, string $ambito, int $ambitoId, string $nivel, string $tipoConsentimiento): bool
    {
        $tipo = DB::table('tipos_consentimiento')->where('codigo', $tipoConsentimiento)->pluck('id')->all();

        return DB::table('requisitos_accion')->where('accion', $accion)->where('ambito_tipo', $ambito)->where('ambito_id', $ambitoId)
            ->where('nivel', $nivel)->where('activo', true)->get()
            ->contains(fn (object $r) => in_array(json_decode((string) $r->parametros, true)['tipo_id'] ?? null, $tipo, true));
    }

    /** @return array<string, string>|null Contraseña por usuario del fichero local; null si no se puede leer. */
    private function credenciales(): ?array
    {
        $ruta = database_path('seeders/worlds/credenciales-demo.json');
        if (! is_readable($ruta)) {
            $this->filas[] = ['§1', 'credenciales-demo.json', '⚠', 'no existe o no se puede leer con este usuario'];

            return null;
        }

        /** @var array<string, string> $credenciales */
        $credenciales = json_decode((string) file_get_contents($ruta), true) ?: [];

        return $credenciales;
    }

    private function anotar(string $escena, string $que, bool $bien, string $motivo): void
    {
        $this->filas[] = [$escena, $que, $bien ? '✔' : '✘', $bien ? '' : $motivo];
        if (! $bien) {
            $this->fallos++;
        }
    }
}
