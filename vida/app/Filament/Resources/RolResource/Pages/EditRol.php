<?php

namespace App\Filament\Resources\RolResource\Pages;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\RolResource;
use App\Models\User;
use App\Services\Auditoria\ComparadorPermisosSeeder;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Usuarios\Models\ConfiguracionRol;
use Spatie\Permission\Models\Role;

/**
 * Página de edición de un rol: permisos y nivel de supervisión de su asignación.
 */
class EditRol extends EditRecord
{
    protected static string $resource = RolResource::class;

    /** @var list<string> Permisos del rol antes de guardar, para auditar el cambio (L6). */
    private array $permisosAntes = [];

    /**
     * Aviso cuando los permisos del rol se apartan de `RolesSeeder` (L6).
     *
     * @return string|null
     */
    public function getSubheading(): ?string
    {
        /** @var Role $rol */
        $rol = $this->getRecord();
        $diferencia = app(ComparadorPermisosSeeder::class)->diferenciaDe($rol);

        if ($diferencia['de_mas'] === [] && $diferencia['de_menos'] === []) {
            return null;
        }

        $partes = [];
        if ($diferencia['de_mas'] !== []) {
            $partes[] = 'de más: '.implode(', ', $diferencia['de_mas']);
        }
        if ($diferencia['de_menos'] !== []) {
            $partes[] = 'de menos: '.implode(', ', $diferencia['de_menos']);
        }

        return 'Los permisos de este rol no coinciden con los del código (RolesSeeder); '.implode('; ', $partes).'.';
    }

    /**
     * Guarda los permisos que tenía el rol antes del cambio.
     *
     * @return void
     */
    protected function beforeSave(): void
    {
        /** @var Role $rol */
        $rol = $this->getRecord();
        $this->permisosAntes = $rol->permissions()->pluck('name')->all();
    }

    /**
     * Deja en auditoría los permisos añadidos y quitados, con quién lo hizo (L6).
     *
     * @return void
     */
    protected function afterSave(): void
    {
        /** @var Role $rol */
        $rol = $this->getRecord();
        $despues = $rol->permissions()->pluck('name')->all();
        $anadidos = array_values(array_diff($despues, $this->permisosAntes));
        $quitados = array_values(array_diff($this->permisosAntes, $despues));

        if ($anadidos === [] && $quitados === []) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        app(AuditService::class)->registrarEvento(AccionAuditEnum::PermisosRol, $actor, $rol, [
            'rol' => $rol->name,
            'anadidos' => $anadidos,
            'quitados' => $quitados,
        ]);
    }

    /**
     * Añade al formulario el nivel de supervisión, que no es columna del rol.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $rol */
        $rol = $this->getRecord();
        $data['nivel_supervision'] = ConfiguracionRol::nivelPara($rol);

        return $data;
    }

    /**
     * Guarda el rol y, aparte, su nivel de supervisión en configuracion_roles.
     *
     * @param Model $record
     * @param array<string, mixed> $data
     *
     * @return Model
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $nivel = $data['nivel_supervision'];
        unset($data['nivel_supervision']);

        $record = parent::handleRecordUpdate($record, $data);

        /** @var Role $record */
        ConfiguracionRol::fijarNivel($record, $nivel);

        return $record;
    }
}
