<?php

namespace Tests\Feature\Arquitectura;

use Database\Seeders\Demo\CredencialesDemo;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

/**
 * TF-AUT-20 — El repositorio es público: ninguna contraseña de una cuenta en los seeders, los
 * constructores y los mundos de demo, los tests ni los ficheros de trabajo de la raíz. Las de la
 * demo viven en el fichero local de credenciales (`CredencialesDemo`); el administrador se crea
 * con `vida:crear-admin`. Excepción: la contraseña de fábrica de `UserFactory`, que solo existe
 * en los tests y no da acceso a ningún despliegue (no está en las carpetas que se recorren).
 *
 * Los patrones se escriben partidos para que el test no se denuncie a sí mismo.
 */
class SinContrasenasEnElRepositorioTest extends TestCase
{
    /** Ficheros de trabajo de la raíz del repositorio (fuera de `docs/`, que no edita Claude CLI). */
    private const RAIZ = ['SESSION.md', 'BACKLOG.md', 'propuestas-docs.md', 'decisiones-sesion.md', 'README.md'];

    #[Test]
    public function tf_aut_20_ninguna_contrasena_escrita_en_el_repositorio(): void
    {
        $hallazgos = [];
        foreach ($this->ficheros() as $ruta) {
            foreach ($this->buscar((string) file_get_contents($ruta), $this->tipo($ruta)) as $hallazgo) {
                $hallazgos[] = str_replace($this->raiz().'/', '', $ruta).': '.$hallazgo;
            }
        }

        $this->assertSame([], $hallazgos, "Contraseñas escritas en el repositorio:\n".implode("\n", $hallazgos));
    }

    #[Test]
    public function tf_aut_20_la_plantilla_de_credenciales_no_tiene_valores(): void
    {
        $plantilla = json_decode((string) file_get_contents(database_path(CredencialesDemo::PLANTILLA)), true);

        $this->assertIsArray($plantilla);
        $this->assertSame([], array_filter($plantilla, fn ($valor) => $valor !== ''), 'La plantilla solo lleva claves');
    }

    /** [negativo] El escáner detecta cada patrón en un texto de prueba, sin escribirlo en un fichero. */
    #[Test]
    public function tf_aut_20_el_escaner_detecta_cada_patron(): void
    {
        $porDefecto = 'demo'.'1234';
        $desarrollo = 'Vida'.'360!Admin';
        $patron = 'dir'.'987';

        $this->assertNotEmpty($this->buscar("  - login: x@demo.es\n    password: {$patron}\n", 'mundo'));
        $this->assertNotEmpty($this->buscar("    password: 'cualquiera'\n", 'mundo'));
        $this->assertNotEmpty($this->buscar("User::create(['password' => 'secreta']);", 'seeder'));
        $this->assertNotEmpty($this->buscar("\$u = ['password' => \"{$porDefecto}\"];", 'seeder'));
        $this->assertNotEmpty($this->buscar("Hash::check('{$porDefecto}', \$h);", 'test'));
        $this->assertNotEmpty($this->buscar("- admin / `{$desarrollo}`", 'raiz'));
        $this->assertNotEmpty($this->buscar('- `ts1.ciam` → `ts1'.'987`', 'raiz'));
        $this->assertNotEmpty($this->buscar("**Contraseñas de la demo:**\n- …", 'session'));
        $this->assertNotEmpty($this->buscar("## Contraseñas de la demo\n", 'session'));

        // Lo que sí se admite: variables, llamadas, el hash de una variable y los años
        $this->assertSame([], $this->buscar("'password' => \$this->credenciales->para(\$login),\n'password' => Hash::make(\$clave),", 'seeder'));
        $this->assertSame([], $this->buscar("fecha_nacimiento: 1987-03-02\nlogin: x@demo.es\n", 'mundo'));
        $this->assertSame([], $this->buscar('Las contraseñas de la demo no se guardan en el repositorio.', 'session'));
    }

    /**
     * Qué se denuncia en un texto según su tipo: `mundo` (YAML), `seeder` (seeders y
     * constructores), `test`, `raiz` (ficheros de trabajo) o `session` (`SESSION.md`).
     *
     * @return list<string>
     */
    private function buscar(string $texto, string $tipo): array
    {
        $patrones = [
            'contraseña por defecto de los constructores' => '/'.'demo'.'1234'.'/',
            'contraseña de los usuarios de desarrollo' => '/'.'Vida'.'360!'.'/',
            'patrón «usuario sin dominio + 987»' => '/\b[a-z]{2,}[0-9]?'.'987'.'\b/',
        ];
        if ($tipo === 'mundo') {
            $patrones['campo password en un mundo'] = '/^\s*password\s*:\s*\S/m';
        }
        if ($tipo === 'seeder') {
            $patrones['password literal en un seeder'] = '/[\'"]password[\'"]\s*=>\s*[\'"]/';
        }
        if ($tipo === 'session') {
            $patrones['sección de contraseñas en SESSION'] = '/^(#+\s*|\*\*)Contraseñas de la demo/mi';
        }

        $hallazgos = [];
        foreach ($patrones as $que => $patron) {
            if (preg_match_all($patron, $texto, $m, PREG_OFFSET_CAPTURE) > 0) {
                foreach ($m[0] as [, $posicion]) {
                    $hallazgos[] = 'línea '.(substr_count(substr($texto, 0, $posicion), "\n") + 1).": {$que}";
                }
            }
        }

        return $hallazgos;
    }

    private function tipo(string $ruta): string
    {
        return match (true) {
            str_ends_with($ruta, '.yaml') => 'mundo',
            basename($ruta) === 'SESSION.md' => 'session',
            dirname($ruta) === $this->raiz() => 'raiz',
            str_contains($ruta, '/tests/') => 'test',
            default => 'seeder',
        };
    }

    private function raiz(): string
    {
        return (string) realpath(base_path('..'));
    }

    /** @return list<string> */
    private function ficheros(): array
    {
        $carpetas = array_merge(
            [database_path('seeders'), base_path('tests')],
            glob(base_path('Modules/*/database/seeders'), GLOB_ONLYDIR) ?: [],
            glob(base_path('Modules/*/tests'), GLOB_ONLYDIR) ?: [],
        );

        $rutas = [];
        foreach ($carpetas as $carpeta) {
            foreach (File::allFiles($carpeta) as $fichero) {
                /** @var SplFileInfo $fichero */
                if (in_array($fichero->getExtension(), ['php', 'yaml', 'yml'], true)) {
                    $rutas[] = $fichero->getPathname();
                }
            }
        }

        $raiz = $this->raiz();
        foreach (array_merge(self::RAIZ, glob($raiz.'/CHANGELOG-*.md') ?: []) as $nombre) {
            $ruta = str_starts_with($nombre, '/') ? $nombre : $raiz.'/'.$nombre;
            if (is_file($ruta)) {
                $rutas[] = $ruta;
            }
        }

        $this->assertGreaterThan(100, count($rutas), 'Hay ficheros que revisar');

        return $rutas;
    }
}
