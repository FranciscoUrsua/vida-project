<?php

namespace Modules\Ciudadania\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-24 — `Modules/Ciudadania/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 6
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Etiqueta legible para mostrar en backoffice|Registra los servicios del módulo en el contenedor|Arranca los servicios del módulo)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Renderiza (el bloque|la vista de alta de ciudadano|la ficha del ciudadano)|Pinta el (bloque|campo)|Usuario autenticado)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Filtra tipos activos|Ciudadano titular del identificador|Tipo de relación asociado al vínculo|ID del ciudadano titular del documento)\.\s*(\*/)?$#mu',
        '#^\s*/\*\*\s*(Persona|Titular|Persona de la ficha|Superficies admitidas)\.\s*\*/$#mu',
        '#^\s*(/\*\*|\*)\s*(Cierra el modal (de gestión|con todas las relaciones vigentes|de contacto del representante)|Vacía el formulario del modal|Abre el formulario de inscripción|Despliega o pliega el historial de relaciones cerradas|Nombre visible de un usuario profesional)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Usuario que actúa|Persona|Persona elegida|Quien consulta|Fecha de referencia|Documento consultado|Implicación funcional requerida|Aviso para el usuario|Estado de la prestación|Score de similitud|Nombre completo mostrado|ID del ciudadano (candidato|seleccionado|que se incorpora|que causa baja)|Fuente de la incorporación|Fecha de (inicio|fin) de la membresía|Número máximo de registros devueltos|Profesional que verifica la residencia|(Nombre o apellido|Teléfono|Email) original)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_24_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Ciudadania/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
