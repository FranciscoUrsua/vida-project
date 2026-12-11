<?php

namespace Modules\Encuestas\Http\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Services\FolioService;
use Modules\Encuestas\Services\GestionRecogidaService;
use Modules\Encuestas\Support\CentrosEncuestas;

/**
 * Gestión de la recogida (paso 6.3, §7.2 del diseño): recuentos de los últimos 12 meses, detalle
 * por profesional del mes elegido y folios pendientes con su anulación. Sin ningún resultado de
 * satisfacción. La UO superior elige centro y lo ve en lectura: el botón «Anular» sale de la
 * policy de cada folio y el servicio vuelve a autorizar.
 *
 * @phpstan-import-type FilaMes from GestionRecogidaService
 * @phpstan-import-type FilaProfesional from GestionRecogidaService
 *
 * @property-read Collection<int, Centro> $centros
 * @property-read Centro $centro
 * @property-read Collection<int, FilaMes> $resumen
 * @property-read Collection<int, FilaProfesional> $profesionales
 * @property-read EloquentCollection<int, EncuestaFolio> $pendientes
 * @property-read int $totalPendientes
 */
class GestionRecogidaPage extends Component
{
    public const MESES = 12;

    public const MAXIMO_PENDIENTES = 200;

    #[Url(as: 'centro')]
    public ?int $centroId = null;

    /** Mes del detalle por profesional (Y-m). */
    #[Url]
    public string $mes = '';

    public ?int $anulandoId = null;

    public string $motivo = '';

    public ?string $aviso = null;

    public function mount(): void
    {
        abort_if($this->centros->isEmpty(), 403);
        if (preg_match('/^\d{4}-\d{2}$/', $this->mes) !== 1) {
            $this->mes = today()->format('Y-m');
        }
    }

    /** @return Collection<int, Centro> */
    #[Computed]
    public function centros(): Collection
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        return CentrosEncuestas::gestionables($usuario);
    }

    #[Computed]
    public function centro(): Centro
    {
        $activo = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return $this->centros->firstWhere('id', $this->centroId)
            ?? $this->centros->firstWhere('id', $activo?->id)
            ?? $this->centros->first()
            ?? abort(403);
    }

    /** @return Collection<int, FilaMes> */
    #[Computed]
    public function resumen(): Collection
    {
        $hasta = CarbonImmutable::today()->startOfMonth();

        return app(GestionRecogidaService::class)
            ->resumenMensual($this->centro, $hasta->subMonths(self::MESES - 1), $hasta, $this->usuario())
            ->reverse()->values();
    }

    /** @return Collection<int, FilaProfesional> */
    #[Computed]
    public function profesionales(): Collection
    {
        return app(GestionRecogidaService::class)->porProfesional($this->centro, $this->mesElegido(), $this->usuario());
    }

    /** @return EloquentCollection<int, EncuestaFolio> Los más antiguos primero. */
    #[Computed]
    public function pendientes(): EloquentCollection
    {
        return EncuestaFolio::query()
            ->where('centro_id', $this->centro->id)
            ->where('estado', EstadoFolio::Pendiente->value)
            ->with('centro')
            ->orderBy('periodo_impresion')->orderBy('id')
            ->limit(self::MAXIMO_PENDIENTES)
            ->get();
    }

    #[Computed]
    public function totalPendientes(): int
    {
        return EncuestaFolio::query()->where('centro_id', $this->centro->id)->where('estado', EstadoFolio::Pendiente->value)->count();
    }

    public function updatedCentroId(): void
    {
        $this->cancelarAnulacion();
        $this->aviso = null;
    }

    public function pedirAnulacion(int $folioId): void
    {
        $this->anulandoId = $folioId;
        $this->motivo = '';
        $this->aviso = null;
        $this->resetErrorBag();
    }

    public function cancelarAnulacion(): void
    {
        $this->reset('anulandoId', 'motivo');
        $this->resetErrorBag();
    }

    public function anular(): void
    {
        $folio = EncuestaFolio::query()->where('centro_id', $this->centro->id)->find($this->anulandoId) ?? abort(404);

        try {
            app(FolioService::class)->anular($folio, $this->motivo, $this->usuario());
        } catch (DomainException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->cancelarAnulacion();
        $this->aviso = 'Folio anulado.';
        unset($this->resumen, $this->pendientes, $this->totalPendientes);
    }

    /** «dic 2026»: abreviatura sin punto, como en el resto de la aplicación (design system). */
    public function etiquetaMes(string $periodo): string
    {
        return str_replace('.', '', CarbonImmutable::parse($periodo)->locale('es')->isoFormat('MMM YYYY'));
    }

    /** @return array<string, string> Los últimos 12 meses (Y-m => etiqueta), el actual primero. */
    public function mesesElegibles(): array
    {
        $meses = [];
        for ($i = 0; $i < self::MESES; $i++) {
            $mes = CarbonImmutable::today()->startOfMonth()->subMonths($i);
            $meses[$mes->format('Y-m')] = $this->etiquetaMes($mes->toDateString());
        }

        return $meses;
    }

    public function render(): View
    {
        return view('encuestas::livewire.gestion-recogida-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    private function mesElegido(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->mes) ?: CarbonImmutable::today()->startOfMonth();
    }

    private function usuario(): User
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        return $usuario;
    }
}
