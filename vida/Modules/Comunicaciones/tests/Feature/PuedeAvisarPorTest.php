<?php

namespace Modules\Comunicaciones\Tests\Feature;

use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Services\Comunicaciones;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CIE-42 — `Comunicaciones::puedeAvisarPor` dice si algún aviso por esos canales llegaría, sin
 * montar uno (calidad del 9 y 10 dic, tarea 5a).
 */
class PuedeAvisarPorTest extends TestCase
{
    /** TF-CIE-42 — Solo cuentan los canales pedidos, activos y con el dato del destinatario. [negativo] */
    #[Test]
    public function tf_cie_42_puede_avisar_por(): void
    {
        config([
            'comunicaciones.canales' => ['correo' => false, 'sms' => true, 'whatsapp' => false],
            'comunicaciones.orden' => ['correo', 'sms', 'whatsapp'],
        ]);
        $comunicaciones = app(Comunicaciones::class);
        $conTodo = new Destinatario(correo: 'ana@vida.local', telefono: '600000000');

        // [negativo] El correo inactivo no cuenta aunque haya otro canal activo
        $this->assertFalse($comunicaciones->puedeAvisarPor($conTodo, CanalAviso::Correo));
        $this->assertTrue($comunicaciones->puedeAvisarPor($conTodo, CanalAviso::Correo, CanalAviso::Sms));

        config(['comunicaciones.canales.correo' => true]);
        $this->assertTrue($comunicaciones->puedeAvisarPor($conTodo, CanalAviso::Correo));
        $this->assertFalse($comunicaciones->puedeAvisarPor(new Destinatario(telefono: '600000000'), CanalAviso::Correo), 'Sin correo no hay a dónde mandarlo.');
        $this->assertFalse($comunicaciones->puedeAvisarPor($conTodo), 'Sin canales pedidos, ninguno.');
    }
}
