<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\CatalogoSistema;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Rules\DocumentoFiscalEspanol;
use App\Services\Geocodificacion\Callejero\SeleccionDomicilio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Enums\ModoAsignacionReferenciaCentro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Services\MotorMatching;
use Modules\Ciudadania\Services\NormalizadorCiudadano;
use Modules\Ciudadania\Services\Padron\ConvivientesPadronService;
use Modules\Ciudadania\Services\Padron\PadronService;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Services\AperturaHistoriaService;
use Modules\Intervencion\Services\Asignacion\PoolReferenciaService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Livewire\Concerns\VerificaRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Componente Livewire del flujo de alta de ciudadano.
 *
 * Cuatro fases secuenciales: busqueda → padron → formulario → confirmacion.
 * No hay navegación libre entre fases; se avanza al completar cada una.
 *
 * Ver docs/instrucciones-cli/instrucciones-cli-alta-ciudadano.md Tarea 4.
 * Ver docs/front/alta-ciudadano-funcional.md.
 *
 * @property-read array<string, string> $opcionesSexo
 * @property-read bool $puedeAbrirHistoria
 * @property-read bool $hayConvivientesPadron
 * @property-read Ciudadano|null $titularCreado
 * @property-read bool $puedeReintentarPadron
 * @property-read ModoAsignacionReferenciaCentro|null $modoReferencia
 * @property-read array<int, string> $profesionalesElegibles
 * @property-read bool $referenciaQuienAbre
 * @property-read bool $puedeAltaSinPadronProtegida
 * @property-read ResultadoVerificacion|null $requisitosAbrirHistoria
 */
class AltaCiudadano extends Component
{
    use VerificaRequisitos;

    // -------------------------------------------------------------------------
    // Control de flujo
    // -------------------------------------------------------------------------

    /** busqueda | padron | formulario | confirmacion */
    public string $fase = 'busqueda';

    // -------------------------------------------------------------------------
    // Fase busqueda
    // -------------------------------------------------------------------------

    /** nif | nie | pasaporte */
    public string $busquedaTipoDoc = 'nif';

    public string $busquedaValorDoc = '';

    public string $busquedaNombre = '';

    public string $busquedaApellido1 = '';

    public string $busquedaApellido2 = '';

    public string $busquedaFechaNacimiento = '';

    /** @var list<array<string, mixed>> */
    public array $resultadosBusqueda = [];

    public bool $busquedaRealizada = false;

    // -------------------------------------------------------------------------
    // Fase padron
    // -------------------------------------------------------------------------

    /** psh | vvg | representante | otra */
    public ?string $excepcionPadron = null;

    public bool $padronConsultado = false;

    public bool $padronEncontrado = false;

    /** Estado de la última consulta (EstadoConsultaPadron) y su mensaje para el profesional. */
    public ?string $estadoPadron = null;

    public string $mensajePadron = '';

    public bool $titularProtegidoEnPadron = false;

    /** Convivientes propuestos, cifrados (ConvivientesPadronService::cifrar), solo en memoria (PAD-5). */
    #[Locked]
    public string $convivientesPadron = '';

    /**
     * Identidad que dio el Padrón, normalizada: si al guardar no ha cambiado, el
     * identificador entra con `fuente = padron`.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $identidadPadron = [];

    // -------------------------------------------------------------------------
    // Fase formulario — datos del ciudadano
    // -------------------------------------------------------------------------

    public string $nombre = '';

    public string $apellido1 = '';

    public string $apellido2 = '';

    public string $fechaNacimiento = '';

    public string $sexo = '';

    public string $alias = '';

    public string $tipoDocumento = 'nif';

    public string $valorDocumento = '';

    /** @var array<string, mixed> Domicilio elegido en el callejero o escrito a mano (ver SeleccionDomicilio). */
    public array $domicilio = [];

    public string $telefono = '';

    public string $email = '';

    /** @var array<string, string> ['nombre' => 'padron', ...] */
    public array $fuenteCampos = [];

    // -------------------------------------------------------------------------
    // Fase confirmacion
    // -------------------------------------------------------------------------

    public string $primeraDemanda = '';

    public string $accionPostAlta = 'persona'; // cita | persona (cabecera, C7) | solo_alta

    /**
     * Abrir la historia social al confirmar. En centros «quien abre», quien da el
     * alta queda como profesional de referencia; en los demás la referencia la
     * decide el modo del centro (docs/modulo-asignacion.md §4.4).
     * Solo tiene efecto si puedeAbrirHistoria (rol intervención con permiso de crear).
     */
    public bool $abrirHistoria = true;

    /** Profesional de referencia elegido por la persona (centros de libre elección); vacío = sorteo. */
    public ?int $referenciaElegidaId = null;

    public ?int $ciudadanoIdCreado = null;

    // -------------------------------------------------------------------------
    // Métodos de flujo
    // -------------------------------------------------------------------------

    /**
     * Comprueba que el usuario puede dar altas (CiudadanoPolicy::create: `ciudadano.crear`,
     * nunca supervisión sola). Consulta básica las da desde la fase 4.
     */
    public function mount(): void
    {
        Gate::authorize('create', Ciudadano::class);
        $this->domicilio = app(SeleccionDomicilio::class)->vacio();
    }

    /**
     * Busca posibles duplicados usando el motor de matching.
     * No transiciona de fase. Solo requiere al menos un criterio.
     */
    public function buscar(): void
    {
        $tieneCriterio = $this->busquedaValorDoc !== '' ||
            ($this->busquedaNombre !== '' && $this->busquedaFechaNacimiento !== '') ||
            ($this->busquedaApellido1 !== '' && $this->busquedaFechaNacimiento !== '');

        if (! $tieneCriterio) {
            $this->addError('busqueda', 'Introduce un documento o nombre + fecha de nacimiento.');

            return;
        }

        if ($this->busquedaValorDoc !== '') {
            $this->validate([
                'busquedaTipoDoc' => ['required', Rule::in(['nif', 'nie', 'pasaporte'])],
                'busquedaValorDoc' => ['string', 'max:20', new DocumentoFiscalEspanol($this->busquedaTipoDoc)],
            ]);
        }

        $datos = NormalizadorCiudadano::normalizar([
            'tipo_documento' => $this->busquedaTipoDoc,
            'valor_documento' => $this->busquedaValorDoc,
            'nombre' => $this->busquedaNombre,
            'apellido1' => $this->busquedaApellido1,
            'apellido2' => $this->busquedaApellido2,
            'fecha_nacimiento' => $this->busquedaFechaNacimiento,
        ]);

        $resultados = app(MotorMatching::class)->buscar($datos);

        $this->resultadosBusqueda = $resultados->map(fn ($r) => [
            'ciudadanoId' => $r->ciudadanoId,
            'nombreCompleto' => $r->nombreCompleto,
            'documento' => $r->documento,
            'fechaNacimiento' => $r->fechaNacimiento,
            'score' => $r->score,
            'camposCoincidentes' => $r->camposCoincidentes,
            'bloquea' => $r->bloquea,
        ])->all();

        $this->busquedaRealizada = true;
    }

    /** Lleva a una persona ya existente a su cabecera (C7 de la cabecera de la persona). */
    public function seleccionarExistente(int $ciudadanoId): void
    {
        // A la cabecera de la persona, para todos los roles (C7)
        $this->redirectRoute('ciudadania.ciudadano.cabecera', $ciudadanoId, navigate: true);
    }

    /**
     * Precarga datos de búsqueda en el formulario y transiciona a la fase padron.
     * Requiere que la búsqueda haya sido realizada.
     */
    public function continuarConNuevoAlta(): void
    {
        if (! $this->busquedaRealizada) {
            return;
        }

        $this->nombre = $this->busquedaNombre;
        $this->apellido1 = $this->busquedaApellido1;
        $this->apellido2 = $this->busquedaApellido2;
        $this->fechaNacimiento = $this->busquedaFechaNacimiento;
        $this->tipoDocumento = $this->busquedaTipoDoc;
        $this->valorDocumento = $this->busquedaValorDoc;

        // VVG: no pasar por padrón, ir directo al formulario
        if ($this->excepcionPadron === 'vvg') {
            $this->fase = 'formulario';

            return;
        }

        $this->fase = 'padron';
    }

    /**
     * Consulta el padrón y precarga los datos si la persona está empadronada.
     *
     * VVG: la guarda de aquí evita llegar a `PadronService`, que además lo rechaza (PAD-2).
     */
    public function consultarPadron(): void
    {
        // VVG: la consulta al padrón no se realiza ni se registra. Ver principio 4.1.
        if ($this->excepcionPadron === 'vvg') {
            return;
        }

        // Se puede llegar aquí sin documento (búsqueda por nombre y fecha): solo se comprueba si lo hay
        $this->validate([
            'valorDocumento' => ['nullable', 'string', 'max:20', new DocumentoFiscalEspanol($this->tipoDocumento)],
        ]);

        $resultado = app(PadronService::class)->consultar(['contexto_alta' => $this->excepcionPadron], $this->tipoDocumento, $this->valorDocumento);
        $titular = $resultado->titular;
        $this->estadoPadron = $resultado->estado->value;
        $this->mensajePadron = $resultado->mensaje;

        if ($titular !== null) {
            $this->nombre = $titular->nombre;
            $this->apellido1 = $titular->apellido1;
            $this->apellido2 = $titular->apellido2 ?? $this->apellido2;
            $this->fechaNacimiento = $titular->fechaNacimiento ?? $this->fechaNacimiento;
            $this->sexo = $titular->sexo ?? $this->sexo;
            // El domicilio del padrón llega como texto: lo intentará casar el geocodificador
            if (! empty($titular->direccionTexto)) {
                $this->domicilio = array_merge(app(SeleccionDomicilio::class)->vacio(), ['texto' => $titular->direccionTexto, 'manual' => true, 'portal_id' => null]);
            }

            $campos = [
                'nombre' => $titular->nombre,
                'apellido1' => $titular->apellido1,
                'apellido2' => $titular->apellido2,
                'fecha_nacimiento' => $titular->fechaNacimiento,
                'sexo' => $titular->sexo,
                'direccion_texto' => $titular->direccionTexto,
            ];
            foreach ($campos as $campo => $valor) {
                if (! empty($valor)) {
                    $this->fuenteCampos[$campo] = 'padron';
                }
            }

            $this->titularProtegidoEnPadron = $titular->protegido;
            $this->convivientesPadron = $resultado->convivientes === [] ? '' : ConvivientesPadronService::cifrar($resultado->convivientes);
            $this->identidadPadron = $this->identidadNormalizada($titular->nombre, $titular->apellido1, (string) $titular->apellido2, (string) $titular->fechaNacimiento, $this->valorDocumento);

            $this->padronEncontrado = true;
            $this->padronConsultado = true;
            $this->fase = 'formulario';
        } else {
            $this->convivientesPadron = '';
            $this->identidadPadron = [];
            $this->padronEncontrado = false;
            $this->padronConsultado = true;
            // Permanece en fase padron para que el profesional seleccione excepción
        }
    }

    /**
     * Registra la excepción de padrón y transiciona al formulario.
     * PSH y VVG solo para quien puede `altaSinPadronProtegida` (`CiudadanoPolicy`, permiso
     * `ciudadano.alta_sin_padron_protegida`).
     *
     * @param string $excepcion psh | vvg | representante | otra
     */
    public function seleccionarExcepcionPadron(string $excepcion): void
    {
        if (! in_array($excepcion, ['psh', 'vvg', 'representante', 'otra'], true)) {
            return;
        }

        // PSH y VVG: `CiudadanoPolicy::altaSinPadronProtegida`; la UI oculta, el servidor rechaza
        if (in_array($excepcion, ['psh', 'vvg'], true)) {
            /** @var User $user */
            $user = auth()->user();
            if (! $user->can('altaSinPadronProtegida', Ciudadano::class)) {
                return;
            }
        }

        $this->excepcionPadron = $excepcion;
        $this->fase = 'formulario';
    }

    /** Valida, normaliza, ejecuta segunda pasada de matching y guarda el ciudadano. */
    public function guardar(): void
    {
        Gate::authorize('create', Ciudadano::class);

        $this->validate($this->rules());

        $datosNormalizados = NormalizadorCiudadano::normalizar([
            'nombre' => $this->nombre,
            'apellido1' => $this->apellido1,
            'apellido2' => $this->apellido2,
            'tipo_documento' => $this->tipoDocumento,
            'valor_documento' => $this->valorDocumento,
            'telefono' => $this->telefono,
            'email' => $this->email,
        ]);

        // Segunda pasada de matching sobre datos completos normalizados
        $idsYaVistos = array_column($this->resultadosBusqueda, 'ciudadanoId');
        $segundaPasada = app(MotorMatching::class)->buscar($datosNormalizados);
        $nuevoBloqueo = $segundaPasada->first(fn ($r) => $r->bloquea && ! in_array($r->ciudadanoId, $idsYaVistos, true));

        if ($nuevoBloqueo !== null) {
            $this->resultadosBusqueda = $segundaPasada->map(fn ($r) => [
                'ciudadanoId' => $r->ciudadanoId,
                'nombreCompleto' => $r->nombreCompleto,
                'documento' => $r->documento,
                'fechaNacimiento' => $r->fechaNacimiento,
                'score' => $r->score,
                'camposCoincidentes' => $r->camposCoincidentes,
                'bloquea' => $r->bloquea,
            ])->all();
            $this->busquedaRealizada = true;
            $this->fase = 'busqueda';

            return;
        }

        // Aplicar valores normalizados al componente
        $this->nombre = $datosNormalizados['nombre'] ?? $this->nombre;
        $this->apellido1 = $datosNormalizados['apellido1'] ?? $this->apellido1;
        $this->apellido2 = $datosNormalizados['apellido2'] ?? $this->apellido2;
        $this->valorDocumento = $datosNormalizados['valor_documento'] ?? $this->valorDocumento;
        $this->telefono = $datosNormalizados['telefono'] ?? $this->telefono;
        $this->email = $datosNormalizados['email'] ?? $this->email;

        $ciudadano = DB::transaction(function () {
            $nivelIdentificacion = NormalizadorCiudadano::nivelIdentificacion($this->valorDocumento, $this->nombre, $this->fechaNacimiento);

            $telefonoHash = ! empty($this->telefono)
                ? hash('sha256', preg_replace('/\s+/', '', $this->telefono))
                : null;
            $emailHash = ! empty($this->email)
                ? hash('sha256', strtolower(trim($this->email)))
                : null;

            $ciudadano = Ciudadano::create([
                'alias' => $this->alias ?: null,
                'nombre' => $this->nombre,
                'apellido1' => $this->apellido1,
                'apellido2' => $this->apellido2 ?: null,
                'fecha_nacimiento' => $this->fechaNacimiento ?: null,
                'sexo' => $this->sexo,
                // Elegido en el callejero (ya normalizado) o escrito a mano; sin domicilio para PSH
                ...app(SeleccionDomicilio::class)->atributos($this->excepcionPadron === 'psh' ? [] : $this->domicilio),
                'telefono' => $this->telefono ?: null,
                'telefono_hash' => $telefonoHash,
                'email' => $this->email ?: null,
                'email_hash' => $emailHash,
                'nivel_identificacion' => $nivelIdentificacion,
                'contexto_alta' => $this->excepcionPadron,
                'es_psh' => $this->excepcionPadron === 'psh',
                'es_vvg' => $this->excepcionPadron === 'vvg',
                'activo' => true,
            ]);

            // El alta VVG deja a la persona protegida al instante (B11), con su registro
            if ($this->excepcionPadron === 'vvg') {
                app(ProteccionCiudadanoService::class)->marcarPorAltaVvg($ciudadano, auth()->user());
            }

            if (! empty($this->valorDocumento)) {
                CiudadanoIdentificador::create([
                    'ciudadano_id' => $ciudadano->id,
                    'tipo' => $this->tipoDocumento,
                    'valor' => $this->valorDocumento,
                    'fecha_inicio' => today()->toDateString(),
                    'verificado' => false,
                    'fuente' => $this->identidadSinCambios() ? 'padron' : 'manual',
                ]);
            }

            return $ciudadano;
        });

        $this->ciudadanoIdCreado = $ciudadano->id;
        $this->fase = $this->hayConvivientesPadron ? 'convivientes' : 'confirmacion';
    }

    /**
     * ¿Hay convivientes del Padrón que enseñar? Sin permiso para gestionarlos o si todos
     * están ocultos (protegidos), el paso no aparece.
     */
    #[Computed]
    public function hayConvivientesPadron(): bool
    {
        if ($this->convivientesPadron === '' || $this->ciudadanoIdCreado === null) {
            return false;
        }

        /** @var User $usuario */
        $usuario = auth()->user();
        $servicio = app(ConvivientesPadronService::class);
        $titular = $this->titularCreado;

        return $titular !== null
            && $servicio->puedeGestionar($usuario, $titular)
            && $servicio->filas($usuario, $titular, ConvivientesPadronService::descifrar($this->convivientesPadron)) !== [];
    }

    /** La persona recién dada de alta: sin Historia Social, el ámbito la filtraría. */
    #[Computed]
    public function titularCreado(): ?Ciudadano
    {
        return $this->ciudadanoIdCreado === null ? null : Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($this->ciudadanoIdCreado);
    }

    /** Solo cuando el Padrón no responde tiene sentido volver a preguntar. */
    #[Computed]
    public function puedeReintentarPadron(): bool
    {
        return $this->estadoPadron === EstadoConsultaPadron::NoDisponible->value;
    }

    /** Al confirmar u omitir los convivientes: los propuestos se olvidan (PAD-5). */
    #[On('convivientes-padron-terminados')]
    public function convivientesTerminados(): void
    {
        if ($this->fase !== 'convivientes') {
            return;
        }
        $this->convivientesPadron = '';
        $this->fase = 'confirmacion';
    }

    /**
     * Persiste la primera demanda, abre la historia si se ha pedido y redirige
     * según la acción elegida.
     *
     * Abrir la historia deja a quien da el alta como profesional de referencia,
     * de modo que el caso aparece en su «Mis casos». Es opcional (el alta nunca
     * abre historia de forma automática: docs/modulo-ciudadania.md) y solo para
     * el rol intervención; el servidor lo comprueba aunque el navegador mande
     * `abrirHistoria = true`. Si no está adscrito a un centro (RN-15), no abre
     * ni redirige: deja el motivo en el error `abrirHistoria`.
     */
    public function confirmarAlta(): void
    {
        if ($this->primeraDemanda !== '' && $this->ciudadanoIdCreado !== null) {
            // El ciudadano recién creado no tiene historia social, por lo que
            // AmbitoUoScope lo filtraría. Se bypasea explícitamente para el alta.
            Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
                ->find($this->ciudadanoIdCreado)
                ?->update(['primera_demanda' => $this->primeraDemanda]);
        }

        if ($this->abrirHistoria && $this->puedeAbrirHistoria && $this->ciudadanoIdCreado !== null) {
            /** @var User $profesional */
            $profesional = auth()->user();

            // Solo se admite un elegido de la lista del reparto; lo demás se ignora (y el servicio lo revalida)
            $elegido = $this->referenciaElegidaId !== null && array_key_exists($this->referenciaElegidaId, $this->profesionalesElegibles)
                ? User::find($this->referenciaElegidaId)
                : null;

            try {
                $historia = $this->conRequisitos(fn (?string $justificacion) => app(AperturaHistoriaService::class)->abrir($this->ciudadanoIdCreado, $profesional, $elegido, $justificacion));
            } catch (\DomainException $e) {
                // RN-15: el alta ya está hecha; sin centro no se abre la historia. Se explica
                // y se deja desmarcar la apertura para terminar.
                $this->addError('abrirHistoria', $e->getMessage());

                return;
            }
            if ($historia === null) {
                return;
            }
            session()->flash('referencia-asignada', $this->textoReferencia($historia));
        }

        match ($this->accionPostAlta) {
            'cita' => $this->redirectRoute('ciudadania.ciudadano.nueva-cita', $this->ciudadanoIdCreado),
            'persona' => $this->redirectRoute('ciudadania.ciudadano.cabecera', $this->ciudadanoIdCreado),
            default => $this->redirectRoute('ciudadania.buscar'),
        };
    }

    // -------------------------------------------------------------------------
    // Helpers privados
    // -------------------------------------------------------------------------

    /**
     * Reglas de validación del formulario de alta.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $esPsh = $this->excepcionPadron === 'psh';

        return [
            'nombre' => $esPsh ? 'nullable|string|max:100' : 'required|string|max:100',
            'apellido1' => $esPsh ? 'nullable|string|max:100' : 'required|string|max:100',
            'apellido2' => 'nullable|string|max:100',
            'fechaNacimiento' => 'nullable|date|before:today',
            'sexo' => ['required', Rule::in(array_keys($this->opcionesSexo))],
            'alias' => $esPsh ? 'required|string|max:200' : 'nullable|string|max:200',
            'tipoDocumento' => 'nullable|string|in:nif,nie,pasaporte',
            'valorDocumento' => ['nullable', 'string', 'max:20', new DocumentoFiscalEspanol($this->tipoDocumento)],
            'domicilio.texto' => 'nullable|string|max:500',
            'domicilio.portal' => 'nullable|string|max:20',
            'domicilio.escalera' => 'nullable|string|max:20',
            'domicilio.piso' => 'nullable|string|max:20',
            'domicilio.puerta' => 'nullable|string|max:20',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'primeraDemanda' => 'nullable|string|max:2000',
        ];
    }

    /** @return array<string, string> */
    private function identidadNormalizada(string $nombre, string $apellido1, string $apellido2, string $fechaNacimiento, string $documento): array
    {
        $datos = NormalizadorCiudadano::normalizar(['nombre' => $nombre, 'apellido1' => $apellido1, 'apellido2' => $apellido2, 'valor_documento' => $documento]);

        return [
            'nombre' => (string) ($datos['nombre'] ?? ''),
            'apellido1' => (string) ($datos['apellido1'] ?? ''),
            'apellido2' => (string) ($datos['apellido2'] ?? ''),
            'fecha_nacimiento' => $fechaNacimiento,
            'documento' => NormalizadorCiudadano::documentoCanonico($documento),
        ];
    }

    private function identidadSinCambios(): bool
    {
        return $this->padronEncontrado && $this->identidadPadron !== []
            && $this->identidadPadron === $this->identidadNormalizada($this->nombre, $this->apellido1, $this->apellido2, $this->fechaNacimiento, $this->valorDocumento);
    }

    /**
     * Si el usuario puede usar las excepciones de padrón protegidas (persona sin hogar, víctima
     * de violencia de género): CiudadanoPolicy::altaSinPadronProtegida, la misma que el servidor.
     */
    #[Computed]
    public function puedeAltaSinPadronProtegida(): bool
    {
        return auth()->user()?->can('altaSinPadronProtegida', Ciudadano::class) ?? false;
    }

    /**
     * Modo de asignación de referencia del centro de quien da el alta. Null si
     * su UO no tiene centro: se comporta como «quien abre».
     */
    #[Computed]
    public function modoReferencia(): ?ModoAsignacionReferenciaCentro
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return app(AperturaHistoriaService::class)->modoDelCentro($usuario);
    }

    /** Si quien abre la historia queda como referencia (centro «quien abre» o sin centro). */
    #[Computed]
    public function referenciaQuienAbre(): bool
    {
        return in_array($this->modoReferencia, [null, ModoAsignacionReferenciaCentro::QuienAbre], true);
    }

    /**
     * Profesionales del reparto del centro entre los que la persona puede elegir
     * (solo en centros de libre elección), como id => nombre.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function profesionalesElegibles(): array
    {
        if ($this->modoReferencia !== ModoAsignacionReferenciaCentro::LibreEleccion) {
            return [];
        }

        $centro = app(CentroDeUsuario::class)->centroActivo(auth()->user());

        return app(PoolReferenciaService::class)->elegibles($centro, today())
            ->mapWithKeys(fn (array $e) => [$e['usuario']->id => $this->nombreProfesional($e['usuario'])])
            ->all();
    }

    /** Texto que informa, tras abrir la historia, de quién ha quedado como referencia y cómo. */
    private function textoReferencia(HistoriaSocial $historia): string
    {
        $referencia = AsignacionProfesional::vigente()->where('historia_id', $historia->id)->with('profesional.profesional')->first();

        if ($referencia === null) {
            return 'Historia social abierta sin profesional de referencia: queda en la bandeja de asignaciones de supervisión.';
        }

        return 'Historia social abierta. Profesional de referencia: '
            .$this->nombreProfesional($referencia->profesional)
            .' ('.mb_strtolower($referencia->origen->label()).').';
    }

    private function nombreProfesional(User $usuario): string
    {
        $profesional = $usuario->profesional;

        return $profesional ? trim("{$profesional->nombre} {$profesional->apellido1}") : $usuario->email;
    }

    /**
     * Indica si quien da el alta puede abrir la historia: rol intervención y
     * permiso de crear historias.
     */
    #[Computed]
    public function puedeAbrirHistoria(): bool
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return $usuario->can('create', HistoriaSocial::class);
    }

    /** Requisitos de abrir la historia de la persona recién dada de alta en el centro activo (consentimientos, §7.3). */
    #[Computed]
    public function requisitosAbrirHistoria(): ?ResultadoVerificacion
    {
        if (! $this->abrirHistoria || ! $this->puedeAbrirHistoria || $this->ciudadanoIdCreado === null) {
            return null;
        }

        $centro = app(CentroDeUsuario::class)->centroActivo(auth()->user());

        return $this->previaRequisitos(
            $centro === null ? null : new ContextoAccion(AccionRequisito::AbrirHistoria, $centro, auth()->user()),
            Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($this->ciudadanoIdCreado),
        );
    }

    /**
     * Valores admitidos para el sexo, del catálogo `ciudadano.sexo` (clave => etiqueta).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function opcionesSexo(): array
    {
        return CatalogoSistema::opcionesParaSelect('ciudadano.sexo');
    }

    public function render(): View
    {
        // Cada rol la ve dentro de su superficie: tramitación con la suya (fase 5 de low hanging fruit)
        return view('ciudadania::livewire.alta-ciudadano')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }
}
