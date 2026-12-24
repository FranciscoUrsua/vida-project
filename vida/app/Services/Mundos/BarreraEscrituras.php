<?php

namespace App\Services\Mundos;

use Closure;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobPopping;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;

/** DS-2026-12-23-07: coordina los escritores ordinarios de los destinos habilitados. */
final class BarreraEscrituras
{
    private ?Closure $cola = null;

    /** @var array<string, list<Closure>> */
    private array $comandos = [];

    /** @var array<int, Closure> */
    private array $tareas = [];

    public function __construct(private readonly ExclusionOperaciones $exclusion, private readonly DestinoMundos $destino) {}

    public function activa(): bool
    {
        return ! app()->isProduction() && (bool) config('vida.mundos.destructivos');
    }

    /** @return Closure(): mixed */
    public function entrar(): Closure
    {
        if (! $this->activa() || $this->exclusion->exclusivoEnCurso()) {
            return static fn () => null;
        }

        return $this->exclusion->adquirirCompartido($this->destino->recursos());
    }

    public function registrar(): void
    {
        Event::listen(Looping::class, function (): ?bool {
            $this->salirCola();
            try {
                $this->cola = $this->entrar();
            } catch (\Throwable) {
                return false;
            }

            return null;
        });
        Event::listen(JobPopping::class, function (): void {
            $this->cola ??= $this->entrar();
        });
        Event::listen(JobAttempted::class, fn () => $this->salirCola());

        Event::listen(CommandStarting::class, function (CommandStarting $evento): void {
            if (in_array($evento->command, [
                'schedule:run', 'schedule:work', 'queue:work', 'queue:listen',
                'demo:load', 'demo:reset', 'vida:municipio:cargar', 'vida:instantanea:crear', 'vida:instantanea:restaurar',
                'vida:mundos:procesar', 'vida:mundos:destino',
            ], true)) {
                return;
            }
            $this->comandos[$evento->command][] = $this->entrar();
        });
        Event::listen(CommandFinished::class, function (CommandFinished $evento): void {
            if (! empty($this->comandos[$evento->command])) {
                array_pop($this->comandos[$evento->command])();
            }
        });
        Event::listen(ScheduledTaskStarting::class, function (ScheduledTaskStarting $evento): void {
            if ($evento->task->description !== 'mundos:procesar') {
                $this->tareas[spl_object_id($evento->task)] = $this->entrar();
            }
        });
        Event::listen([ScheduledTaskFinished::class, ScheduledTaskFailed::class], function (ScheduledTaskFinished|ScheduledTaskFailed $evento): void {
            $id = spl_object_id($evento->task);
            if (isset($this->tareas[$id])) {
                ($this->tareas[$id])();
                unset($this->tareas[$id]);
            }
        });
    }

    private function salirCola(): void
    {
        if ($this->cola !== null) {
            ($this->cola)();
            $this->cola = null;
        }
    }
}
