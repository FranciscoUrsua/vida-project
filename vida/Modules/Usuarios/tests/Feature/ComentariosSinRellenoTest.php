<?php

namespace Modules\Usuarios\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-27 — `Modules/Usuarios/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 9
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Ejecuta el comando|Nombre del módulo|Registra servicios en el contenedor|Arranca los servicios del módulo y registra las Policies|Inyecta el servicio de alertas)\.\s*(\*/)?$#mu',
        '#^\s*//\s*Registrar Policies de autorización del módulo\.\s*$#mu',
        '#^\s*(/\*\*|\*)\s*(Permiso requerido para (consultar|crear|editar) una Historia Social|Decide si el usuario puede listar Historias Sociales)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Profesionales con (este cargo|este tipo de relación|esta titulación)|Solo (cargos|profesionales|tipos de relación|titulaciones) activ[oa]s|Cargo al que pertenece la sugerencia|Rol de Spatie al que corresponde esta configuración|Cargo que ocupa este profesional|Titulación académica del profesional|Usuario al que corresponde este historial de rol|Rol de Spatie asignado|Usuario que realizó la asignación|Registros pendientes de aprobación)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Asignación (creada|que se va a actualizar|actualizada)|Usuario autenticado|Historia social (consultada|a editar|a eliminar)|Quien (desactiva|reactiva|resuelve)|Profesional que se desactiva|Nombre del rol|Usuario (consultado|destinatario|afectado|revisado|destinatario del rol|que realiza el cambio|que realiza la asignación|que realizó la asignación)|Rol (asignado|retirado|que se asigna|configurado)|Registro de historial creado|Supervisor que las revisa|Obligatorio|Cargo consultado|Servicio de ciclo de vida de alertas)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_27_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Usuarios/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
