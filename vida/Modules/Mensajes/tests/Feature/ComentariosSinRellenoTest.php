<?php

namespace Modules\Mensajes\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-26 — `Modules/Mensajes/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 8
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Color del badge de estado de un destinatario de la alerta|Nombre del tipo de elemento para la interfaz)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Renderiza (la pantalla|la pila de toasts|la pestaña|la bandeja de mensajes|la vista del hilo de mensajes|el formulario|el panel)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Registra los servicios singleton del módulo|Carga migraciones, vistas, componentes y scheduler del módulo|Inyecta el servicio de horario laboral|Inyecta el resolutor de contextos de mensaje)\.\s*(\*/)?$#mu',
        '#^\s*/\*\*\s*(Panel visible|Filtro por UO|Asunto del mensaje|Texto del mensaje|Título del aviso|Texto del aviso)\.\s*\*/$#mu',
        '#^\s*(/\*\*|\*)\s*(Reconocimientos registrados para esta alerta|Filtra alertas en estado pendiente|Alerta a la que pertenece este reconocimiento|Hilo de conversación al que pertenece el mensaje|Usuario que envió el mensaje|Participantes del hilo de conversación|Usuario que creó el hilo de conversación|Hilo de mensajes al que pertenece esta participación|Usuario participante del hilo|Mensaje que origina esta referencia|Ciudadano referenciado en el mensaje|Abre un hilo de mensajes en la bandeja|Opciones de visibilidad disponibles)\.\s*(\*/)?$#mu',
        '#^\s*//\s*(Registrar componentes Livewire del módulo|Registrar el job de escalada en el scheduler|Crear los dos participantes del hilo|Marcar como leído al abrir)\s*$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (ID del (usuario|ciudadano|supervisor|hilo|hilo creado|elemento)|ID de la (UO|alerta)|UO destinataria|Servicio de [a-zé ]+|Alerta o aviso( de la lista)?|Ciudadano|Asunto del hilo|Cuerpo del primer mensaje|Hilo al que se responde|Usuario que responde|Texto de la respuesta|Alerta objetivo|IP de origen|Título del aviso|Texto del aviso|Usuario autenticado|Alerta del toast|Momento de inicio|Usuario que lo ve)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_26_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Mensajes/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
