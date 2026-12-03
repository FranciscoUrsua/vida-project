<?php

namespace App\Filament\Resources;

use App\Filament\Acciones\DesactivarAction;
use App\Filament\Acciones\ReactivarAction;
use App\Filament\Resources\ProfesionalResource\Pages;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\Titulacion;
use Modules\Usuarios\Rules\DniNie;

/**
 * Backoffice: gestión de profesionales.
 *
 * Un Profesional es la entidad raíz del sistema de usuarios:
 * el perfil organizativo de una persona con independencia de si
 * tiene cuenta de acceso.
 *
 * Accesible en /admin/profesionales.
 */
class ProfesionalResource extends Resource
{
    protected static ?string $model = Profesional::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Profesionales';

    protected static string|\UnitEnum|null $navigationGroup = 'Usuarios y Profesionales';

    protected static ?string $modelLabel = 'Profesional';

    protected static ?string $pluralModelLabel = 'Profesionales';

    protected static ?int $navigationSort = 1;

    /**
     * Define el formulario de profesionales.
     *
     * @param Schema $schema Esquema base del formulario.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::camposFormulario());
    }

    /**
     * Campos del formulario de profesionales.
     *
     * Se reutilizan en el alta rápida de profesional desde el formulario de usuarios.
     *
     * @return list<Section>
     */
    public static function camposFormulario(): array
    {
        return [
            Section::make('Datos personales')
                ->columns(3)
                ->schema([
                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(100),

                    TextInput::make('apellido1')
                        ->label('Primer apellido')
                        ->required()
                        ->maxLength(100),

                    TextInput::make('apellido2')
                        ->label('Segundo apellido')
                        ->maxLength(100)
                        ->nullable(),

                    TextInput::make('dni')
                        ->label('DNI o NIE')
                        ->helperText('Necesario para firmar informes: se compara con el certificado de firma.')
                        ->maxLength(20)
                        ->nullable()
                        ->rule(new DniNie),

                    Select::make('sexo')
                        ->label('Sexo')
                        ->options([
                            'M' => 'Masculino',
                            'F' => 'Femenino',
                            'D' => 'No especificado',
                        ])
                        ->required(),
                ]),

            Section::make('Datos profesionales')
                ->columns(2)
                ->schema([
                    Select::make('cargo_id')
                        ->label('Cargo')
                        ->options(fn () => Cargo::activos()->orderBy('nombre')->pluck('nombre', 'id'))
                        ->searchable()
                        ->required(),

                    Select::make('categoria_profesional')
                        ->label('Categoría profesional')
                        ->options([
                            'A1' => 'A1 — Técnico Superior',
                            'A2' => 'A2 — Técnico Medio',
                            'C1' => 'C1 — Administrativo',
                            'C2' => 'C2 — Auxiliar Administrativo',
                            'E' => 'E — Operario',
                        ])
                        ->nullable()
                        ->placeholder('Sin categoría asignada'),

                    Select::make('titulacion_id')
                        ->label('Titulación académica')
                        ->options(fn () => Titulacion::activas()->orderBy('nombre')->pluck('nombre', 'id'))
                        ->searchable()
                        ->nullable()
                        ->placeholder('Sin titulación registrada'),

                    Select::make('tipo_relacion_id')
                        ->label('Tipo de relación')
                        ->options(fn () => TipoRelacionProfesional::activos()->orderBy('nombre')->pluck('nombre', 'id'))
                        ->searchable()
                        ->required()
                        ->live(),

                    TextInput::make('organizacion')
                        ->label('Organización externa')
                        ->helperText('Nombre de la empresa o entidad contratada.')
                        ->maxLength(200)
                        ->nullable()
                        ->visible(function (Get $get): bool {
                            $tipoId = $get('tipo_relacion_id');
                            if (! $tipoId) {
                                return false;
                            }
                            $tipo = TipoRelacionProfesional::find($tipoId);

                            return $tipo?->es_externo ?? false;
                        }),
                ]),

            Section::make('Contacto profesional')
                ->columns(3)
                ->schema([
                    TextInput::make('email_profesional')
                        ->label('Correo profesional')
                        ->email()
                        ->maxLength(255)
                        ->nullable(),

                    TextInput::make('telefono_profesional')
                        ->label('Teléfono')
                        ->tel()
                        ->maxLength(20)
                        ->nullable(),

                    TextInput::make('extension')
                        ->label('Extensión')
                        ->maxLength(10)
                        ->nullable(),
                ]),

            Section::make('Vigencia')
                ->columns(3)
                ->schema([
                    DatePicker::make('fecha_inicio')
                        ->label('Fecha de incorporación')
                        ->required()
                        ->default(now()),

                    DatePicker::make('fecha_fin')
                        ->label('Fecha de baja')
                        ->placeholder('En activo')
                        ->nullable(),

                    Toggle::make('activo')
                        ->label('En activo')
                        ->default(true),
                ]),
        ];
    }

    /**
     * Configura el listado de profesionales.
     *
     * @param Table $table Tabla base.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre_completo')
                    ->label('Nombre')
                    ->getStateUsing(fn (Profesional $record) => $record->nombre_completo)
                    ->searchable(['nombre', 'apellido1', 'apellido2'])
                    ->sortable(['apellido1', 'nombre']),

                Tables\Columns\TextColumn::make('cargo.nombre')
                    ->label('Cargo')
                    ->sortable(),

                Tables\Columns\TextColumn::make('tipoRelacion.nombre')
                    ->label('Vínculo')
                    ->sortable(),

                Tables\Columns\TextColumn::make('usuario.name')
                    ->label('Cuenta de acceso')
                    ->placeholder('Sin cuenta')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('activo')->label('Estado'),

                Tables\Filters\SelectFilter::make('cargo_id')
                    ->label('Cargo')
                    ->relationship('cargo', 'nombre'),

                Tables\Filters\SelectFilter::make('tipo_relacion_id')
                    ->label('Tipo de relación')
                    ->relationship('tipoRelacion', 'nombre'),
            ])
            ->actions([
                EditAction::make(),
                // Sustituye al borrado (RN-20)
                DesactivarAction::profesional(),
                ReactivarAction::profesional(),
            ])
            ->defaultSort('apellido1');
    }

    /**
     * Declara las páginas del directorio de profesionales.
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfesionales::route('/'),
            'create' => Pages\CreateProfesional::route('/create'),
            'edit' => Pages\EditProfesional::route('/{record}/edit'),
        ];
    }

    /**
     * Determina si el usuario puede ver el directorio de profesionales.
     */
    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    /**
     * Determina si el usuario puede crear profesionales.
     */
    public static function canCreate(): bool
    {
        return auth()->user()?->can('usuario.crear') ?? false;
    }

    /**
     * Determina si el usuario puede editar el profesional: `adm_sistema`, cualquiera;
     * `adm_usuarios`, los de su ámbito (AmbitoGestionUsuarios).
     *
     * @param Model $record Registro objetivo.
     */
    public static function canEdit(Model $record): bool
    {
        $usuario = auth()->user();

        // adm_usuarios: solo los profesionales de su ámbito (como en Usuarios)
        return $usuario !== null
            && $usuario->can('usuario.editar')
            && $record instanceof Profesional
            && app(AmbitoGestionUsuarios::class)->profesionalEnAmbito($usuario, $record);
    }

    /**
     * Los profesionales no se borran, ni siquiera con borrado lógico (RN-20): se
     * desactivan con DesactivarAction.
     *
     * @param Model $record Registro objetivo.
     *
     * @return bool
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Tampoco el borrado masivo (RN-20).
     *
     * @return bool
     */
    public static function canDeleteAny(): bool
    {
        return false;
    }
}
