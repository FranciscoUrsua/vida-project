<?php

namespace Modules\Consentimientos\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;

/**
 * Tipos de consentimiento del CIAM Puente de Vallecas (paso 9.1 de
 * docs/instrucciones-cli/2026-12-consentimientos-implementacion.md; D9 y §4.4 del diseño). Todos los
 * entornos: si el centro no existe, no hace nada y lo dice; si un tipo ya existe (por código), lo deja
 * como está. Cada tipo, con su versión 1 publicada **sin validar** (RN-18: la marca BORRADOR sale en
 * el PDF hasta que Jurídica y el DPD validen el texto).
 *
 * Cuatro tipos y no siete (DS-2026-12-12-02): la «imposibilidad de comunicación con el otro
 * progenitor» es la vía alternativa de la autorización de actividades, con la declaración
 * responsable materna como su soporte, y el consentimiento del mayor de 16 es el «además firma la
 * persona» de la regla de 16 a 18 de la atención psicológica.
 *
 * Ningún requisito de acción (paso 9.2): eso lo decide cada centro en la administración.
 */
class TiposConsentimientoCiamSeeder extends Seeder
{
    public const CENTRO = 'CIAM Puente de Vallecas';

    public function run(CatalogoConsentimientosService $catalogo): void
    {
        $centro = Centro::where('nombre', self::CENTRO)->first();
        if ($centro === null) {
            // Aviso y no excepción: hasta que el paquete de Madrid traiga los centros, `MadridSeeder` no crea este (DS-2026-12-14-12)
            $aviso = 'No existe el «'.self::CENTRO.'»: no se crean sus tipos de consentimiento.';
            $this->command?->warn($aviso);
            Log::warning($aviso);

            return;
        }

        foreach ($this->tipos() as $codigo => $definicion) {
            $existe = TipoConsentimiento::where('propietario_type', $centro->getMorphClass())
                ->where('propietario_id', $centro->id)
                ->where('codigo', $codigo)
                ->exists();
            if ($existe) {
                $this->command?->line("Ya existe «{$codigo}» en el ".self::CENTRO.': sin cambios.');

                continue;
            }

            DB::transaction(fn () => $this->crear($catalogo, $centro, $codigo, $definicion));
            $this->command?->info("Creado «{$codigo}» en el ".self::CENTRO.' (versión 1, sin validar).');
        }
    }

    /**
     * @param array{datos: array<string, mixed>, reglas: list<array{0: array<string, int|string>, 1: RolOtorgante, 2: bool}>, vias: list<ViaAlternativa>, apartados: array<string, string>, texto: string} $definicion
     */
    private function crear(CatalogoConsentimientosService $catalogo, Centro $centro, string $codigo, array $definicion): void
    {
        $tipo = $catalogo->crearTipo($centro, ['codigo' => $codigo, ...$definicion['datos']]);

        foreach ($definicion['reglas'] as $orden => [$condicion, $otorgante, $firmaPersona]) {
            $tipo->reglas()->create(['orden' => $orden, 'condicion' => $condicion, 'otorgante' => $otorgante, 'firma_persona' => $firmaPersona]);
        }
        foreach ($definicion['vias'] as $via) {
            $tipo->vias()->create(['via' => $via]);
        }

        $version = $catalogo->crearBorrador($tipo, null, texto: $definicion['texto']);
        $orden = 0;
        foreach ($definicion['apartados'] as $codigoApartado => $texto) {
            $version->apartados()->create(['codigo' => $codigoApartado, 'texto' => $texto, 'orden' => $orden++]);
        }
        $catalogo->publicar($version, null, validada: false);
    }

    /**
     * Textos de trabajo, breves, a partir de los ejemplos del diseño: no hay aún texto validado.
     *
     * @return array<string, array{datos: array<string, mixed>, reglas: list<array{0: array<string, int|string>, 1: RolOtorgante, 2: bool}>, vias: list<ViaAlternativa>, apartados: array<string, string>, texto: string}>
     */
    private function tipos(): array
    {
        return [
            'tratamiento_datos' => [
                'datos' => [
                    'nombre' => 'Información sobre el tratamiento de datos',
                    'clave_comun' => 'tratamiento_datos',
                    'naturaleza' => NaturalezaConsentimiento::Informacion,
                    'ambito_representacion' => AmbitoRepresentacion::Datos,
                    'exige_escaneo' => false,
                ],
                'reglas' => [
                    [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
                    [['tipo' => 'siempre'], RolOtorgante::Persona, false],
                ],
                'vias' => [],
                'apartados' => [],
                'texto' => "{{otorgante_nombre}} declara haber recibido de {{propietario}} la información sobre el tratamiento de los datos personales de {{titular_nombre}}: quién es el responsable, para qué se usan (la atención social que se le presta), en qué se basa ese uso, a quién se comunican y cómo ejercer sus derechos de acceso, rectificación, supresión, oposición y limitación.\n\nMadrid, {{fecha}}.",
            ],
            'autorizacion_actividades_menores' => [
                'datos' => [
                    'nombre' => 'Autorización para actividades de menores',
                    'clave_comun' => 'autorizacion_actividades_menores',
                    'naturaleza' => NaturalezaConsentimiento::Autorizacion,
                    'ambito_representacion' => AmbitoRepresentacion::Actividades,
                ],
                'reglas' => [
                    [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
                ],
                'vias' => [ViaAlternativa::ImposibilidadComunicacion],
                'apartados' => [],
                'texto' => "{{otorgante_nombre}} autoriza a {{titular_nombre}} a participar en las actividades grupales que organiza {{propietario}}, dentro y fuera del centro, acompañado o acompañada en todo momento por personal del centro.\n\nSi firma un solo progenitor porque no es posible comunicarse con el otro, lo declara bajo su responsabilidad en la declaración que se adjunta.\n\nMadrid, {{fecha}}.",
            ],
            'atencion_psicologica_menores' => [
                'datos' => [
                    'nombre' => 'Atención psicológica a menores',
                    'clave_comun' => 'atencion_psicologica_menores',
                    'naturaleza' => NaturalezaConsentimiento::Consentimiento,
                    'ambito_representacion' => AmbitoRepresentacion::AtencionPsicologica,
                    'efecto_cambio_otorgante' => EfectoCambioOtorgante::Caduca,
                ],
                'reglas' => [
                    [['tipo' => 'edad_menor_que', 'n' => 16], RolOtorgante::TodosTitularesPatriaPotestad, false],
                    // El consentimiento del mayor de 16 va en la misma hoja: segundo bloque de firma
                    [['tipo' => 'edad_entre', 'desde' => 16, 'hasta' => 18], RolOtorgante::TodosTitularesPatriaPotestad, true],
                ],
                'vias' => [ViaAlternativa::Art156, ViaAlternativa::ResolucionJudicial],
                'apartados' => [],
                'texto' => "{{otorgante_nombre}} consiente que {{titular_nombre}} reciba atención psicológica en {{propietario}}: entrevistas y sesiones individuales o en grupo con la psicóloga del centro, que guardará la confidencialidad de lo tratado salvo riesgo para la persona menor o para terceros.\n\nPuede retirar este consentimiento en cualquier momento, comunicándolo al centro.\n\nMadrid, {{fecha}}.",
            ],
            'uso_imagen' => [
                'datos' => [
                    'nombre' => 'Uso de imagen',
                    'clave_comun' => 'uso_imagen',
                    'naturaleza' => NaturalezaConsentimiento::Consentimiento,
                    'ambito_representacion' => AmbitoRepresentacion::Imagen,
                ],
                'reglas' => [
                    [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
                    [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], RolOtorgante::TitularPatriaPotestad, true],
                    [['tipo' => 'medida_apoyo_representativa'], RolOtorgante::RepresentanteAmbito, false],
                    [['tipo' => 'siempre'], RolOtorgante::Persona, false],
                ],
                'vias' => [],
                'apartados' => [
                    'uso_interno' => 'Uso interno del centro (memorias, carteles y materiales del propio centro).',
                    'publicacion' => 'Publicación en la web y las redes sociales municipales.',
                ],
                'texto' => "{{otorgante_nombre}} decide sobre el uso de la imagen de {{titular_nombre}} en fotografías y vídeos de las actividades de {{propietario}}, en los usos que marque a continuación. Puede retirar su decisión en cualquier momento, comunicándolo al centro.\n\nMadrid, {{fecha}}.",
            ],
        ];
    }
}
