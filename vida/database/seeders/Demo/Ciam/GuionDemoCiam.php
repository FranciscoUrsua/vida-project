<?php

namespace Database\Seeders\Demo\Ciam;

/**
 * Lo que el guion de la demo del CIAM (`docs/guion-demo-ciam-2026-12-21.md`) da por hecho: centros,
 * usuarios y tipos que cargan los seeders de `Demo\Ciam` y que `demo:ciam:comprobar` mira. Vive con
 * los seeders, que son datos, y no en el código de la aplicación: allí no puede haber nombres de
 * Madrid (TF-MUN-16) ni slugs de tipos (TF-PFE-32).
 */
final class GuionDemoCiam
{
    public const CIAM = 'CIAM Puente de Vallecas';

    public const CSS = 'Centro de Servicios Sociales Entrevías';

    public const MESA = 'Mesa de Igualdad de Puente de Vallecas (prueba)';

    /** Guion §1: roles que tiene que tener cada usuario y centro al que está adscrito. */
    public const USUARIOS = [
        'aux1.ciam@vida.local' => [['consulta_basica'], self::CIAM],
        'ts1.ciam@vida.local' => [['intervencion'], self::CIAM],
        'ts1.css@vida.local' => [['intervencion'], self::CSS],
        'psicologa.ciam@vida.local' => [['intervencion'], self::CIAM],
        'abogada.ciam@vida.local' => [['intervencion'], self::CIAM],
        'psicologa.infantil.ciam@vida.local' => [['intervencion'], self::CIAM],
        'dir.ciam@vida.local' => [['intervencion', 'supervision'], self::CIAM],
        'admin@vida.local' => [['adm_sistema'], null],
    ];

    /** Escena 4: los tres planes de Lucía (plan de seguridad, PIA social y PIA psicológico). */
    public const PLANES_LUCIA = ['plan_seguridad', 'pia', 'pia_psicologica'];

    /** Escena 4: el plan cuyo documento se enseña. */
    public const PLAN_DOCUMENTO_LUCIA = 'pia_psicologica';

    /** Escenas 5 y 6: el PIA infantil de Alba, y el que Nerea no puede abrir sin consentimiento. */
    public const PLAN_INFANTIL = 'pia_psicologica_infantil';

    /** Escena 7: el PIA de malestares de Inés. */
    public const PLAN_INES = 'pia_malestares';

    /** Escenas 4 y 7: la escala que se pasa antes y después. */
    public const ESCALA_PASES = 'e_eiim';

    /** Escena 9: la escala configurada e inactiva. */
    public const ESCALA_INACTIVA = 'cmgb_interseccional';
}
