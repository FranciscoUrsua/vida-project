<?php

namespace Modules\Documentos\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Enums\PoliticaVersiones;
use Modules\Documentos\Models\TipoDocumental;

/**
 * Crea los tipos documentales iniciales de la custodia v2.
 *
 * Los tipos de documento aportado salieron del antiguo catálogo `documento.tipo`, que se
 * retiró el 28 nov 2026 (L11); desde entonces la lista vive aquí. Valores por defecto
 * conservadores, más el tipo genérico informe_profesional que usan los informes firmados.
 * `informe_generado` nace inactivo: los informes de VIDA usan informe_profesional.
 * Idempotente: un tipo que ya existe solo actualiza su nombre, para no pisar la
 * configuración hecha en Filament.
 */
class TiposDocumentalesSeeder extends Seeder
{
    /**
     * Tipos de documento aportado: código, nombre y si nacen activos.
     *
     * @var list<array{0: string, 1: string, 2: bool}>
     */
    public const APORTADOS = [
        ['informe_medico', 'Informe médico', true],
        ['certificado', 'Certificado', true],
        ['documento_identidad', 'Documento de identidad', true],
        ['resolucion_administrativa', 'Resolución administrativa', true],
        ['informe_externo', 'Informe externo', true],
        ['informe_generado', 'Informe generado por VIDA', false],
        ['otro', 'Otro', true],
    ];

    /**
     * Crea o actualiza los tipos documentales.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (self::APORTADOS as [$codigo, $nombre, $activo]) {
            $this->crearOActualizar($codigo, $nombre, [
                'familia' => FamiliaDocumental::AportadoCiudadano,
                'origen_eni' => OrigenEni::Ciudadano,
                'caduca' => false,
                'politica_versiones' => PoliticaVersiones::Conservar,
                'conservacion_anyos' => null,
                'requiere_firma' => false,
                'activo' => $activo,
            ]);
        }

        $this->crearOActualizar('informe_profesional', 'Informe profesional', [
            'familia' => FamiliaDocumental::InformeProfesional,
            'origen_eni' => OrigenEni::Administracion,
            'caduca' => false,
            'politica_versiones' => PoliticaVersiones::Conservar,
            'conservacion_anyos' => null,
            'requiere_firma' => true,
            'activo' => true,
        ]);
    }

    /**
     * Crea el tipo con sus valores por defecto o, si existe, solo actualiza el nombre.
     *
     * @param string $codigo Código del tipo.
     * @param string $nombre Nombre visible.
     * @param array<string, mixed> $defectos Valores para un tipo nuevo.
     *
     * @return void
     */
    private function crearOActualizar(string $codigo, string $nombre, array $defectos): void
    {
        $tipo = TipoDocumental::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, ...$defectos]);

        if (! $tipo->wasRecentlyCreated && $tipo->nombre !== $nombre) {
            $tipo->update(['nombre' => $nombre]);
        }
    }
}
