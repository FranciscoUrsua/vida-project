<?php

namespace Tests\Feature\Arquitectura;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-QC-37 — `databaseMigrationsPath` de `phpstan.neon` tiene las carpetas de migraciones de todos los
 * módulos y ninguna más. Si falta una, Larastan da por inexistentes las columnas de ese módulo y el
 * baseline vuelve a crecer con errores falsos.
 */
class MigracionesDeModulosEnPhpstanTest extends TestCase
{
    #[Test]
    public function tf_qc_37_phpstan_conoce_las_migraciones_de_todos_los_modulos(): void
    {
        // Dado lo que declara phpstan.neon y lo que hay en disco
        $this->assertSame(1, preg_match('/^\h*databaseMigrationsPath:\h*\R((?:\h*-\h*\S+\h*\R)+)/m', (string) file_get_contents(base_path('phpstan.neon')), $bloque), 'phpstan.neon no declara databaseMigrationsPath.');
        preg_match_all('/-\h*(\S+)/', $bloque[1], $rutas);

        $reales = array_map(
            fn (string $ruta): string => substr($ruta, strlen(base_path()) + 1),
            glob(base_path('Modules/*/database/migrations'), GLOB_ONLYDIR) ?: [],
        );
        $this->assertNotEmpty($reales);
        $reales[] = 'database/migrations';

        // Entonces coinciden [negativo]
        $this->assertSame([], array_values(array_diff($reales, $rutas[1])), 'Faltan en databaseMigrationsPath de phpstan.neon.');
        $this->assertSame([], array_values(array_diff($rutas[1], $reales)), 'Sobran en databaseMigrationsPath de phpstan.neon: ya no existen.');
    }
}
