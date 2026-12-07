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
 * Solo crea lo que falta (RB1, DS-2026-12-07-01): un tipo que ya existe no se toca,
 * ni siquiera el nombre, para no pisar la configuración hecha en Filament.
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

    public function run(): void
    {
        foreach (self::APORTADOS as [$codigo, $nombre, $activo]) {
            $this->crearSiFalta($codigo, $nombre, [
                'familia' => FamiliaDocumental::AportadoCiudadano,
                'origen_eni' => OrigenEni::Ciudadano,
                'caduca' => false,
                'politica_versiones' => PoliticaVersiones::Conservar,
                'conservacion_anyos' => null,
                'requiere_firma' => false,
                'activo' => $activo,
            ]);
        }

        $this->crearSiFalta('informe_profesional', 'Informe profesional', [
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
     * @param array<string, mixed> $defectos
     */
    private function crearSiFalta(string $codigo, string $nombre, array $defectos): void
    {
        TipoDocumental::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, ...$defectos]);
    }
}
