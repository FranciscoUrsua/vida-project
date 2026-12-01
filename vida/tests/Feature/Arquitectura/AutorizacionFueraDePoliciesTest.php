<?php

namespace Tests\Feature\Arquitectura;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * TF-AUT-01 — Fuera de las policies no se decide nada por el nombre de un rol ni por el
 * nombramiento de director (autorización solo en policies, Fases 1 y 2).
 *
 * Recorre el código de la aplicación, las vistas y las rutas, salvo `* /Policies/*`, buscando
 * comprobaciones de rol (`hasRole`, `hasAnyRole`, `@role`, `role:` en rutas…) y del nombramiento
 * de director (`esDirigidoPor`, `dirigidosPor`, `directorActivo`). Lo que queda está en
 * `EXCEPCIONES`, con la decisión que lo quitará. La lista solo puede bajar: el test falla si
 * aparece un fichero nuevo, si sube un número o si sobra una excepción (hay que bajarla).
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class AutorizacionFueraDePoliciesTest extends TestCase
{
    /** Comprobaciones que no pueden decidir nada fuera de una policy. */
    private const PATRON = '/hasRole\(|hasAnyRole\(|hasAllRoles\(|hasExactRoles\(|@role\b|@hasrole\b|@unlessrole\b|[\'"]role:|esDirigidoPor\(|dirigidosPor\(|directorActivo\(/';

    /**
     * Apariciones permitidas por fichero (ruta relativa a `vida/`), con la decisión que las quitará.
     * Solo pueden bajar.
     *
     * @var array<string, int>
     */
    private const EXCEPCIONES = [
        // C: no es autorización (layoutOperativo, título de la barra, R4.2)
        'app/Models/User.php' => 3,
        // A2, punto único de RN-17 (ámbito ampliado de `intervencion` para personas protegidas); sin permiso decidido
        'app/Services/AmbitoUsuario.php' => 1,
        // Dato informativo: definición de directorActivo(); el nombramiento no autoriza (D-1, DS-2026-12-01-09)
        'Modules/Centro/app/Models/Centro.php' => 1,
        // C: elegibilidad del destinatario (solo puede ser referencia quien tiene `intervencion`)
        'Modules/Intervencion/app/Models/AsignacionProfesional.php' => 1,
        // C: presentación (qué URL enlaza el mensaje)
        'Modules/Mensajes/app/Services/ContextoMensajeService.php' => 1,
        // C: elegibilidad del destinatario (tramitadores que se pueden sugerir)
        'Modules/Prestaciones/app/Http/Livewire/SolicitudPrestacionPage.php' => 1,
        // C: gestión de roles (asignar un rol que ya tiene)
        'Modules/Usuarios/app/Services/AsignacionRolesService.php' => 1,
    ];

    /**
     * Ningún fichero nuevo, ningún número que suba y ninguna excepción que sobre.
     *
     * @return void
     */
    #[Test]
    public function tf_aut_01_sin_roles_ni_director_fuera_de_las_policies(): void
    {
        $encontradas = $this->aparicionesFueraDePolicies();
        $errores = [];

        foreach ($encontradas as $fichero => $veces) {
            $permitidas = self::EXCEPCIONES[$fichero] ?? 0;
            if ($veces > $permitidas) {
                $errores[] = "{$fichero}: {$veces} comprobaciones de rol o de director fuera de una policy (permitidas: {$permitidas}). Muévelas a un método de policy.";
            }
        }

        foreach (self::EXCEPCIONES as $fichero => $permitidas) {
            $veces = $encontradas[$fichero] ?? 0;
            if ($veces < $permitidas) {
                $errores[] = "{$fichero}: quedan {$veces} y la excepción permite {$permitidas}. Baja la excepción en EXCEPCIONES (solo puede bajar).";
            }
        }

        $this->assertSame([], $errores, implode("\n", $errores));
    }

    /**
     * Apariciones del patrón por fichero, fuera de las policies.
     *
     * @return array<string, int>
     */
    private function aparicionesFueraDePolicies(): array
    {
        $directorios = array_values(array_filter([
            base_path('app'),
            base_path('resources/views'),
            base_path('routes'),
            ...glob(base_path('Modules/*/app'), GLOB_ONLYDIR) ?: [],
            ...glob(base_path('Modules/*/resources/views'), GLOB_ONLYDIR) ?: [],
            ...glob(base_path('Modules/*/routes'), GLOB_ONLYDIR) ?: [],
        ], 'is_dir'));

        $ficheros = Finder::create()->files()->in($directorios)->name('*.php')->notPath('#(^|/)Policies/#');

        $resultado = [];
        foreach ($ficheros as $fichero) {
            $veces = preg_match_all(self::PATRON, $fichero->getContents());
            if ($veces > 0) {
                $relativa = str_replace(base_path().DIRECTORY_SEPARATOR, '', $fichero->getRealPath());
                $resultado[$relativa] = $veces;
            }
        }

        ksort($resultado);

        return $resultado;
    }
}
