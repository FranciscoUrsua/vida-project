<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AmbitoUsuario;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use App\Services\PresentacionPersona;
use App\Services\ResolucionAccesoProtegido;
use App\Support\IdentificadorFiscalEspanol;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Intervencion\Services\EncargosDeUsuario;

/**
 * Pantalla de búsqueda de ciudadanos del interfaz operativo de Intervención.
 *
 * Implementa tres niveles de acceso a los resultados según UO y colectivo:
 *   Nivel 1 (propio): Historia Social en la UO del profesional.
 *   Nivel 2 (otra UO): Historia Social en otra UO sin colectivo protegido.
 *   Nivel 3 (protegido): Ciudadano con colectivo_extra_protegido activo.
 *
 * La acción de cada resultado la deciden las policies, no el rol (R-02 de la ronda 1 de
 * staging): si `HistoriaSocialPolicy::view` lo permite, la Historia Social; si no y
 * `CiudadanoPolicy::view` lo permite, la ficha de la persona; una persona protegida que
 * la policy no deja ver, la solicitud de acceso.
 *
 * Nota: la búsqueda por nombre opera sobre datos cifrados. Se implementa
 * cargando un máximo de 500 registros y filtrando en PHP — es aceptable
 * para el volumen esperado en una UO. Un índice hash búsqueda-eficiente
 * es la solución de producción correcta.
 * TODO: Implementar índice hash determinista para búsqueda de nombre cifrado.
 *
 * @see docs/instrucciones-cli/ui-intervencion-entrega2.md §4
 */
class BuscarCiudadanoPage extends Component
{
    public string $query = '';

    /** Campo de búsqueda: 'nombre' | 'doc' | 'hsu' | 'alias' */
    public string $campoBusqueda = 'nombre';

    /** Fecha de nacimiento (Y-m-d) para acotar la búsqueda por nombre; vacío = sin filtro */
    public string $fechaNacimiento = '';

    /** La búsqueda por nombre no tenía ninguna palabra de 3 letras o más (B15) */
    public bool $terminoCorto = false;

    /** El término tiene forma de DNI o NIE y no es válido (DS-2026-12-26-02). Depende solo del texto, no de los resultados */
    public bool $avisoDocumento = false;

    /** @var array<int, array<string, mixed>> Resultados de la búsqueda */
    public array $resultados = [];

    /** Se ha ejecutado al menos una búsqueda */
    public bool $buscado = false;

    /** Modal de solicitud de acceso visible */
    public bool $modalSolicitud = false;

    /** Ciudadano para el que se solicita acceso */
    public ?int $ciudadanoSolicitudId = null;

    /** Iniciales de la persona protegida de la solicitud abierta (DS-2026-12-12-03). */
    public string $inicialesSolicitud = '';

    public string $justificacion = '';

    // -------------------------------------------------------------------------
    // Búsqueda
    // -------------------------------------------------------------------------

    /**
     * Ejecuta la búsqueda y llena $resultados con los ciudadanos encontrados.
     */
    public function buscar(): void
    {
        $this->buscado = true;
        $this->resultados = [];
        $this->terminoCorto = false;
        $this->avisoDocumento = $this->campoBusqueda === 'doc'
            && IdentificadorFiscalEspanol::parece($this->query)
            && ! IdentificadorFiscalEspanol::esValido($this->query);

        if ($this->campoBusqueda === 'nombre' && ! app(IndiceBusquedaCiudadanos::class)->buscable($this->query, $this->fechaNacimiento)) {
            $this->terminoCorto = trim($this->query) !== '';

            return;
        }

        if ($this->campoBusqueda !== 'nombre' && strlen(trim($this->query)) < 2) {
            return;
        }

        $termino = trim($this->query);

        // Sin `ciudadano.buscar`, el profesional de encargo solo encuentra a las personas de sus
        // encargos (EP-6); las protegidas de encargos cerrados salen enmascaradas (EP-7). El
        // límite va en la consulta, antes del tope de registros de la búsqueda por nombre.
        $limite = $this->personasPermitidas();

        $ciudadanos = match ($this->campoBusqueda) {
            'alias' => $this->buscarPorAlias($termino, $limite),
            'doc', 'hsu' => $this->buscarPorIdentificador($termino, $this->campoBusqueda, $limite),
            default => $this->buscarPorNombre($termino, $limite),
        };

        foreach ($ciudadanos as $ciudadano) {
            $this->resultados[] = $this->resolverResultado($ciudadano);
        }
    }

    /**
     * Personas a las que se limita la búsqueda, o null si no hay límite.
     *
     * Solo hay límite para quien entra por `derivacion.ver_asignadas` sin `ciudadano.buscar`:
     * las personas de sus encargos aceptados o cerrados (EncargosDeUsuario).
     *
     * @return list<int>|null
     */
    private function personasPermitidas(): ?array
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        if ($usuario->can('ciudadano.buscar')) {
            return null;
        }

        return app(EncargosDeUsuario::class)->todasLasPersonaIds($usuario);
    }

    /**
     * Busca ciudadanos cuyo alias contiene el término dado.
     *
     * @param list<int>|null $limite Personas a las que se limita la búsqueda (null: sin límite).
     *
     * @return Collection<int, Ciudadano>
     */
    private function buscarPorAlias(string $termino, ?array $limite): Collection
    {
        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
            ->when($limite !== null, fn ($q) => $q->whereKey($limite))
            ->where('alias', 'ilike', '%'.$termino.'%')
            ->where('activo', true)
            ->limit(50)
            ->get();
    }

    /**
     * Busca por nombre y apellidos en el índice ciego (B15): todas las palabras de 3 letras o
     * más, como palabra o prefijo, y la fecha de nacimiento si se da. Sin tope de registros.
     *
     * @param list<int>|null $limite Personas a las que se limita la búsqueda (null: sin límite).
     *
     * @return Collection<int, Ciudadano>
     */
    private function buscarPorNombre(string $termino, ?array $limite): Collection
    {
        $base = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
            ->when($limite !== null, fn ($q) => $q->whereKey($limite))
            ->where('activo', true);

        return app(IndiceBusquedaCiudadanos::class)->buscar($base, $termino, $this->fechaNacimiento ?: null);
    }

    /**
     * Busca por documento de identidad o por NI-HSU-CM, por coincidencia exacta.
     *
     * Compara el hash de `ciudadano_identificadores` (el valor está cifrado), sin
     * filtrar por UO: cada resultado pasa después por resolverResultado(), que deja
     * en nivel 3 sin datos a un colectivo protegido que la policy no deja ver.
     * Cuentan también los documentos anteriores (con fecha de fin): un número antiguo
     * sigue identificando a la persona. 'doc' admite cualquier tipo; 'hsu', solo NI-HSU-CM.
     *
     * @param string $termino Texto introducido, ya sin espacios alrededor.
     * @param string $tipo 'doc' | 'hsu'
     * @param list<int>|null $limite Personas a las que se limita la búsqueda (null: sin límite).
     *
     * @return Collection<int, Ciudadano>
     */
    private function buscarPorIdentificador(string $termino, string $tipo, ?array $limite): Collection
    {
        $ids = CiudadanoIdentificador::query()
            ->where('valor_hash', CiudadanoIdentificador::hashDe(trim($termino)))
            ->when($tipo === 'hsu', fn ($q) => $q->where('tipo', CiudadanoIdentificador::TIPO_NI_HSU_CM))
            ->distinct()
            ->pluck('ciudadano_id');

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
            ->whereKey($ids)
            ->when($limite !== null, fn ($q) => $q->whereKey($limite))
            ->where('activo', true)
            ->limit(50)
            ->get();
    }

    /**
     * Resuelve el nivel de acceso y construye los datos de un resultado.
     *
     *
     * @return array<string, mixed>
     */
    private function resolverResultado(Ciudadano $ciudadano): array
    {
        // Colectivo protegido que la policy no deja ver → nivel 3 sin datos personales:
        // solo consta que existe una restricción y se ofrece solicitar acceso (CLAUDE.md §3)
        if (! PresentacionPersona::visible($ciudadano, auth()->user())) {
            return [
                'ciudadano_id' => $ciudadano->id,
                'accion' => 'solicitar_acceso',
                'nombre' => null,
                // Solo las iniciales, para confirmar a quién se pide acceso (DS-2026-12-12-03)
                'iniciales' => PresentacionPersona::iniciales($ciudadano),
                'alias' => null,
                'nivel' => 3,
                'historia_id' => null,
                // No se expone domicilio para ciudadanos protegidos (principio 3.7)
                'domicilio' => null,
            ];
        }

        // Buscar Historia Social más reciente
        $historia = HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)
            ->where('ciudadano_id', $ciudadano->id)
            ->where('estado', '!=', 'cerrada')
            ->latest()
            ->first();

        // Nivel 1 si gestiona la historia (ámbito por las dos jerarquías y RN-17), como las policies
        $nivel = 1;
        if ($historia !== null && ! app(AmbitoUsuario::class)->gestionaHistoria(Auth::user(), $historia)) {
            $nivel = 2;
        }

        return [
            'ciudadano_id' => $ciudadano->id,
            'accion' => $this->accionDe($ciudadano),
            'nombre' => $ciudadano->nombre.' '.$ciudadano->apellido1.($ciudadano->apellido2 ? ' '.$ciudadano->apellido2 : ''),
            'alias' => $ciudadano->alias,
            'nivel' => $nivel,
            'historia_id' => $historia?->id,
            'domicilio' => $ciudadano->colectivo_extra_protegido ? null : null, // cifrado, TODO: mostrar si nivel 1
        ];
    }

    /**
     * Acción que se ofrece en un resultado visible.
     *
     * - `persona`: la cabecera de la persona, para todos los roles (C7 de la cabecera de la
     *   persona, 30 nov 2026; sustituye la regla de la ronda 1, que elegía entre Historia Social
     *   y ficha). Desde la cabecera, cada botón aparece solo si el usuario puede usarlo, y abrir
     *   una Historia Social de otra UO la audita la propia Historia.
     * - `ninguna`: la policy no deja ver a la persona.
     *
     * @param Ciudadano $ciudadano Persona del resultado.
     */
    private function accionDe(Ciudadano $ciudadano): string
    {
        return Auth::user()->can('view', $ciudadano) ? 'persona' : 'ninguna';
    }

    // -------------------------------------------------------------------------
    // Solicitud de acceso (nivel 3)
    // -------------------------------------------------------------------------

    /**
     * Abre el modal de solicitud de acceso para un ciudadano protegido.
     *
     * @param int $ciudadanoId ID del ciudadano protegido.
     */
    public function abrirModalSolicitud(int $ciudadanoId): void
    {
        $this->ciudadanoSolicitudId = $ciudadanoId;
        // De los resultados de la búsqueda, no de la BD: un id ajeno a ella no revela nada
        $resultado = collect($this->resultados)->firstWhere('ciudadano_id', $ciudadanoId);
        $this->inicialesSolicitud = (string) ($resultado['iniciales'] ?? '');
        $this->justificacion = '';
        $this->modalSolicitud = true;
    }

    /**
     * Cierra el modal sin enviar.
     */
    public function cerrarModalSolicitud(): void
    {
        $this->modalSolicitud = false;
        $this->ciudadanoSolicitudId = null;
        $this->inicialesSolicitud = '';
        $this->justificacion = '';
    }

    /**
     * Crea la solicitud de acceso a un ciudadano protegido.
     *
     * La registra y avisa a quien la resuelve ResolucionAccesoProtegido::solicitar() (RN-18).
     *
     * @param int $ciudadanoId ID del ciudadano protegido.
     * @param string $justificacion Justificación profesional de acceso.
     */
    public function solicitarAcceso(int $ciudadanoId, string $justificacion): void
    {
        try {
            app(ResolucionAccesoProtegido::class)->solicitar(Auth::user(), $ciudadanoId, $justificacion);
        } catch (\DomainException $e) {
            $this->addError('justificacion', $e->getMessage());

            return;
        }

        $this->modalSolicitud = false;
        $this->ciudadanoSolicitudId = null;
        $this->justificacion = '';
    }

    /**
     * Renderiza la pantalla de búsqueda de ciudadanos.
     */
    public function render(): View
    {
        // Cada rol la ve dentro de su superficie: tramitación con la suya (fase 5 de low hanging fruit)
        return view('intervencion::livewire.buscar-ciudadano-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }
}
