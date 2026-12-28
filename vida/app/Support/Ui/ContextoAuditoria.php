<?php

namespace App\Support\Ui;

/** Lo que {@see AuditorUi} lee una vez y comparten todas las reglas. */
final readonly class ContextoAuditoria
{
    /**
     * @param string $base Raíz de todas las rutas relativas.
     * @param array<string, mixed> $config Configuración `ui-auditoria`.
     * @param array<string, array<string, string>> $catalogo Clases del catálogo: nombre => [tipo, estado, descripcion].
     * @param list<array{ruta: string, contenido: string, bundle: string, modulo: string}> $vistas Las que se auditan: todas las del ámbito o las del módulo pedido.
     * @param array<string, array<string, true>> $clasesBundle Clases del CSS compilado, por bundle.
     * @param array<string, true> $variablesDefinidas Variables CSS definidas en algún CSS compilado o vista del ámbito.
     * @param array<string, string> $parcialesScss Parciales SCSS propios: ruta relativa => contenido.
     * @param array<string, array{0: string, 1: int}> $clasesPropias Clases propias definidas en el SCSS: clase => [fichero, línea].
     */
    public function __construct(
        public string $base,
        public array $config,
        public array $catalogo,
        public array $vistas,
        public array $clasesBundle,
        public array $variablesDefinidas,
        public array $parcialesScss,
        public array $clasesPropias,
    ) {}
}
