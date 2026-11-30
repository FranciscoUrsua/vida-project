<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use App\Support\Fichas\ValorCampo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Modules\Agenda\Services\Citas\ResumenCita;
use Modules\Escalas\Models\PaseEscala;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Models\Ficha;

/**
 * Línea de tiempo de la Historia Social: los apuntes visibles para el usuario, el filtro por tipo
 * y el detalle de solo lectura de cada apunte (páginas grandes, fase 5).
 *
 * La página que lo monta ya auditó la apertura del expediente: este componente autoriza la
 * historia en cada petición con `AccesoExpediente` sin registrar otra lectura (PG-3). Se refresca
 * con el evento `actuacion-registrada`, que emiten las herramientas tras guardar.
 *
 * Restricción de dominio (CLAUDE.md §3): una anotación privada solo la ve su autor, sin
 * excepciones de rol ni jerarquía. La lista sale del scope `visiblesParaUsuario` y el detalle solo
 * se abre sobre esa lista, así que ni el cuerpo ni un recorte de una privada ajena llegan a la vista.
 *
 * @property-read HistoriaSocial $historia
 * @property-read Collection<int, Apunte> $apuntes
 */
class TimelineHistoriaSocial extends Component
{
    /** Filtros del timeline: clave del filtro => tipo de apunte. «todos» no filtra. */
    private const FILTROS = [
        'plan' => TipoApunte::PlanIntervencion,
        'entrevista' => TipoApunte::Entrevista,
        'anotacion' => TipoApunte::Anotacion,
        'derivacion' => TipoApunte::Derivacion,
        'gestion' => TipoApunte::GestionCoordinacion,
        'valoracion' => TipoApunte::Valoracion,
        'escala' => TipoApunte::Escala,
    ];

    /** Historia Social cuyo timeline se pinta. */
    #[Locked]
    public int $historiaId;

    /** Etiqueta del filtro de planes: el nombre corto del plan de la UO de la historia (PG-2). */
    #[Locked]
    public string $etiquetaPlan = 'Plan';

    /** Tipo de apunte que sugiere la herramienta activa de la página; no filtra solo. */
    #[Reactive]
    public ?string $filtroSugerido = null;

    /** Filtro aplicado: 'todos' o una clave de FILTROS. */
    public string $filtroHS = 'todos';

    /** ID del apunte cuyo detalle se muestra. */
    public ?int $modalApunteId = null;

    /** Valor del enum TipoApunte del apunte en el detalle. */
    public ?string $modalApunteTipo = null;

    /** @var array<string, mixed> Datos del apunte para el detalle (serializables). */
    public array $modalApunteDatos = [];

    /** Si el detalle del apunte está abierto. */
    public bool $modalApunteAbierto = false;

    /**
     * Historia que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     * En las peticiones siguientes es null y el componente vuelve a autorizar (PG-3).
     */
    protected ?HistoriaSocial $historiaAutorizada = null;

    /**
     * Recibe la historia ya autorizada por la página y, si se entra con ?apunte=, abre su detalle.
     *
     * @param HistoriaSocial|null $historia Historia autorizada por la página en esta petición.
     * @param int|null $apunteInicial Apunte cuyo detalle se abre al montar (enlace de un encargo, EA-12).
     *
     * @return void
     */
    public function mount(?HistoriaSocial $historia = null, ?int $apunteInicial = null): void
    {
        // Sin la página delante (montaje directo) se autoriza aquí: 403 si no la puede leer
        $this->historiaAutorizada = $historia?->id === $this->historiaId
            ? $historia
            : app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);

        if ($apunteInicial !== null) {
            $this->verApunte($apunteInicial);
        }
    }

    /**
     * Historia Social autorizada por la policy en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return HistoriaSocial
     */
    #[Computed]
    public function historia(): HistoriaSocial
    {
        return $this->historiaAutorizada
            ?? app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Apuntes visibles de la Historia Social con el filtro aplicado, del más reciente al más antiguo.
     *
     * @return Collection<int, Apunte>
     */
    #[Computed]
    public function apuntes(): Collection
    {
        $query = Apunte::withoutGlobalScopes()
            ->where('historia_id', $this->historia->id)
            // Anotaciones privadas: solo las del propio autor (restricción de dominio)
            ->visiblesParaUsuario(Auth::id())
            // La marca del encargo (EA-6) necesita el área y el centro del encargo
            ->with(['autor.profesional', 'derivacion.area', 'derivacion.centroDestino'])
            ->latest();

        if (isset(self::FILTROS[$this->filtroHS])) {
            $query->where('tipo', self::FILTROS[$this->filtroHS]);
        }

        return $query->get();
    }

    /**
     * Filtros para la barra del timeline (clave => etiqueta).
     *
     * @return array<string, string>
     */
    public function filtros(): array
    {
        return [
            'todos' => 'Todos',
            'plan' => $this->etiquetaPlan,
            'entrevista' => 'Entrevista',
            'anotacion' => 'Anotación',
            'derivacion' => 'Derivación',
            'gestion' => 'Gestión',
            'valoracion' => 'Valoración',
            'escala' => 'Escala',
        ];
    }

    /**
     * Aplica un filtro del timeline; una clave desconocida vuelve a «todos».
     *
     * @param string $filtro Clave del filtro.
     *
     * @return void
     */
    public function setFiltroHS(string $filtro): void
    {
        $this->filtroHS = isset(self::FILTROS[$filtro]) ? $filtro : 'todos';
        unset($this->apuntes);
    }

    /**
     * Vuelve a leer los apuntes tras registrar una actuación en la Historia Social.
     *
     * @return void
     */
    #[On('actuacion-registrada')]
    public function refrescar(): void
    {
        unset($this->apuntes);
    }

    /**
     * Abre el detalle de un apunte en solo lectura (el pasado es inmutable: nunca se ofrece edición).
     * Solo lo busca en el timeline visible, así que una anotación privada ajena no se abre.
     *
     * @param int $apunteId ID del apunte.
     *
     * @return void
     */
    public function verApunte(int $apunteId): void
    {
        $apunte = Apunte::withoutGlobalScopes()
            ->where('historia_id', $this->historia->id)
            ->visiblesParaUsuario(Auth::id())
            ->with('autor.profesional')
            ->find($apunteId);

        if ($apunte === null) {
            return;
        }

        $this->modalApunteId = $apunte->id;
        $this->modalApunteTipo = $apunte->tipo->value;
        $this->modalApunteDatos = [
            'fecha' => $apunte->fecha->format('d/m/Y').' '.$apunte->created_at->format('H:i'),
            'autor' => $apunte->autor?->nombreVisible() ?? '—',
            'contenido' => $apunte->contenido,
            'tipo_label' => $apunte->tipo->label(),
        ] + $this->detalleEscala($apunte) + $this->detalleValoracion($apunte) + [
            // Sección Cita / Coordinación: solo en el detalle, no en el resumen (docs/modulo-citas.md §5)
            'cita' => app(ResumenCita::class)->deApunte($apunte),
            'coordinacion' => app(ResumenCita::class)->coordinacion($apunte),
        ];

        $this->modalApunteAbierto = true;
    }

    /**
     * Cierra el detalle del apunte.
     *
     * @return void
     */
    public function cerrarModalApunte(): void
    {
        $this->modalApunteAbierto = false;
        $this->modalApunteId = null;
        $this->modalApunteDatos = [];
    }

    /**
     * Renderiza el timeline.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.timeline-historia-social');
    }

    /**
     * Puntuación y secciones del pase de un apunte de escala; vacío para otros tipos.
     *
     * @param Apunte $apunte
     *
     * @return array<string, mixed>
     */
    private function detalleEscala(Apunte $apunte): array
    {
        if ($apunte->tipo !== TipoApunte::Escala || ! $apunte->apuntable_id) {
            return [];
        }

        $pase = PaseEscala::with('tipoEscala')->find($apunte->apuntable_id);

        return $pase === null ? [] : [
            'escala_nombre' => $pase->tipoEscala?->nombre,
            'escala_score' => $pase->score_total,
            'escala_interpretacion' => $pase->interpretacion_codigo,
            'escala_secciones' => $pase->scores_seccion ?? [],
        ];
    }

    /**
     * Campos y notas de la ficha de un apunte de valoración, con el enlace a la ficha completa;
     * vacío para otros tipos.
     *
     * @param Apunte $apunte
     *
     * @return array<string, mixed>
     */
    private function detalleValoracion(Apunte $apunte): array
    {
        if ($apunte->tipo !== TipoApunte::Valoracion || ! $apunte->apuntable_id) {
            return [];
        }

        $ficha = Ficha::find($apunte->apuntable_id);

        if ($ficha === null) {
            return [];
        }

        $campos = $ficha->schema_snapshot['campos'] ?? [];
        $datos = $ficha->datos ?? [];

        return [
            'ficha_url' => route('intervencion.ficha.show', ['historia' => $this->historiaId, 'ficha' => $ficha->id]),
            'ficha_campos' => collect(is_array($campos) ? $campos : [])
                ->filter(fn (mixed $c): bool => is_array($c))
                ->map(fn (array $c): array => [
                    'etiqueta' => $c['etiqueta'] ?? $c['id'],
                    'tipo' => $c['tipo'] ?? 'texto',
                    'valor' => $datos[$c['id']] ?? null,
                    'texto' => ValorCampo::mostrar($c, $datos[$c['id']] ?? null),
                    'unidad' => $c['unidad'] ?? null,
                ])
                ->values()
                ->all(),
            'ficha_notas' => $ficha->notas,
        ];
    }
}
