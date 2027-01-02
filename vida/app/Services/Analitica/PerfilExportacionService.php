<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Models\Analitica\AutorizacionPerfilExportacion;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PerfilExportacionService
{
    public function __construct(
        private readonly ValidadorConfiguracionPerfilExportacion $validador,
        private readonly AuditService $auditoria,
    ) {}

    /** @param array<string, mixed> $configuracion */
    public function crearBorrador(string $codigo, array $configuracion, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('crear', PerfilExportacion::class);

        return DB::transaction(function () use ($codigo, $configuracion, $actor): PerfilExportacion {
            $perfil = new PerfilExportacion;
            $perfil->forceFill(['codigo' => $codigo, 'estado' => EstadoPerfilExportacion::Borrador, 'version_actual' => 1]);
            $perfil->save();
            $this->crearVersion($perfil, $configuracion, $actor, 1);
            $this->registrar($actor, $perfil, 'perfil_creado', 1);

            return $perfil->refresh();
        });
    }

    /** @param array<string, mixed> $configuracion */
    public function configurar(PerfilExportacion $perfil, array $configuracion, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('configurar', $perfil);

        return DB::transaction(function () use ($perfil, $configuracion, $actor): PerfilExportacion {
            $bloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            Gate::forUser($actor)->authorize('configurar', $bloqueado);
            $numero = $bloqueado->version_actual + 1;
            $this->crearVersion($bloqueado, $configuracion, $actor, $numero);
            $estado = $bloqueado->estado === EstadoPerfilExportacion::Borrador
                ? EstadoPerfilExportacion::Borrador
                : EstadoPerfilExportacion::PendienteAutorizacion;
            $bloqueado->forceFill(['version_actual' => $numero, 'estado' => $estado])->save();
            $this->registrar($actor, $bloqueado, 'perfil_configurado', $numero);

            return $bloqueado->refresh();
        });
    }

    public function solicitarAutorizacion(PerfilExportacion $perfil, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('solicitarAutorizacion', $perfil);
        $version = $perfil->versionActual();
        if ($version === null) {
            throw ValidationException::withMessages(['perfil' => 'El perfil no tiene una versión configurada.']);
        }
        $this->validador->validar($version->configuracion);

        return DB::transaction(function () use ($perfil, $actor): PerfilExportacion {
            $bloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            Gate::forUser($actor)->authorize('solicitarAutorizacion', $bloqueado);
            $bloqueado->forceFill(['estado' => EstadoPerfilExportacion::PendienteAutorizacion])->save();
            $this->registrar($actor, $bloqueado, 'autorizacion_solicitada', $bloqueado->version_actual);

            return $bloqueado->refresh();
        });
    }

    public function autorizar(PerfilExportacion $perfil, string $referencia, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('autorizar', $perfil);
        $version = $perfil->versionActual();
        if ($version === null || trim($referencia) === '') {
            throw ValidationException::withMessages(['perfil' => 'La autorización requiere versión y referencia.']);
        }
        $this->validador->validar($version->configuracion);

        return DB::transaction(function () use ($perfil, $referencia, $actor): PerfilExportacion {
            $bloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            Gate::forUser($actor)->authorize('autorizar', $bloqueado);
            $version = $bloqueado->versionActual();
            if ($version === null) {
                throw ValidationException::withMessages(['perfil' => 'La versión a autorizar ya no está disponible.']);
            }
            $this->validador->validar($version->configuracion);
            $autorizacion = new AutorizacionPerfilExportacion;
            $autorizacion->forceFill([
                'perfil_version_id' => $version->getKey(),
                'autorizador_id' => $actor->getKey(),
                'referencia' => trim($referencia),
                'created_at' => now(),
            ])->save();
            $bloqueado->forceFill(['estado' => EstadoPerfilExportacion::Activo])->save();
            $this->registrar($actor, $bloqueado, 'perfil_autorizado', $version->numero_version);

            return $bloqueado->refresh();
        });
    }

    public function suspender(PerfilExportacion $perfil, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('suspender', $perfil);

        return DB::transaction(function () use ($perfil, $actor): PerfilExportacion {
            $bloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            Gate::forUser($actor)->authorize('suspender', $bloqueado);
            $bloqueado->forceFill(['estado' => EstadoPerfilExportacion::Suspendido])->save();
            $this->registrar($actor, $bloqueado, 'perfil_suspendido', $bloqueado->version_actual);

            return $bloqueado->refresh();
        });
    }

    public function sustituir(PerfilExportacion $perfil, PerfilExportacion $sustituto, User $actor): PerfilExportacion
    {
        Gate::forUser($actor)->authorize('sustituir', [$perfil, $sustituto]);

        return DB::transaction(function () use ($perfil, $sustituto, $actor): PerfilExportacion {
            $ids = [$perfil->getKey(), $sustituto->getKey()];
            sort($ids);
            $bloqueados = PerfilExportacion::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $bloqueados->get($perfil->getKey());
            $destino = $bloqueados->get($sustituto->getKey());
            if ($origen === null || $destino === null) {
                throw ValidationException::withMessages(['perfil' => 'Los perfiles ya no están disponibles.']);
            }
            Gate::forUser($actor)->authorize('sustituir', [$origen, $destino]);
            $origen->forceFill([
                'estado' => EstadoPerfilExportacion::Sustituido,
                'sustituido_por_id' => $destino->getKey(),
            ])->save();
            $this->registrar($actor, $origen, 'perfil_sustituido', $origen->version_actual);

            return $origen->refresh();
        });
    }

    /** @param array<string, mixed> $configuracion */
    private function crearVersion(PerfilExportacion $perfil, array $configuracion, User $actor, int $numero): void
    {
        $version = new PerfilExportacionVersion;
        $version->forceFill([
            'perfil_id' => $perfil->getKey(),
            'numero_version' => $numero,
            'configuracion' => $configuracion,
            'configurador_id' => $actor->getKey(),
            'created_at' => now(),
        ])->save();
    }

    private function registrar(User $actor, PerfilExportacion $perfil, string $evento, int $version): void
    {
        $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actor, $perfil, [
            'evento' => $evento,
            'perfil_id' => $perfil->getKey(),
            'version' => $version,
            'estado' => $perfil->estado->value,
        ]);
    }
}
