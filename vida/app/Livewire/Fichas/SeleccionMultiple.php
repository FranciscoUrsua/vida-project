<?php

namespace App\Livewire\Fichas;

use App\Models\CatalogoSistema;
use App\Support\Fichas\ValidadorDatosFicha;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/**
 * Campo de ficha de selección múltiple (RN-PFE-10 a 12): casillas con 12 opciones o menos,
 * selector con búsqueda si son más; «Otros» con su «Especifique» si el campo lo permite.
 *
 * Comparte con el formulario el valor completo `{"seleccion": [...], "otro": ?string}` (D5).
 * Elegir aquí no valida nada: el servicio que guarda la ficha lo comprueba
 * (`ValidadorDatosFicha`), por si la petición llega forjada.
 *
 * @property-read array<string, string> $opciones
 * @property-read list<array{valor: string, etiqueta: string}> $resultados
 */
class SeleccionMultiple extends Component
{
    /** Hasta cuántas opciones se muestran como casillas (RN-PFE-11). */
    public const MAX_CASILLAS = 12;

    private const MAX_RESULTADOS = 20;

    /** @var array<string, mixed>|null */
    #[Modelable]
    public ?array $valor = null;

    /** @var array<string, mixed> Definición del campo (del schema con el que se registra la ficha). */
    #[Locked]
    public array $campo = [];

    public string $idCampo = 'seleccion';

    public bool $deshabilitado = false;

    /** @var list<string> */
    public array $seleccion = [];

    public string $otro = '';

    public string $busqueda = '';

    public function mount(): void
    {
        $seleccion = $this->valor['seleccion'] ?? [];
        $this->seleccion = is_array($seleccion) ? array_values(array_map('strval', $seleccion)) : [];
        $this->otro = (string) ($this->valor['otro'] ?? '');
    }

    /**
     * Opciones del campo, [valor => etiqueta], sin «Otros».
     *
     * @return array<string, string>
     */
    #[Computed]
    public function opciones(): array
    {
        if (($this->campo['origen'] ?? null) === 'catalogo') {
            return array_map('strval', CatalogoSistema::elegiblesEnCampo($this->campo)->pluck('etiqueta', 'clave')->all());
        }

        $opciones = [];
        foreach (is_array($this->campo['opciones'] ?? null) ? $this->campo['opciones'] : [] as $opcion) {
            if (is_array($opcion) && isset($opcion['valor'])) {
                $opciones[(string) $opcion['valor']] = (string) ($opcion['etiqueta'] ?? $opcion['valor']);
            }
        }

        return $opciones;
    }

    public function conCasillas(): bool
    {
        return count($this->opciones) <= self::MAX_CASILLAS;
    }

    public function permiteOtro(): bool
    {
        return ! empty($this->campo['permite_otro']);
    }

    public function otroMarcado(): bool
    {
        return in_array(ValidadorDatosFicha::VALOR_OTRO, $this->seleccion, true);
    }

    /**
     * Opciones no elegidas que casan con la búsqueda (por etiqueta, sin acentos).
     *
     * @return list<array{valor: string, etiqueta: string}>
     */
    #[Computed]
    public function resultados(): array
    {
        $texto = $this->normalizar($this->busqueda);
        if ($texto === '') {
            return [];
        }

        $resultados = [];
        foreach ($this->opciones as $valor => $etiqueta) {
            if (! in_array($valor, $this->seleccion, true) && str_contains($this->normalizar($etiqueta), $texto)) {
                $resultados[] = ['valor' => $valor, 'etiqueta' => $etiqueta];
            }
            if (count($resultados) >= self::MAX_RESULTADOS) {
                break;
            }
        }

        return $resultados;
    }

    public function anadir(string $valor): void
    {
        if ($this->deshabilitado || ! array_key_exists($valor, $this->opciones) || in_array($valor, $this->seleccion, true)) {
            return;
        }

        $this->seleccion[] = $valor;
        $this->busqueda = '';
        $this->sincronizar();
    }

    public function quitar(string $valor): void
    {
        if ($this->deshabilitado) {
            return;
        }

        $this->seleccion = array_values(array_filter($this->seleccion, fn (string $v) => $v !== $valor));
        $this->sincronizar();
    }

    public function updatedSeleccion(): void
    {
        $this->seleccion = array_values(array_unique(array_map('strval', $this->seleccion)));
        $this->sincronizar();
    }

    public function updatedOtro(): void
    {
        $this->sincronizar();
    }

    public function render(): View
    {
        return view('livewire.fichas.seleccion-multiple');
    }

    /** Pasa al formulario el valor en el formato que se guarda; «Otros» sin marcar no lleva texto. */
    private function sincronizar(): void
    {
        $otro = trim($this->otro);
        $this->valor = [
            'seleccion' => $this->seleccion,
            'otro' => $this->otroMarcado() && $otro !== '' ? $otro : null,
        ];
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }
}
