<?php

namespace Tests\Unit;

use App\Support\FechaCorta;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FechaCortaTest extends TestCase
{
    /** TF-LFM-12 — Mes y día abreviados sin punto, en español aunque la fecha venga en otro idioma. */
    #[Test]
    public function la_fecha_abreviada_no_lleva_puntos(): void
    {
        $fecha = CarbonImmutable::parse('2026-04-14')->locale('en');

        $this->assertSame('14 abr 2026', FechaCorta::de($fecha));
        $this->assertSame('mar 14 abr 2026', FechaCorta::de($fecha, 'ddd D MMM YYYY'));
        $this->assertSame('abr 2026', FechaCorta::de($fecha, 'MMM YYYY'));
    }
}
