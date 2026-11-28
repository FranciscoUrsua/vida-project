<?php

namespace App\Filament\Resources\RolResource\Pages;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\RolResource;
use App\Models\User;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Usuarios\Models\ConfiguracionRol;
use Spatie\Permission\Models\Role;

/**
 * Página de creación de un rol: permisos y nivel de supervisión de su asignación.
 */
class CreateRol extends CreateRecord
{
    protected static string $resource = RolResource::class;

    /**
     * Deja en auditoría los permisos con que nace el rol (L6).
     *
     * @return void
     */
    protected function afterCreate(): void
    {
        /** @var Role $rol */
        $rol = $this->getRecord();
        /** @var User $actor */
        $actor = auth()->user();

        app(AuditService::class)->registrarEvento(AccionAuditEnum::PermisosRol, $actor, $rol, [
            'rol' => $rol->name,
            'anadidos' => $rol->permissions()->pluck('name')->all(),
            'quitados' => [],
        ]);
    }

    /**
     * Crea el rol y, aparte, su nivel de supervisión en configuracion_roles.
     *
     * @param array<string, mixed> $data
     *
     * @return Model
     */
    protected function handleRecordCreation(array $data): Model
    {
        $nivel = $data['nivel_supervision'];
        unset($data['nivel_supervision']);

        $record = parent::handleRecordCreation($data);

        /** @var Role $record */
        ConfiguracionRol::fijarNivel($record, $nivel);

        return $record;
    }
}
