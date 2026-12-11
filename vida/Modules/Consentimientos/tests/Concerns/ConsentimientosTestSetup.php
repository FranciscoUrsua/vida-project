<?php

namespace Modules\Consentimientos\Tests\Concerns;

use App\Models\Ciudadano;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;

/**
 * Escenario de los «Datos» de los tests de consentimientos: el de requisitos (representación legal
 * y CIAM) más el servicio RMI y los seis tipos, con versión publicada validada salvo
 * `$tipoImagenCss`. Los usuarios que faltan se añaden en los pasos que los usan.
 */
trait ConsentimientosTestSetup
{
    use RequisitosTestSetup;

    protected Servicio $servicioRmi;

    protected TipoConsentimiento $tipoImagen;

    protected TipoConsentimiento $tipoActividades;

    protected TipoConsentimiento $tipoPsico;

    protected TipoConsentimiento $tipoDatos;

    protected TipoConsentimiento $tipoImagenCss;

    protected TipoConsentimiento $tipoRmi;

    protected function montarConsentimientos(): void
    {
        $this->montarRequisitos();

        $this->servicioRmi = Servicio::create([
            'nombre' => 'Servicio de Renta Mínima de Inserción',
            'nombre_corto' => 'RMI',
            'unidad_organizativa_id' => $this->uo('Servicio RMI', 'funcional', $this->uoArea)->id,
            'cargo_nombre' => 'Jefatura del Servicio RMI',
            'activo' => true,
            'fecha_alta' => '2026-01-01',
        ]);

        $this->tipoImagen = $this->tipoConsentimiento($this->ciamVallecas, 'uso_imagen', 'Uso de imagen', [
            [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], RolOtorgante::TitularPatriaPotestad, true],
            [['tipo' => 'medida_apoyo_representativa'], RolOtorgante::RepresentanteAmbito, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], [
            'ambito_representacion' => AmbitoRepresentacion::Imagen,
            'clave_comun' => 'uso_imagen',
        ], apartados: ['uso_interno' => 'Uso interno del centro', 'publicacion' => 'Publicación en web y redes']);

        $this->tipoActividades = $this->tipoConsentimiento($this->ciamVallecas, 'autorizacion_actividades', 'Autorización para actividades', [
            [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Autorizacion], vias: [ViaAlternativa::ImposibilidadComunicacion]);

        $this->tipoPsico = $this->tipoConsentimiento($this->ciamVallecas, 'atencion_psicologica', 'Atención psicológica a menores', [
            [['tipo' => 'edad_menor_que', 'n' => 16], RolOtorgante::TodosTitularesPatriaPotestad, false],
            [['tipo' => 'edad_entre', 'desde' => 16, 'hasta' => 18], RolOtorgante::TodosTitularesPatriaPotestad, true],
        ], [
            'naturaleza' => NaturalezaConsentimiento::Autorizacion,
            'efecto_cambio_otorgante' => EfectoCambioOtorgante::Caduca,
        ], vias: [ViaAlternativa::Art156, ViaAlternativa::ResolucionJudicial]);

        $this->tipoDatos = $this->tipoConsentimiento($this->ciamVallecas, 'tratamiento_datos', 'Tratamiento de datos', [
            [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Informacion]);

        $this->tipoImagenCss = $this->tipoConsentimiento($this->cssNorte, 'uso_imagen', 'Uso de imagen', [
            [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['clave_comun' => 'uso_imagen'], validada: false, texto: 'Autorizo al CSS Norte a usar mi imagen.');

        $this->tipoRmi = $this->tipoConsentimiento($this->servicioRmi, 'informacion_rmi', 'Información sobre la RMI', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Informacion]);
    }

    /**
     * Tipo con su versión 1 publicada.
     *
     * @param list<array{0: array<string, int|string>, 1: RolOtorgante, 2: bool}> $reglas condición, otorgante, firma la persona
     * @param array<model-property<TipoConsentimiento>, mixed> $extra
     * @param list<ViaAlternativa> $vias
     * @param array<string, string> $apartados código => texto
     */
    protected function tipoConsentimiento(
        Centro|Servicio $propietario,
        string $codigo,
        string $nombre,
        array $reglas,
        array $extra = [],
        array $vias = [],
        array $apartados = [],
        bool $validada = true,
        ?string $texto = null,
    ): TipoConsentimiento {
        $catalogo = app(CatalogoConsentimientosService::class);

        $tipo = $catalogo->crearTipo($propietario, [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'naturaleza' => NaturalezaConsentimiento::Consentimiento,
            ...$extra,
        ]);

        foreach ($reglas as $orden => [$condicion, $otorgante, $firmaPersona]) {
            $tipo->reglas()->create(['orden' => $orden, 'condicion' => $condicion, 'otorgante' => $otorgante, 'firma_persona' => $firmaPersona]);
        }
        foreach ($vias as $via) {
            $tipo->vias()->create(['via' => $via]);
        }

        $version = $catalogo->crearBorrador($tipo, $this->admin, texto: $texto ?? "Yo, {{otorgante_nombre}}, en relación con {{titular_nombre}}: {$nombre}.");
        $orden = 0;
        foreach ($apartados as $codigoApartado => $textoApartado) {
            $version->apartados()->create(['codigo' => $codigoApartado, 'texto' => $textoApartado, 'orden' => $orden++]);
        }
        $catalogo->publicar($version, $this->admin, validada: $validada);

        return $tipo->fresh();
    }

    /** Registro pendiente de firma con la versión publicada, como lo dejaría la generación. */
    protected function consentimientoPendiente(TipoConsentimiento $tipo, Ciudadano $titular, ?ViaAlternativa $via = null): Consentimiento
    {
        return Consentimiento::create([
            'tipo_consentimiento_id' => $tipo->id,
            'version_id' => $tipo->versionPublicada?->id,
            'titular_id' => $titular->id,
            'estado' => EstadoConsentimiento::PendienteFirma,
            'via' => $via,
            'pendiente_hasta' => now()->addDays(30)->toDateString(),
            'creado_por' => $this->admin->id,
        ]);
    }
}
