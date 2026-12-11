<?php

namespace Modules\Encuestas\Http\Livewire;

use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaPregunta;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Support\FolioGenerator;
use Modules\Encuestas\Support\OpcionesContexto;

/**
 * Grabar una encuesta de papel o de entrevista (paso 6.2) en el centro activo: canal, folio,
 * quién responde, contexto y preguntas de la versión vigente; resumen antes de guardar (RN-12).
 *
 * Anonimato (RN-05): el estado vive solo en el componente, nunca en sesión ni caché; tras guardar
 * no se muestra ni se conserva ningún identificador. Cada respuesta es un grupo de radios con un
 * valor o `nsnc`, y hay que marcar uno en cada pregunta para pasar al resumen: una sin nada puede
 * ser un olvido al grabar (DS-2026-12-11-01).
 *
 * @property-read Centro $centro
 * @property-read Collection<int, EncuestaPregunta> $preguntas
 * @property-read array{prestaciones: array<string, string>, actividades: array<string, string>} $opciones
 */
class GrabarEncuestaPage extends Component
{
    public const NSNC = 'nsnc';

    public string $canal = 'papel';

    public string $folio = '';

    public string $responde = '';

    public string $contexto = '';

    /** @var array<string, string> Valor marcado por código de pregunta. */
    public array $respuestas = [];

    public bool $enResumen = false;

    public bool $guardada = false;

    public function mount(): void
    {
        Gate::authorize('encuestas-recoger');
    }

    #[Computed]
    public function centro(): Centro
    {
        return app(CentroDeUsuario::class)->centroActivo(Auth::user()) ?? abort(403);
    }

    /** @return Collection<int, EncuestaPregunta> */
    #[Computed]
    public function preguntas(): Collection
    {
        return EncuestaVersion::vigente()->first()?->preguntas()->get() ?? new Collection;
    }

    /** @return array{prestaciones: array<string, string>, actividades: array<string, string>} */
    #[Computed]
    public function opciones(): array
    {
        return OpcionesContexto::de($this->centro);
    }

    public function updatedCanal(): void
    {
        $this->folio = '';
        $this->resetErrorBag('folio');
    }

    /** Normaliza el folio al salir del campo y avisa si no es válido. */
    public function updatedFolio(): void
    {
        $this->resetErrorBag('folio');
        if (trim($this->folio) !== '' && ($error = $this->errorFolio()) !== null) {
            $this->addError('folio', $error);
        }
    }

    public function continuar(): void
    {
        $this->guardada = false;
        $errorFolio = $this->canal === CanalEncuesta::Papel->value ? $this->errorFolio() : null;
        $sinMarcar = $this->erroresSinMarcar();

        try {
            $this->validate([
                'canal' => ['required', 'in:'.CanalEncuesta::Papel->value.','.CanalEncuesta::Entrevista->value],
                'responde' => ['required', 'in:'.QuienResponde::PersonaAtendida->value.','.QuienResponde::FamiliarCuidador->value],
            ], ['responde.required' => 'Indica quién responde.']);
        } catch (ValidationException $e) {
            // Todos los errores a la vez: también el del folio y las preguntas sin marcar
            if ($errorFolio !== null) {
                $e->validator->errors()->add('folio', $errorFolio);
            }
            foreach ($sinMarcar as $clave => $mensaje) {
                $e->validator->errors()->add($clave, $mensaje);
            }
            throw $e;
        }

        if ($errorFolio !== null) {
            $this->addError('folio', $errorFolio);
        }
        foreach ($sinMarcar as $clave => $mensaje) {
            $this->addError($clave, $mensaje);
        }
        if ($errorFolio !== null || $sinMarcar !== []) {
            return;
        }

        $this->enResumen = true;
    }

    public function corregir(): void
    {
        $this->enResumen = false;
    }

    public function confirmar(): void
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        try {
            app(GrabacionService::class)->grabar($this->centro, $this->datos(), $usuario);
        } catch (DomainException $e) {
            $this->enResumen = false;
            $this->addError('grabar', $e->getMessage());

            return;
        }

        // Formulario limpio con el mismo canal, para la hoja siguiente
        $this->reset('folio', 'responde', 'contexto', 'respuestas', 'enResumen');
        $this->guardada = true;
    }

    /** Texto del valor marcado, para el resumen: las vacías, como NS/NC. */
    public function textoRespuesta(EncuestaPregunta $pregunta): string
    {
        $valor = $this->respuestas[$pregunta->codigo] ?? '';

        return match (true) {
            $valor === '' || $valor === self::NSNC => 'NS/NC',
            $pregunta->tipo === TipoPregunta::SiNo => $valor === 'si' ? 'Sí' : 'No',
            $pregunta->tipo === TipoPregunta::OpcionUnica => collect($pregunta->opciones)->firstWhere('valor', $valor)['etiqueta'] ?? $valor,
            default => $valor,
        };
    }

    /** @return list<array{valor: string, etiqueta: string}> Opciones de una pregunta que no es de escala. */
    public function opcionesDe(EncuestaPregunta $pregunta): array
    {
        return $pregunta->tipo === TipoPregunta::SiNo
            ? [['valor' => 'si', 'etiqueta' => 'Sí'], ['valor' => 'no', 'etiqueta' => 'No']]
            : $pregunta->opciones ?? [];
    }

    public function render(): View
    {
        return view('encuestas::livewire.grabar-encuesta-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Un error por pregunta sin valor ni NS/NC, más uno general para el aviso de arriba.
     *
     * @return array<string, string>
     */
    private function erroresSinMarcar(): array
    {
        $errores = [];
        foreach ($this->preguntas as $pregunta) {
            if (($this->respuestas[$pregunta->codigo] ?? '') === '') {
                $errores['respuestas.'.$pregunta->codigo] = 'Marca un valor o NS/NC.';
            }
        }
        if ($errores !== []) {
            $errores['preguntas'] = count($errores) === 1
                ? 'Hay una pregunta sin marcar. Si en la hoja está en blanco, marca NS/NC.'
                : 'Hay '.count($errores).' preguntas sin marcar. Si en la hoja están en blanco, marca NS/NC.';
        }

        return $errores;
    }

    /** Deja el folio normalizado y con guiones; devuelve el error si falta o no es válido. */
    private function errorFolio(): ?string
    {
        if (trim($this->folio) === '') {
            return 'Escribe el folio de la hoja.';
        }

        $codigo = FolioGenerator::normalizar($this->folio);
        if ($codigo === null) {
            return 'Folio no válido: revisa el código de la hoja.';
        }
        $this->folio = FolioGenerator::formatear($codigo);

        return null;
    }

    private function datos(): DatosGrabacion
    {
        [$prestacion, $actividad] = OpcionesContexto::ids($this->contexto);
        $marcadas = array_filter($this->respuestas, fn ($v) => $v !== '');

        return new DatosGrabacion(
            canal: CanalEncuesta::tryFrom($this->canal) ?? throw new DomainException('Elige el canal.'),
            responde: QuienResponde::tryFrom($this->responde) ?? throw new DomainException('Indica quién responde.'),
            folio: $this->canal === CanalEncuesta::Papel->value ? $this->folio : null,
            prestacionId: $prestacion,
            actividadId: $actividad,
            respuestas: array_filter($marcadas, fn ($v) => $v !== self::NSNC),
            nsnc: array_keys(array_filter($marcadas, fn ($v) => $v === self::NSNC)),
        );
    }
}
