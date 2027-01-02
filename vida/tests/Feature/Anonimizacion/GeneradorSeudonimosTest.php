<?php

namespace Tests\Feature\Anonimizacion;

use App\Services\Api\GeneradorSeudonimos;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class GeneradorSeudonimosTest extends TestCase
{
    private GeneradorSeudonimos $generador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generador = app(GeneradorSeudonimos::class);
        Config::set('app.pseudonym_key', str_repeat('k', 32));
    }

    #[Test]
    public function genera_alias_determinista_con_al_menos_128_bits(): void
    {
        $primero = $this->generador->generar('ciudadano', '184', 'destino-municipal', 1);
        $segundo = $this->generador->generar('ciudadano', '184', 'destino-municipal', 1);

        $this->assertSame($primero, $segundo);
        $this->assertMatchesRegularExpression('/^CIU-[a-f0-9]{32}$/', $primero);
    }

    #[Test]
    public function separa_los_aliases_por_identidad_y_dominio_de_vinculacion(): void
    {
        $ciudadano = $this->generador->generar('ciudadano', '184', 'destino-municipal', 1);
        $profesional = $this->generador->generar('profesional', '184', 'destino-municipal', 1);
        $otroDestino = $this->generador->generar('ciudadano', '184', 'destino-investigacion', 1);

        $this->assertNotSame($ciudadano, $profesional);
        $this->assertNotSame($ciudadano, $otroDestino);
    }

    #[Test]
    public function no_genera_alias_para_identidad_nula(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->generador->generar('ciudadano', '', 'destino-municipal', 1);
    }

    #[Test]
    public function clave_ausente_o_debil_impide_generar_alias(): void
    {
        Config::set('app.pseudonym_key', '');

        $this->expectException(RuntimeException::class);

        $this->generador->generar('ciudadano', '184', 'destino-municipal', 1);
    }
}
