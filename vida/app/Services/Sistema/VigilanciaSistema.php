<?php

namespace App\Services\Sistema;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Services\MotivoCuadranteVacio;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\TextoCorreo;
use Modules\Comunicaciones\Services\Comunicaciones;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Services\AlertaService;
use Modules\Organizacion\Models\ColectivoProtegido;
use Modules\Prestaciones\Models\Prestacion;
use Throwable;

/**
 * Comprobaciones de `sistema:vigilar` (bloqueantes de la 1.0, fase 7) y aviso a `adm_sistema`.
 *
 * Mira lo que en staging ha fallado sin que nadie lo notara: el planificador sin cron
 * (`decisiones-tecnicas.md` §18), la cola, la importación del callejero, clamd, los perfiles de
 * AppArmor de qpdf y gs (§14), el disco, los centros activos a los que les falta la configuración
 * sin la que no se genera ningún hueco de agenda (runbook de datos iniciales, paso 4) y los
 * catálogos sin los que una función no aparece: colectivos protegidos, plan principal y
 * prestaciones sin tipo de centro (P8 del cierre de la 1.0).
 *
 * Un fallo avisa una vez y no vuelve a avisar mientras siga igual; cuando se resuelve y vuelve
 * a aparecer, avisa otra vez. El correo queda para cuando VIDA envíe correos (B1, aplazado en
 * `DS-2026-12-03-10`): hoy solo hay aviso en VIDA y registro en el log.
 */
class VigilanciaSistema
{
    public const TITULO_PREFIJO = 'Vigilancia del sistema: ';

    /** Fallos avisados que siguen activos: clave => huella. */
    private const CLAVE_ACTIVOS = 'sistema:vigilancia-fallos-activos';

    public function __construct(
        private readonly LatidoPlanificador $latido,
        private readonly AlertaService $alertas,
        private readonly Comunicaciones $comunicaciones,
    ) {}

    /**
     * @return list<FalloVigilancia>
     */
    public function comprobar(): array
    {
        return array_values(array_filter([
            $this->planificador(),
            $this->colaFallidos(),
            $this->callejero(),
            $this->antivirus(),
            $this->herramientasPdf(),
            $this->disco(),
            $this->configuracionCentros(),
            $this->colectivosProtegidos(),
            $this->tiposPlan(),
            $this->prestacionesSinTipoCentro(),
        ]));
    }

    /**
     * Avisa de los fallos nuevos o que han cambiado y olvida los resueltos.
     *
     * @param list<FalloVigilancia> $fallos
     *
     * @return int Fallos avisados en esta ejecución.
     */
    public function avisar(array $fallos): int
    {
        /** @var array<string, string> $activos */
        $activos = Cache::get(self::CLAVE_ACTIVOS, []);
        $siguen = [];
        $avisados = 0;

        foreach ($fallos as $fallo) {
            $siguen[$fallo->clave] = $fallo->huella;
            if (array_key_exists($fallo->clave, $activos) && $activos[$fallo->clave] === $fallo->huella) {
                continue;
            }

            Log::error(self::TITULO_PREFIJO.$fallo->titulo, ['detalle' => $fallo->detalle]);
            $this->avisarAdmSistema($fallo);
            $avisados++;
        }

        Cache::forever(self::CLAVE_ACTIVOS, $siguen);

        return $avisados;
    }

    private function avisarAdmSistema(FalloVigilancia $fallo): void
    {
        $destinatarios = User::query()->noDesactivados()->role('adm_sistema')->get();
        if ($destinatarios->isEmpty()) {
            Log::error('Vigilancia del sistema sin nadie a quien avisar: no hay ningún adm_sistema activo');

            return;
        }

        foreach ($destinatarios as $destinatario) {
            $this->alertas->crear([
                'tipo' => TipoAlerta::Aviso,
                // Sin modelo de origen: el aviso no enlaza a ninguna pantalla.
                'origen_type' => self::class,
                'origen_id' => 0,
                'titulo' => self::TITULO_PREFIJO.$fallo->titulo,
                'cuerpo' => $fallo->detalle,
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $destinatario->id,
            ]);

            // P9d del cierre de la 1.0: además, por correo, por si nadie entra en VIDA a mirar las alertas
            $this->comunicaciones->avisar(Destinatario::deUsuario($destinatario), new Aviso(
                tipo: 'vigilancia_sistema',
                correo: new TextoCorreo(self::TITULO_PREFIJO.$fallo->titulo, [$fallo->detalle]),
            ));
        }
    }

    private function planificador(): ?FalloVigilancia
    {
        $minutos = (int) config('sistema.vigilancia.latido_minutos');
        $ultimo = $this->latido->ultimo();

        if ($ultimo !== null && $ultimo->greaterThanOrEqualTo(now()->subMinutes($minutos))) {
            return null;
        }

        $desde = $ultimo === null ? 'No consta ninguna ejecución.' : 'La última fue el '.$ultimo->format('d/m/Y H:i').'.';

        return new FalloVigilancia(
            'planificador',
            'el planificador no se ejecuta',
            "El planificador (schedule:run) no se ha ejecutado en los últimos {$minutos} minutos. {$desde} "
                .'Sin él no se cierran citas, no se expiran huecos, no se escalan alertas ni se importa el callejero. '
                .'Comprobar /etc/cron.d/vida y el servicio cron (puesta en producción, «Planificador y cola»).',
        );
    }

    private function colaFallidos(): ?FalloVigilancia
    {
        if (! str_starts_with((string) config('queue.failed.driver'), 'database')) {
            return null;
        }

        $tabla = DB::connection(config('queue.failed.database'))->table((string) config('queue.failed.table'));
        $total = $tabla->count();
        if ($total === 0) {
            return null;
        }

        return new FalloVigilancia(
            'cola',
            'hay trabajos fallidos en la cola',
            "Hay {$total} trabajos fallidos en la cola (failed_jobs). Ver la causa con php artisan queue:failed; "
                .'una vez corregida, reintentarlos con queue:retry o borrarlos con queue:forget.',
            (string) $tabla->max('id'),
        );
    }

    private function callejero(): ?FalloVigilancia
    {
        $maximo = (int) config('sistema.vigilancia.callejero_dias');
        $ultima = CallejeroImportacion::query()->latest('importado_en')->first();

        if ($ultima === null) {
            // Antes de la primera importación solo importa si ya se geocodifica con el callejero.
            if (configuracion_sistema('geocoder.proveedor') !== 'callejero') {
                return null;
            }

            return new FalloVigilancia(
                'callejero',
                'el callejero no se actualiza',
                'El geocodificador es el callejero, pero no consta ninguna importación. Lanzar php artisan callejero:importar.',
            );
        }

        $dias = (int) floor($ultima->importado_en->diffInDays(now(), true));
        if ($dias <= $maximo) {
            return null;
        }

        return new FalloVigilancia(
            'callejero',
            'el callejero no se actualiza',
            "La última importación del callejero es de hace {$dias} días ({$ultima->importado_en->format('d/m/Y')}, "
                ."versión {$ultima->version}); se importa cada semana. Ver la salida de php artisan callejero:importar.",
            (string) $ultima->id,
        );
    }

    private function antivirus(): ?FalloVigilancia
    {
        // El antivirus falso solo existe en tests: no hay clamd que comprobar.
        if (config('documentos.antivirus') !== 'clamav') {
            return null;
        }

        $ruta = (string) config('documentos.binarios.clamd_socket');
        $respuesta = '';
        $socket = @stream_socket_client('unix://'.$ruta, $codigo, $mensaje, 5);
        if ($socket !== false) {
            stream_set_timeout($socket, 5);
            @fwrite($socket, "zPING\0");
            $respuesta = trim((string) stream_get_contents($socket), "\0\r\n");
            fclose($socket);
        }

        if ($respuesta === 'PONG') {
            return null;
        }

        return new FalloVigilancia(
            'antivirus',
            'el antivirus (clamd) no responde',
            "clamd no responde por {$ruta}".($socket === false ? ": {$mensaje}" : " (respuesta: «{$respuesta}»)").'. '
                .'Sin antivirus no se puede subir ningún documento. Comprobar systemctl status clamav-daemon.',
        );
    }

    /**
     * qpdf y gs leen un PDF mínimo en la zona temporal de ingesta, con el mismo nombre que la
     * subida (`{uuid}/original`, sin extensión): es lo que rompen los perfiles de AppArmor.
     */
    private function herramientasPdf(): ?FalloVigilancia
    {
        $directorio = rtrim((string) config('documentos.ingesta.directorio_temporal'), '/').'/vigilancia-'.Str::uuid();
        $ruta = $directorio.'/original';
        $errores = [];

        try {
            File::ensureDirectoryExists($directorio, 0700);
            File::put($ruta, $this->pdfMinimo());
            chmod($ruta, 0600);

            $pruebas = [
                'qpdf' => [(string) config('documentos.binarios.qpdf'), '--check', $ruta],
                'gs' => [(string) config('documentos.binarios.gs'), '-q', '-dNOPAUSE', '-dBATCH', '-dSAFER', '-sDEVICE=nullpage', $ruta],
            ];
            foreach ($pruebas as $nombre => $comando) {
                $resultado = Process::timeout(30)->run($comando);
                // qpdf devuelve 3 cuando termina con avisos: el fichero se ha leído.
                $correcto = $resultado->exitCode() === 0 || ($nombre === 'qpdf' && $resultado->exitCode() === 3);
                if (! $correcto) {
                    $errores[] = "{$nombre} (código {$resultado->exitCode()}): ".trim($resultado->errorOutput() ?: $resultado->output());
                }
            }
        } catch (Throwable $e) {
            $errores[] = 'No se ha podido preparar la prueba: '.$e->getMessage();
        } finally {
            File::deleteDirectory($directorio);
        }

        if ($errores === []) {
            return null;
        }

        return new FalloVigilancia(
            'herramientas_pdf',
            'qpdf o Ghostscript no pueden leer la zona temporal',
            'La prueba con un PDF mínimo en la zona temporal de ingesta ha fallado: '.implode(' · ', $errores).'. '
                .'Sin qpdf y gs no se pueden subir PDF. Revisar las reglas de AppArmor en /etc/apparmor.d/local/qpdf y gs '
                .'(decisiones-tecnicas.md §14), sobre todo tras un apt upgrade.',
        );
    }

    /**
     * Centros activos sin tipo de slot de citas en su tipo de centro, sin horario vigente o sin
     * ningún profesional con perfil horario: su cuadrante se publicaría sin huecos. La huella es
     * la lista, así que solo se vuelve a avisar cuando cambia.
     */
    private function configuracionCentros(): ?FalloVigilancia
    {
        $configuracion = app(ConfiguracionEfectivaCentro::class);
        $hoy = today()->toDateString();
        $incompletos = [];

        foreach (Centro::where('activo', true)->orderBy('nombre')->get() as $centro) {
            $faltan = [];
            $tipoSlot = $configuracion->tipoSlotCitas($centro);
            if ($tipoSlot === null || ! $tipoSlot->activo) {
                $faltan[] = MotivoCuadranteVacio::SIN_TIPOS_SLOT;
            }
            if (HorarioCentro::vigenteDelCentro($centro->id) === null) {
                $faltan[] = MotivoCuadranteVacio::SIN_HORARIO;
            }
            $hayPerfiles = PerfilHorarioProfesional::where('centro_id', $centro->id)
                ->where('activo', true)
                ->whereDate('vigente_desde', '<=', $hoy)
                ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $hoy))
                ->exists();
            if (! $hayPerfiles) {
                $faltan[] = MotivoCuadranteVacio::SIN_PERFILES;
            }
            if ($faltan !== []) {
                $incompletos[] = "{$centro->nombre} (#{$centro->id}): ".implode(', ', $faltan);
            }
        }

        if ($incompletos === []) {
            return null;
        }

        return new FalloVigilancia(
            'configuracion_centros',
            'hay centros sin la configuración mínima de agenda',
            'Centros activos que no generarían ningún hueco de agenda ('.count($incompletos).'): '.implode(' · ', $incompletos).'. '
                .'Completar la configuración en el backoffice (puesta en producción, «Configuración mínima para que un centro funcione»).',
            md5(implode("\n", $incompletos)),
        );
    }

    /** P8 del cierre de la 1.0 (`DS-2026-12-07-03`, `DS-2026-12-09-07`). */
    private function colectivosProtegidos(): ?FalloVigilancia
    {
        if (ColectivoProtegido::activos()->exists()) {
            return null;
        }

        return new FalloVigilancia(
            'colectivos_protegidos',
            'no hay ningún colectivo protegido activo',
            'Sin un colectivo protegido activo no se puede marcar a nadie como persona protegida. '
                .'Activar o crear uno en el backoffice (Colectivos protegidos).',
        );
    }

    /** Sin un tipo de plan principal activo, la Historia Social no ofrece «+ Abrir plan» (P8). */
    private function tiposPlan(): ?FalloVigilancia
    {
        if (! TipoPlan::activos()->exists()) {
            return new FalloVigilancia(
                'tipos_plan',
                'no hay ningún tipo de plan activo',
                'Sin tipos de plan activos no se puede abrir ningún plan de intervención. Activarlos en el backoffice (Tipos de plan).',
                'sin_activos',
            );
        }

        if (TipoPlan::activos()->where('es_principal', true)->exists()) {
            return null;
        }

        return new FalloVigilancia(
            'tipos_plan',
            'no hay ningún tipo de plan principal activo',
            'Ningún tipo de plan activo es el principal (el PISO): la Historia Social no ofrece «+ Abrir plan». '
                .'Marcar el principal en el backoffice (Tipos de plan).',
            'sin_principal',
        );
    }

    /** Prestaciones activas que no se ofrecen en ningún centro (P8). La huella es la lista. */
    private function prestacionesSinTipoCentro(): ?FalloVigilancia
    {
        $sinTipo = Prestacion::activas()->whereDoesntHave('tiposCentro')->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Prestacion $prestacion): string => "{$prestacion->nombre} (#{$prestacion->id})")
            ->all();

        if ($sinTipo === []) {
            return null;
        }

        return new FalloVigilancia(
            'prestaciones_sin_tipo_centro',
            'hay prestaciones activas sin ningún tipo de centro',
            'Prestaciones activas que no se ofrecen en ningún centro ('.count($sinTipo).'): '.implode(' · ', $sinTipo).'. '
                .'Asignarles los tipos de centro en el backoffice (Prestaciones) o desactivarlas.',
            md5(implode("\n", $sinTipo)),
        );
    }

    private function disco(): ?FalloVigilancia
    {
        $minimo = (int) config('sistema.vigilancia.disco_minimo_porcentaje');
        $libre = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($libre === false || $total === false || $total <= 0) {
            return new FalloVigilancia('disco', 'queda poco espacio en disco', 'No se ha podido medir el espacio libre de '.storage_path().'.');
        }

        $porcentaje = $libre / $total * 100;
        if ($porcentaje >= $minimo) {
            return null;
        }

        return new FalloVigilancia(
            'disco',
            'queda poco espacio en disco',
            sprintf('Queda un %.1f %% libre (%.1f GB) en el disco de storage/; el mínimo es un %d %%.', $porcentaje, $libre / 1024 ** 3, $minimo),
        );
    }

    /**
     * PDF de una página en blanco con la tabla de referencias correcta, para que qpdf --check
     * no lo dé por dañado.
     */
    private function pdfMinimo(): string
    {
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 72 72] /Resources << >> >>',
        ];

        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $i => $objeto) {
            $posiciones[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$objeto}\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf."trailer\n<< /Size ".(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$inicioXref}\n%%EOF\n";
    }
}
