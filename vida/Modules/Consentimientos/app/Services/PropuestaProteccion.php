<?php

namespace Modules\Consentimientos\Services;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Ciudadania\Support\ColectivosCalculados;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\OtorganteConsentimiento;

/**
 * Tras revisar una hoja de la vía del art. 156, a quién se propone proteger (§6.2): el menor titular
 * y la mujer que firmó por esa vía. Lo que consta en la hoja, sin buscar entre sus relaciones. La
 * propuesta no marca a nadie ni condiciona la revisión, que ya está hecha.
 */
class PropuestaProteccion
{
    public function __construct(private readonly ProteccionCiudadanoService $proteccion) {}

    /**
     * Solo quienes el usuario puede ver y marcar ahora, sin repetir.
     *
     * @return Collection<int, Ciudadano>
     */
    public function candidatos(Consentimiento $revisado, User $usuario): Collection
    {
        $hoja = $revisado->codigo_hoja === null
            ? collect([$revisado])
            : Consentimiento::deHoja($revisado->codigo_hoja)->with('otorgantes')->orderBy('id')->get()->toBase();
        $gate = Gate::forUser($usuario);

        $ids = $hoja
            ->filter(fn (Consentimiento $c) => $c->via === ViaAlternativa::Art156 && $c->revisado_at !== null && $gate->allows('revisar', $c))
            ->flatMap(fn (Consentimiento $c) => [
                [$c->titular_id, ColectivosCalculados::MENOR],
                ...$c->otorgantes
                    ->filter(fn (OtorganteConsentimiento $o) => $o->firmo === true && $o->rol_otorgante === RolOtorgante::TitularPatriaPotestad && $o->ciudadano_id !== null)
                    ->map(fn (OtorganteConsentimiento $o) => [$o->ciudadano_id, ColectivosCalculados::MUJER])
                    ->all(),
            ])
            ->unique(fn (array $candidato) => $candidato[0]);

        $personas = Ciudadano::sinAmbito()->whereKey($ids->pluck(0)->all())->get()->keyBy('id');

        return $ids
            ->map(fn (array $candidato) => [$personas->get($candidato[0]), $candidato[1]])
            ->filter(fn (array $c) => $c[0] !== null
                && in_array($c[1], ColectivosCalculados::de($c[0]), true)
                && $gate->allows('view', $c[0])
                && $gate->allows('marcarProtegida', $c[0]))
            ->map(fn (array $c) => $c[0])
            ->values();
    }

    /**
     * Marca a una persona de la propuesta por el circuito de Ciudadanía (§6.3), con todo comprobado
     * de nuevo: quien llama solo aporta un identificador.
     *
     * @throws AuthorizationException Si no está en la propuesta de este usuario, o ya no lo está.
     */
    public function proteger(Consentimiento $revisado, int $personaId, User $usuario, string $motivo): void
    {
        DB::transaction(function () use ($revisado, $personaId, $usuario, $motivo): void {
            // Dos confirmaciones a la vez dejan un solo registro
            Ciudadano::sinAmbito()->whereKey($personaId)->lockForUpdate()->first();

            $persona = $this->candidatos($revisado, $usuario)->firstWhere('id', $personaId)
                ?? throw new AuthorizationException('No puedes marcar la protección de esta persona desde aquí, o ya está marcada.');

            $this->proteccion->marcar($persona, $usuario, $motivo);
        });
    }
}
