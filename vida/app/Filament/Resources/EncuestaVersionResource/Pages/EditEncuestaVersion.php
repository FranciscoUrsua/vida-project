<?php

namespace App\Filament\Resources\EncuestaVersionResource\Pages;

use App\Filament\Resources\EncuestaVersionResource;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Services\VersionService;

/** Edición de un borrador: notas y preguntas por VersionService; publicar y borrar. */
class EditEncuestaVersion extends EditRecord
{
    protected static string $resource = EncuestaVersionResource::class;

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            EncuestaVersionResource::accionPrevisualizar(),
            $this->publicar(),
            Action::make('borrar')
                ->label('Borrar borrador')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (EncuestaVersion $record): bool => EncuestaVersionResource::canDelete($record))
                ->action(function (EncuestaVersion $record) {
                    try {
                        app(VersionService::class)->borrarBorrador($record, auth()->user());
                    } catch (DomainException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return null;
                    }
                    Notification::make()->success()->title('Borrador borrado')->send();

                    return redirect(EncuestaVersionResource::getUrl('index'));
                }),
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var EncuestaVersion $version */
        $version = $this->getRecord();

        return EncuestaVersionResource::datosFormulario($version);
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var EncuestaVersion $record */
        try {
            return app(VersionService::class)->guardar($record, [
                'notas' => $data['notas'] ?? null,
                'preguntas' => array_values($data['preguntas'] ?? []),
            ], auth()->user());
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw new Halt;
        }
    }

    /** Publicar con confirmación; avisa si se rompe la serie de algún código (es un aviso, no un bloqueo). */
    private function publicar(): Action
    {
        return Action::make('publicar')
            ->label('Publicar')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Publicar esta versión')
            ->modalDescription(function (EncuestaVersion $record): HtmlString {
                $avisos = app(VersionService::class)->avisos($record);
                $texto = 'La versión vigente pasará a retirada y esta será la que se imprima y grabe a partir de ahora. Una versión publicada ya no se puede modificar. Guarda los cambios antes de publicar.';
                if ($avisos === []) {
                    return new HtmlString(e($texto));
                }

                return new HtmlString(e($texto).'<br><br><strong>Atención:</strong><ul>'
                    .implode('', array_map(fn (string $a) => '<li>'.e($a).'</li>', $avisos)).'</ul>');
            })
            ->visible(fn (EncuestaVersion $record): bool => auth()->user()?->can('publicar', $record) ?? false)
            ->action(function (EncuestaVersion $record) {
                try {
                    app(VersionService::class)->publicar($record, auth()->user());
                } catch (DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return null;
                }
                Notification::make()->success()->title("Versión {$record->numero} publicada")->send();

                return redirect(EncuestaVersionResource::getUrl('view', ['record' => $record]));
            });
    }
}
