# Instrucciones CLI — Rediseño de la portada (pantalla de acceso)

**Origen:** propuesta del Delegado Digital del 13 dic 2026. La portada actual (`/login`) funciona, pero no explica qué es VIDA 360: el panel izquierdo solo tiene el nombre, unas pastillas con áreas funcionales y un aviso de acceso restringido que en una demo no tiene sentido.
**Objetivo:** una portada que presente VIDA 360, diga que es software libre e invite a contribuir, deje previstos los enlaces a la documentación técnica y mantenga el formulario de acceso tal como está.
**Maqueta aprobada:** «Propuesta B — Portada con bandas» del lienzo *VIDA 360 — Rediseño de portada* (https://claude.ai/artifact/JZv61K2xi4zZFXv2DDzGCC#artboard-PropuestaB). Los colores, tamaños y espaciados de la maqueta son orientativos: se implementa con Bootstrap y los tokens del sistema de diseño, no se copian sus estilos inline.
**Estado:** decisiones P1–P11 confirmadas por el Delegado Digital el 13 dic 2026. Listo para ejecutar.
**Requisito previo:** `master` en `205591f` o posterior.
**Tests:** TF-POR-01 a TF-POR-14 (al final).

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista.

**Antes de empezar:** `CLAUDE.md`, `SESSION.md`, `docs/design-system/SKILL.md`, `docs/design-system/README.md`, `docs/instrucciones-cli/2026-09-bootstrap-unico.md` (§3, auditor de UI).

**Código de referencia:**
- Vista: `resources/views/auth/login.blade.php` (layout `layouts.public`, bundle `resources/scss/app-public.scss`).
- Controlador: `App\Http\Controllers\Auth\LoginController::mostrar()`.
- Saludo: `saludo()` en `app/helpers.php`. Etiqueta de entorno: `config('app.env_label')` (`APP_ENV_LABEL`).
- Auditor de UI: `App\Support\Ui\AuditorUi` (reglas R1–R7), `config/ui-auditoria.php` (bundle `publico`), `config/ui-catalogo.php`.
- Tokens: `resources/scss/_vida-sass-tokens.scss` (`$vida-sand`, `$vida-accent`, `$vida-accent-soft`, `$vida-accent-ink`…), `_bootstrap-vida.scss`.
- Marca: `docs/design-system/vida360-mark.svg` y `vida360-wordmark.svg`.
- Test actual: `tests/Feature/Auth/LoginTest.php`.

---

## Decisiones (confirmadas el 13 dic 2026)

| Id | Decisión |
|---|---|
| **P1** | **Composición** (de arriba abajo): (1) **cabecera** blanca con la marca VIDA 360 a la izquierda y, a la derecha, los enlaces «Documentación» y «GitHub»; (2) **zona principal** sobre fondo papel: a la izquierda, antetítulo, titular, párrafo de presentación e ilustración; a la derecha, la tarjeta de acceso; (3) **banda** sobre fondo arena con tres tarjetas: «Software libre», «Documentación técnica» y «Sobre esta demo» (P8); (4) **pie** de una línea. Contenedor centrado de unos 1200 px de ancho máximo |
| **P2** | **Textos literales** (ver tabla «Textos» más abajo). Se usan tal cual; cualquier cambio, se pregunta |
| **P3** | **Ilustración**: el SVG de la maqueta (barrio con viviendas, un centro de servicios sociales con puerta terracota, árboles, vecinos y el motivo de anillos del logo como sol), en un **fichero aparte**, no inline en Blade (el auditor no admite colores literales en las vistas, R3). Solo colores de los tokens. Se muestra con `<img>` y `alt=""` (es decorativa: el texto ya dice lo mismo). Se oculta por debajo de `md` |
| **P4** | **Formulario de acceso sin cambios**: mismos campos, etiquetas, `autocomplete`, `autofocus`, mensajes de error, `status`, saludo (`saludo()`), etiqueta de entorno, botón «Entrar», enlace «¿Olvidaste tu contraseña?» y «¿Necesitas ayuda? Contacta con soporte». Solo cambia su posición en la página |
| **P5** | **Software libre**: VIDA 360 se publica con licencia Apache 2.0 (`LICENSE.md`). La URL del repositorio va en configuración (`config('vida.portada.repositorio_url')`, por defecto `https://github.com/FranciscoUrsua/vida-project`), nunca escrita en la vista. El enlace de la cabecera y el botón «Contribuir en GitHub» de la tarjeta usan esa URL |
| **P6** | **Documentación técnica prevista**: cuatro entradas en configuración, en este orden: «Manuales de uso», «Referencia de la API», «Sistema de diseño» y «Arquitectura y despliegue» (`config('vida.portada.documentacion')`, cada una con `titulo` y `url`, todas con `url = null` hoy). Una entrada **sin URL** se muestra como texto en gris, **no como enlace** (nada de `href="#"`), y la tarjeta lleva la etiqueta «Próximamente». Una entrada **con URL** se muestra como enlace. Si ninguna tiene URL, el enlace «Documentación» de la cabecera lleva a la tarjeta (`#documentacion`) con la etiqueta «Pronto»; si alguna la tiene, sin etiqueta. Así, cuando exista la documentación basta con rellenar la configuración |
| **P7** | **Iconos solo Heroicons** (regla del sistema de diseño): `code-bracket` para «GitHub» en la cabecera y para la tarjeta «Software libre» (no se usa el logo de GitHub), `book-open` para «Documentación técnica», `information-circle` para «Sobre esta demo». Decorativos, con `aria-hidden="true"` |
| **P8** | **Modo demo**. Se elimina siempre el texto «Acceso restringido a personal autorizado. Si no dispones de credenciales, contacta con tu responsable de unidad». La tarjeta «Sobre esta demo» solo se muestra si `config('app.demo')` es `true` (`APP_DEMO`, por defecto `false`); si no, la banda tiene dos tarjetas. La etiqueta de entorno de la tarjeta de acceso sigue saliendo de `APP_ENV_LABEL`: en el despliegue de demostración se pone `APP_ENV_LABEL=Demo` (no se escribe «Demo» en la vista) |
| **P9** | **Móvil** (por debajo de `lg`): la tarjeta de acceso va **primero**, luego antetítulo, titular y párrafo; la ilustración se oculta por debajo de `md`; las tarjetas de la banda se apilan; la cabecera y el pie se ajustan en varias líneas. Desaparece la versión reducida «VIDA 360 / Servicios sociales» de dentro de la tarjeta, porque la cabecera ya muestra la marca en todos los tamaños |
| **P10** | **Sistema de diseño**: se permiten **ilustraciones planas** en la portada y en las páginas que no son de la aplicación (documentación técnica, sistema de diseño, arquitectura). No en la superficie operativa ni en Filament. Condiciones: SVG propio, solo colores de los tokens, formas planas sin degradados ni sombras, nunca detrás de texto, `alt` adecuado (vacío si es decorativa). Se actualizan `README.md` (§ Backgrounds & textures e Imagery) y `SKILL.md` (regla «no decorative SVGs») |
| **P11** | **Marca**: se usa la marca provisional (`vida360-mark.svg` + «VIDA 360» en texto, Source Serif para «VIDA» y Source Sans para «360», como el wordmark). Si la aplicación ya tiene un componente de marca en el layout operativo, se reutiliza |

Anota P1–P11 en `SESSION.md` al empezar.

### Textos

| Lugar | Texto |
|---|---|
| Título de la página | `Acceso — VIDA 360` (sin cambios) |
| Cabecera | «Documentación» (+ etiqueta «Pronto», P6) · «GitHub» |
| Antetítulo | Plataforma de servicios sociales · Software libre |
| Titular (`h1`) | Una visión integral de cada persona, compartida por quienes la atienden |
| Párrafo | VIDA 360 reúne en un mismo lugar la Historia Social única, los planes de intervención, las prestaciones, la agenda y los centros, para que cada profesional tenga lo que necesita cuando lo necesita. |
| Tarjeta 1 — título | Software libre |
| Tarjeta 1 — texto | VIDA 360 se publica con licencia Apache 2.0. Cualquier administración puede usarlo, adaptarlo y mejorarlo. Si trabajas en servicios sociales o desarrollas software público, tu contribución cuenta. |
| Tarjeta 1 — botón | Contribuir en GitHub |
| Tarjeta 2 — título | Documentación técnica (+ etiqueta «Próximamente» mientras ninguna entrada tenga URL) |
| Tarjeta 2 — entradas | Manuales de uso · Referencia de la API · Sistema de diseño · Arquitectura y despliegue |
| Tarjeta 3 — título | Sobre esta demo |
| Tarjeta 3 — texto | Todas las personas, centros e historias sociales que verás son ficticios. Puedes recorrer todos los módulos sin miedo a modificar información real. |
| Pie | VIDA 360 · Visión Integral de la Persona en Atención Social — Licencia Apache 2.0 |

> En la maqueta, la tarjeta 3 dice «expedientes»; el texto correcto es el de esta tabla (terminología fija: no se usa «expediente» en la interfaz). Los títulos de las tarjetas son `h2` o `h3` según quede la jerarquía (un solo `h1`, el titular). El saludo de la tarjeta de acceso, hoy `h2`, se mantiene.

---

## Fuera de alcance

- La página de documentación técnica en sí (solo se dejan previstos los enlaces, P6).
- Cambios en el formulario, en la autenticación o en `LoginController` (salvo pasar a la vista los datos de configuración, si hace falta).
- Las demás pantallas públicas: contraseña olvidada, restablecer contraseña, bienvenida y páginas de error.
- Ilustraciones en la superficie operativa o en Filament.
- Un logo definitivo.
- Cambiar variables de entorno de staging o de la demo (se informa de qué hay que poner, P8).

---

## Paso 0 — Verificación

1. `git pull` y suite completa. Anota los fallos previos.
2. Tests y vistas que dependen de los textos actuales de la portada (`LoginTest`: «Acceso restringido…», «responsable de unidad»; busca también «Plataforma integrada de servicios sociales» y las pastillas). Lista lo que cambia.
3. **Ilustración**: cómo se sirven hoy los recursos estáticos del bundle público (Vite con `Vite::asset()` y `import.meta.glob`, o `public/`). Propón dónde va el SVG (p. ej. `resources/images/portada/barrio.svg`) y confirma que el auditor no revisa ficheros `.svg` (si los revisa, informa antes de seguir).
4. **Fuentes**: si Source Serif 4 ya se sirve en local en el bundle público (sin CDN). Si no, informa y propón: servirla en local o usar Source Sans 3 en negrita para el titular.
5. Si existe un fichero de configuración propio (`config/vida.php` o similar) donde encajen `portada.repositorio_url` y `portada.documentacion`, y dónde va `app.demo`. Si no existe, propón uno.
6. Si el layout operativo ya pinta la marca (componente o parcial) para reutilizarla (P11).
7. Qué clases propias necesita la pantalla que Bootstrap no cubra (fondo arena, fondo papel, etiqueta terracota «Próximamente»…). Antes de crear ninguna, comprueba si ya existe una utilidad o un color de tema que sirva. Las que falten se añaden al catálogo (`config/ui-catalogo.php`, R4 y R5) con nombre `op-portada-*` o como utilidad general si tiene sentido fuera de la portada. **Entrega la lista y espera confirmación** si son más de tres.

## Paso 1 — Configuración

1. `vida.portada.repositorio_url` (P5) y `vida.portada.documentacion` (P6): cuatro entradas con `titulo` y `url` (null), en el orden de P6.
2. `app.demo` desde `APP_DEMO` (booleano, por defecto `false`). Añádelo a `.env.example` con un comentario.

## Paso 2 — Ilustración

1. Pasa el SVG de la maqueta al fichero decidido en el paso 0.3. Colores solo de los tokens (`#2A5B8A`, `#24507A`, `#C76E4A`, `#7F3E22`, `#F5E4D9`, `#E3ECF5`, `#F2EADA`, `#E6E1D8`, `#D7CFBE`, `#8C8270`, `#6A5F4C`, `#4A3F2E` y los verdes suaves `#E2EEE4` / `#C9DDCC`, que deben estar en los tokens o sustituirse por el más cercano que sí esté). Sin `<style>`, sin scripts, sin fuentes ni imágenes embebidas. `viewBox="0 0 640 230"`, sin ancho fijo.
2. El SVG de partida está en el anexo A, al final de este documento.

## Paso 3 — Vista

1. Rehace `auth/login.blade.php` según P1, P2, P7, P9 y P11, con Bootstrap (rejilla, utilidades, `card`, `badge`) y las clases del paso 0.7. Sin estilos inline ni colores literales (R2, R3).
2. El formulario se mueve sin tocarlo (P4). Comprueba con un diff que el bloque `<form>…</form>`, los avisos de `status` y errores y los dos enlaces del final no cambian.
3. Documentación (P6): un bucle sobre la configuración; entrada sin URL como texto, con URL como enlace. La tarjeta lleva `id="documentacion"`.
4. Tarjeta «Sobre esta demo» con `@if (config('app.demo'))` (P8).
5. Accesibilidad: un solo `h1`; la cabecera es `<header>` con `<nav aria-label="Principal">`; el pie es `<footer>`; los enlaces y botones miden al menos 44 px de alto; contraste 4,5:1 en todos los textos (cuidado con el gris de las entradas sin URL y con la etiqueta «Próximamente»); orden de tabulación lógico (en escritorio, la cabecera, luego el formulario; el foco inicial sigue en el correo por `autofocus`).

## Paso 4 — Sistema de diseño (P10)

1. `docs/design-system/README.md`:
   - § Backgrounds & textures: «no illustrations behind text» se mantiene; añade que la portada y las páginas fuera de la aplicación pueden llevar una ilustración plana en su propio bloque.
   - § Imagery: nuevo párrafo «Illustrations» con las condiciones de P10 y la ilustración de la portada como referencia.
2. `docs/design-system/SKILL.md`: en la regla «No gradients… no decorative SVGs…», añade la excepción: ilustraciones planas en la portada y en páginas fuera de la aplicación, con las condiciones de P10. En la superficie operativa y en Filament sigue prohibido.

---

## Cierre

1. Suites tocadas y suite completa sin fallos nuevos. `npm run build` y `ui:auditar` en verde.
2. Documentación:
   - Sistema de diseño (paso 4).
   - `docs/modulo-usuarios-permisos.md` (o donde esté descrita la pantalla de acceso): nueva composición de la portada, configuración de la documentación (P6) y del modo demo (P8).
   - `docs/decisiones-pendientes.md`: P1–P11 como decididas.
3. BACKLOG, entrada nueva: **Página de documentación técnica.** Manuales de uso, referencia de la API, sistema de diseño y arquitectura y despliegue, enlazados desde la portada mediante `vida.portada.documentacion`. Puede llevar ilustraciones (P10). Origen: rediseño de la portada, 13 dic 2026.
4. CHANGELOG y SESSION (con P1–P11). Push y despliegue en verde.
5. Informa de qué hay que poner en el despliegue de demostración (`APP_DEMO=true`, `APP_ENV_LABEL=Demo`) y de qué hay que probar en staging: la portada en escritorio y en móvil, un acceso correcto, un acceso con contraseña errónea y el enlace de contraseña olvidada.

## Criterios de finalización

1. TF-POR-01 a 14 en verde, con los negativos comprobados.
2. En staging, la portada se ve como la maqueta en escritorio y con el formulario primero en móvil, y el acceso funciona igual que antes.
3. `ui:auditar` en verde, documentación al día y despliegue en verde.

---

# Tests — TF-POR-01 a TF-POR-14

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Configuración con `config([...])` en cada test. Ubicación: `tests/Feature/Auth/PortadaTest.php`; los tests de saludo de `LoginTest` se mantienen. **[negativo]** = debe fallar sin la protección o la regla.

## Grupo A — Contenido (P1, P2, P8)

**TF-POR-01 — Presentación**: `GET /login` → 200; se ven el antetítulo, el titular y el párrafo de P2.

**TF-POR-02 — Sin aviso de acceso restringido** **[negativo]**: el HTML no contiene «Acceso restringido a personal autorizado» ni «responsable de unidad». Sustituye al test actual `la_pantalla_de_login_muestra_el_texto_de_acceso_restringido_correcto`.

**TF-POR-03 — Sin pastillas antiguas**: el HTML no contiene «Plataforma integrada de servicios sociales» ni la lista de áreas funcionales.

**TF-POR-04 — Ilustración**: hay un `<img>` con `alt=""` cuyo `src` apunta al fichero de la ilustración, y el fichero existe.

**TF-POR-05 — Demo activada**: con `app.demo = true` → se ve «Sobre esta demo».

**TF-POR-06 — Demo desactivada** **[negativo]**: con `app.demo = false` → no se ve «Sobre esta demo».

**TF-POR-07 — Etiqueta de entorno**: con `app.env_label = 'Demo'` → la tarjeta de acceso muestra «Demo»; con `'Staging'` → «Staging».

## Grupo B — Software libre y documentación (P5, P6)

**TF-POR-08 — Enlace al repositorio**: con `vida.portada.repositorio_url = 'https://example.org/repo'` → la cabecera y el botón «Contribuir en GitHub» enlazan a esa URL; el HTML no contiene la URL por defecto.

**TF-POR-09 — Documentación sin URL** **[negativo]**: con las cuatro entradas sin URL → se ven los cuatro títulos y «Próximamente»; ninguno es un enlace (ni `href="#"`); el enlace «Documentación» de la cabecera apunta a `#documentacion` y lleva «Pronto».

**TF-POR-10 — Documentación con URL**: con «Referencia de la API» con URL → esa entrada es un enlace a esa URL y las otras tres siguen como texto.

**TF-POR-11 — Toda la documentación disponible**: con las cuatro con URL → no aparecen «Próximamente» ni «Pronto».

## Grupo C — Formulario sin cambios (P4)

**TF-POR-12 — Campos y enlaces**: el formulario envía a `login.post` con `@csrf`, tiene `email` (con `autofocus` y `autocomplete="email"`) y `password` (con `autocomplete="current-password"`), el botón «Entrar» y los enlaces «¿Olvidaste tu contraseña?» y «Contacta con soporte».

**TF-POR-13 — Acceso correcto**: un usuario válido inicia sesión desde la portada y se le redirige como hoy.

**TF-POR-14 — Error de credenciales**: con una contraseña errónea, la portada vuelve a mostrarse con el mensaje de error y el correo conservado (`old('email')`).

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Contenido | TF-POR-01..07 | |
| B — Software libre y documentación | TF-POR-08..11 | |
| C — Formulario sin cambios | TF-POR-12..14 | |

---

# Anexo A — SVG de la ilustración (maqueta B)

Cópialo al fichero del paso 0.3 y revisa los colores según el paso 2.1.

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 230">
        <rect x="0" y="0" width="640" height="230" rx="14" fill="#F2EADA"></rect>
        <g transform="translate(540 58)" fill="none" stroke-width="4"><circle r="30" stroke="#C76E4A" opacity="0.35"></circle><circle r="20" stroke="#C76E4A" opacity="0.6"></circle><circle r="10" stroke="#C76E4A"></circle></g>
        <rect x="0" y="196" width="640" height="34" fill="#E6E1D8"></rect>
        <rect x="0" y="194" width="640" height="4" fill="#D7CFBE"></rect>
        <g><rect x="40" y="120" width="84" height="76" rx="6" fill="#E3ECF5"></rect><path d="M32 124 l50 -40 l50 40 z" fill="#2A5B8A"></path><rect x="72" y="160" width="20" height="36" rx="3" fill="#2A5B8A"></rect><rect x="52" y="136" width="14" height="14" rx="2" fill="#FFFFFF"></rect><rect x="98" y="136" width="14" height="14" rx="2" fill="#FFFFFF"></rect></g>
        <g><circle cx="160" cy="150" r="24" fill="#E2EEE4"></circle><circle cx="174" cy="134" r="18" fill="#C9DDCC"></circle><rect x="160" y="160" width="6" height="36" rx="3" fill="#8C8270"></rect></g>
        <g><rect x="210" y="76" width="200" height="120" rx="8" fill="#FFFFFF" stroke="#D7CFBE" stroke-width="2"></rect><rect x="210" y="76" width="200" height="26" rx="8" fill="#2A5B8A"></rect><rect x="210" y="92" width="200" height="10" fill="#2A5B8A"></rect>
          <g fill="#E3ECF5"><rect x="228" y="116" width="30" height="22" rx="3"></rect><rect x="268" y="116" width="30" height="22" rx="3"></rect><rect x="322" y="116" width="30" height="22" rx="3"></rect><rect x="362" y="116" width="30" height="22" rx="3"></rect><rect x="228" y="150" width="30" height="22" rx="3"></rect><rect x="362" y="150" width="30" height="22" rx="3"></rect></g>
          <path d="M290 196 v-30 a20 20 0 0 1 40 0 v30 z" fill="#C76E4A"></path></g>
        <g><rect x="440" y="104" width="70" height="92" rx="6" fill="#F5E4D9"></rect><path d="M432 108 l43 -34 l43 34 z" fill="#C76E4A"></path><rect x="466" y="164" width="18" height="32" rx="3" fill="#7F3E22"></rect><rect x="452" y="122" width="14" height="14" rx="2" fill="#FFFFFF"></rect><rect x="484" y="122" width="14" height="14" rx="2" fill="#FFFFFF"></rect></g>
        <g><rect x="536" y="128" width="72" height="68" rx="6" fill="#E3ECF5"></rect><path d="M528 132 l44 -30 l44 30 z" fill="#24507A"></path><rect x="562" y="162" width="18" height="34" rx="3" fill="#24507A"></rect></g>
        <g><circle cx="196" cy="176" r="7" fill="#7F3E22"></circle><rect x="188" y="185" width="16" height="22" rx="8" fill="#C76E4A"></rect>
          <circle cx="214" cy="182" r="5" fill="#4A3F2E"></circle><rect x="208" y="189" width="12" height="16" rx="6" fill="#2A5B8A"></rect>
          <circle cx="420" cy="174" r="7" fill="#4A3F2E"></circle><rect x="412" y="183" width="16" height="24" rx="8" fill="#6A5F4C"></rect><path d="M432 186 l6 22" stroke="#4A3F2E" stroke-width="3" stroke-linecap="round"></path>
          <circle cx="620" cy="176" r="7" fill="#7F3E22"></circle><rect x="612" y="185" width="16" height="22" rx="8" fill="#2A5B8A"></rect></g>
      </svg>
```
