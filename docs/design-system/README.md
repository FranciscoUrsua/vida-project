# VIDA 360 Design System

**VIDA 360** — *Visión Integral de la Persona en Atención Social* — is the social-services management platform of the Ayuntamiento de Madrid. It is a calm, professional tool used every working day by social workers, administrators, and municipal supervisors to manage citizen case histories, benefits (*prestaciones*), centres, intervention plans and follow-ups.

This folder is the design system that drives every UI, slide, prototype, mock and asset produced for VIDA 360. It is organised around three ideas that guide every visual decision:

1. **Warm calm, not cheerful.** Citizens in contact with social services are often in vulnerable situations. The product must feel serious, respectful and reassuring — never gamified, never loud.
2. **Present what the professional needs, when they need it.** Density is professional and controlled: operational screens should be scannable and efficient on desktop, with complexity revealed on demand. Negative space is structural, not decorative.
3. **Legibility above all.** Large, comfortable type. High contrast. Generous line-height. No decorative fonts. No thin weights on body copy.

---

## Product context

VIDA 360 is a Laravel 12 / PHP 8.5 monolith with a Blade + Livewire + Alpine.js frontend styled **only with Bootstrap 5.3** (tokens as Sass/Bootstrap variables, a closed catalogue of `op-*` components), and a Filament 5.x admin backoffice that keeps its own Tailwind theme. See `docs/instrucciones-cli/2026-09-bootstrap-unico.md`. Interfaces split into two distinct surfaces with different ergonomics:

- **Filament backoffice** — configuration, catalogues, users, roles, permissions. Table-dense, keyboard-driven.
- **Livewire operational surface** — the daily professional workspace: citizen histories, intervention plans, notes, agenda, prescriptions, alerts, internal messaging. New operational UI is built on **Bootstrap 5.3** (installed locally via npm + Vite) as the primitive layer, with VIDA tokens applied as Bootstrap variables and a shared `op-*` product component library on top. Structural inline styles are not used.

Two kinds of people use it, with different access rules:
- `Usuario` — staff (social workers, supervisors, admins). They log in.
- `Ciudadano` — citizens receiving services. They do not log in; their record is the object of care.

### Core domain concepts the design must respect
- **TSR** (*Trabajador Social de Referencia*) — the one social worker responsible for each citizen's global view.
- **SIA** (*Servicio de Información y Asesoramiento*) — the front-of-house service that triages demands.
- **Historia Social** — the single, unique record of a citizen. Pertenece al ciudadano, no al profesional.
- **Plan de intervención** — the action plan; a citizen can have several active in parallel (ASP + one or more specialised).
- **Prestación** — a benefit (service or monetary). Referenced from a municipal catalogue of ~112 entries organised into 8 *objetivos generales*.
- **Centros, redes, plazas, actividades** — places, pools, beds/slots, activities.
- **Alertas** — app-generated notifications with two severities: `aviso` (dismissible) and `alerta` (requires explicit acknowledgement within 4 working hours).
- **Colectivos especialmente protegidos** — minors, gender-violence victims — require prior authorisation to read their record. This is a UI flag, not a hidden field. The banner is shown only to intervencion when they try to open sensitive data (social situation, health, Historia Social content), never on identification/contact views or to consulta_basica and tramitacion, because the banner itself would reveal the protection.

### Sources consulted to build this system
- GitHub repo: `FranciscoUrsua/vida-project@master` (imported on demand via `github_read_file` / `github_import_files`)
  - `README.md`, `AGENTS.md` — introducción, entorno y metodología vigentes; `CLAUDE.md` es histórico
  - `docs/principios-vida360.md` — design principles, tone, privacy posture
  - `docs/documentacion-proyecto.md` — mapa de documentación y referencias a las especificaciones funcionales
  - `docs/glosario.md`, `docs/modulo-*.md` — module briefs (ciudadanía, agenda, centros, documentos, integraciones, intervención, mensajes, prestaciones, usuarios-permisos)
  - `vida/resources/views/livewire/admin/gestor-unidades-organizativas.blade.php` — Livewire page rendered inside Filament (Tailwind); not a reference for the operational surface
  - `vida/resources/views/filament/prestaciones/snapshot-modal.blade.php` — Filament partial showing the admin table style
- The original `vida/resources/views/welcome.blade.php` was the stock Laravel welcome page with no VIDA branding; it was not used as a reference and is not imported.

Nothing visual was pre-designed in the codebase — there is no figma file, no brand book, no logo. **The visual language in this system is a proposal derived from the product's values and stated principles** (see Visual Foundations). Flagged for user review below.

---

## Content fundamentals

**Language.** Spanish, always. Code comments, UI strings, model names, error messages — all Spanish (*Principio 4.7*). English only for unavoidable technical terms (`API`, `log`, `token`).

**Voice.** Professional, neutral, direct. We speak to a trained social worker, not a consumer. We never patronise. We never celebrate. We do not use exclamation marks in UI copy except for destructive confirmation (`¡Atención!`).

**Person.** Default to impersonal/infinitive for system-initiated copy (`Buscar ciudadano…`, `Añadir apunte`, `Guardar cambios`). Use *usted* only in citizen-facing surfaces (if/when citizens gain access); in the professional tool, use actions and objects, not second person.

**Casing.** Sentence case for everything — buttons, titles, menu items, tabs. No ALL CAPS except for two-letter acronyms in context (DNI, NIE, UO, TSR, SIA, ASP, VG, PSH, RGPD). No Title Case on buttons.

**Terminology (fixed).**
- *Ciudadano/a*, never "usuario", "cliente", "beneficiario" in UI (internally *Ciudadano* is the model — preserve).
- *Historia Social*, not "expediente" in UI (even though colloquially equivalent).
- *Plan de intervención*, not "plan de actuación".
- *Prestación*, not "ayuda" or "beneficio".
- *Trabajador/a Social de Referencia* or TSR — spell out at first reference on a screen, use acronym afterwards.
- *Apunte* — a dated professional note attached to a Historia Social.
- *Derivación* — referral from ASP to specialised attention.

**Numbers & dates.** Spanish conventions. Date: `14 abr 2026` or `14/04/2026`. Time: 24h (`09:30`). Currency: `€` after the amount with a space (`420,00 €`).

**Empty states.** Factual, no apology.
- Good: *Aún no hay apuntes en esta historia social.*
- Bad: *¡Ups! Parece que todavía no hay nada por aquí.*

**Confirmations.** Explicit action verbs in both buttons.
- Good: *Cancelar* / *Eliminar apunte*
- Bad: *No* / *Sí*

**Protected records.** Clear, neutral warning with action — never sensational.
- Good: *Este ciudadano pertenece a un colectivo especialmente protegido. Es necesario solicitar acceso antes de consultar su historia social.*

**Emoji.** Not used in product UI. Emoji may appear in onboarding email templates or celebratory admin messages at the user's discretion — never in operational screens.

**AI-generated content.** Must be labelled. When a suggestion, classification or alert comes from an AI component, show a small `Sugerencia IA` tag and require explicit professional validation before any consequence (*Principio 3.10*). Copy does not use emojis or sparkles — a plain text badge plus the `sparkles` icon (`<x-heroicon-o-sparkles />`).

---

## Visual foundations

### Mood
Warm neutrals + one trustworthy blue + one caring terracotta accent. White space carries structure. No gradients except as a single very subtle fog from the top of hero banners. No glassmorphism. No neon. No dark gradients. Interfaces read as "well-lit municipal office", not "startup dashboard".

### Colour
- **Primary — `--color-primary` / `#2A5B8A`** — *Azul Retiro*, a deep lake-blue. Used for primary actions, selected states and focus rings. Derived from the `blue-600/700` pair already present in Livewire templates, desaturated to feel calmer and more institutional.
- **Accent — `--color-accent` / `#C76E4A`** — *Terracotta Madrileña*, a warm burnt-sienna. Used sparingly for highlights, hero shapes and to signal the citizen-care side of the product. Not for clickable actions. Como color de tema Bootstrap `accent`, usar `bg-accent-subtle` y `text-accent-emphasis` para etiquetas de acento (DS-2026-12-13-01).
- **Neutrals** — a warm grey ramp (`--color-ink-*`) tuned slightly towards sepia rather than pure grey, so text on background feels softer.
- **Semantic** — four functional colours, kept muted: `--color-success` sage-green, `--color-warning` amber ochre, `--color-danger` brick-red, `--color-info` mid-blue.
- **Protección especial:** color ciruela, como acento de borde o aviso cuando la especificación permite mostrar el estado. No identificar automáticamente menores o VVG con la marca de protección especial. Ver [Ciudadanía](../modulo-ciudadania.md) §3.6 y §6.3; no filtrar información por el propio color o aviso a quien no pueda verla.

### Typography
- **Primary:** *Source Sans 3* (Adobe / Google Fonts). Humanist sans, designed for long-form UI text, excellent legibility at small sizes. Weights used: 400, 500, 600, 700.
- **Display:** *Source Serif 4*, used only for large hero titles in marketing / onboarding / empty-state hero. Not used in product chrome.
- **Mono:** *JetBrains Mono*, used only for codes (`010101`), DNIs/NIEs, audit log identifiers.

All three are loaded from Google Fonts via `stylesheets/colors_and_type.css` — no font files are shipped and none need to be. If the municipality mandates a specific branded family (e.g. a licensed *Gotham* / *Mercury*-style typeface), we'll swap on request.

### Scale
A modest type scale. Body is `16px` minimum. Smallest UI label is `12px` (metadata only). Line-heights are generous: `1.5` for body, `1.35` for titles. Never use letter-spacing on body; `-0.01em` on display sizes only.

**Títulos principales de la superficie operativa (DS-2026-12-27-03):** El tamaño es `$vida-titulo-pagina`. El `h1` lo pone la pantalla, sin clases de tamaño; si no lo pone, lo es el título de la barra superior. tamaño uniforme de `1.5rem` (24 px con raíz de 16 px), mediante un único token/estilo común y un `h1` semántico por página. Respetar jerarquía de encabezados; no reducir el `h1` simulando otro nivel con clases dispersas. No se aplica esta regla a la portada pública, PDF ni Filament.

### Spacing
4-point scale (`4, 8, 12, 16, 24, 32, 48, 64, 96`). Expressed as `--space-1` … `--space-9`.

### Corner radii
- `--radius-sm` `4px` — inputs, small tags.
- `--radius-md` `8px` — buttons, cards.
- `--radius-lg` `14px` — dialogs, elevated panels.
- `--radius-pill` `999px` — status chips.

No hard-edged rectangles anywhere. No heavily rounded "mobile app" blobs either.

### Elevation & shadow
Two shadow primitives, both warm:
- `--shadow-1` — resting card lift, `0 1px 2px rgba(29, 22, 14, .04), 0 1px 3px rgba(29, 22, 14, .06)`.
- `--shadow-2` — floating panels, modals, `0 8px 24px rgba(29, 22, 14, .08), 0 2px 6px rgba(29, 22, 14, .05)`.
No inset shadows except a 1px inner on focused inputs.

### Borders
Default divider: `1px solid #E6E1D8`. Strong divider (section breaks): `1px solid #D7CFBE`. Borders are always present on data tables and input rows — we never rely on background colour alone.

### Cards
Flat-ish. White background, `1px` border, `--shadow-1`, `--radius-md`. Never shadow without border; never border without padding. Card title sits above content with 16px gap; no horizontal rule under the title by default.

### Backgrounds & textures
- App background: `--color-paper` `#FAF7F1` — very soft cream.
- Content surfaces: `#FFFFFF`.
- Section hero backgrounds (rare): `--color-sand` `#F2EADA`, with a single wide terracotta circle clipped at low opacity as a motif — never a photograph, never a gradient.
- No repeating patterns, no grain, no noise, no illustrations behind text.
- Excepción aprobada para la portada de acceso y páginas exteriores a la aplicación (documentación técnica, sistema de diseño, arquitectura): una ilustración plana en su propio bloque, nunca detrás del texto.

### Imagery
Iconography instead of photos wherever possible (see ICONOGRAPHY). When a photograph is needed (e.g. a centre's exterior), treat it with a warm duotone filter — terracotta + cream — to keep it calm and consistent. Edges always rounded to `--radius-md`.

### Animation
- Transitions are 160ms `cubic-bezier(.2,.6,.2,1)` (ease-out, slight overshoot *disabled*).
- No bounce. No spring. No shimmer.
- Use animation to explain state change (a panel sliding in, a row highlighting after save), never for delight.
- Skeleton loaders fade in at 120ms; replace with content on load, no stagger.

### Hover
- Buttons darken by 4% (lightness in OKLCH). No shadow change on hover.
- Links gain a 1px underline (if not already underlined).
- Cards that are clickable get a `1px` darker border on hover, no transform.

### Press / active
- Buttons: additional -4% lightness and a 1px inset translate (`transform: translateY(1px)`), 60ms.
- No scale transforms.

### Focus
Always visible. `2px` outline in `--color-primary` with a `2px` offset. Keyboard focus is a first-class interaction.

### Disabled
50% opacity + `cursor: not-allowed`. No further style change — the opacity tells the whole story.

### Transparency & blur
Used only on modal scrims: `rgba(29, 22, 14, .40)` + `backdrop-filter: blur(2px)`. Nowhere else.

### Layout rules
- Un menú lateral común en escritorio (`MenuOperativo` y `RegistroMenu`), con entradas según permisos y capacidades; no un menú independiente ni selector de rol activo. El centro de trabajo se muestra en la barra superior.
- A persistent top header (56px) with breadcrumb, search, user menu, alerts bell.
- Content area is max 1280px wide, centred when viewport exceeds it. Internal forms and tables sit in a 2-column `40% / 60%` split on wide screens.
- Filament backoffice uses its own default chrome; we only restyle tokens (colours + radii + type).

### Responsive strategy
VIDA 360 operational UI is **desktop first**, not mobile first. The primary usage context is a professional workstation, with dense screens that require simultaneous access to context, chronology, actions and comparison. We optimise first for `>=1024px`, and especially for `>=1280px`, where the professional daily workflow happens.

Responsive behaviour is still required, but its job is to avoid breakage and preserve task continuity, not to guarantee full parity across devices. On tablet and mobile:
- complex operational screens may simplify, stack, collapse or defer secondary panels;
- tables and multi-panel workspaces do not need to preserve the full desktop information density;
- when a workflow genuinely needs mobile ergonomics, it should be designed as a dedicated task-specific view, removing anything not essential to that action.

Do not degrade desktop workflows in order to make every operational screen fully equivalent on small screens. In VIDA 360, mobile support is a constrained fallback by default, and a first-class target only for flows explicitly designed for mobile use.

### Data tables
- Header row is `--color-sand`, body rows white, hover `--color-paper`.
- Row height `52px` (comfortable), `40px` (compact toggle).
- First column often carries an avatar or icon (24px).
- Truncation uses ellipsis + tooltip; never wrap in data tables.

### Status chips
Pill (`--radius-pill`), `12px` text, `600` weight, uppercase-off. Background is the semantic colour at 12% alpha, text is the semantic colour at full strength. Examples:
`Activo` (success), `Pendiente` (warning), `Vencida` (danger), `Escalada` (info), `Aprobación previa` (protected).

Las fechas abreviadas salen de `App\Support\FechaCorta` («14 abr 2026»). El color de un badge que depende de un valor sale de `Tono`; `ui:auditar` rechaza elegirlo en la vista.

---

## Iconography

**Icon set.** A single library across the entire product: **[Heroicons](https://heroicons.com)** via `blade-ui-kit/blade-heroicons` (Composer package). Icons are rendered server-side as inline SVGs — no JavaScript, no CDN, no icon font. Filament uses Heroicons natively; the Livewire operational surface uses the same library via Blade components.

- **Usage:** `<x-heroicon-o-name class="icon-16" aria-hidden="true"/>` (outline style). Use solid (`s-`) only for emphasis or filled states (e.g. active notification badges).
- **Dynamic names:** `<x-dynamic-component :component="'heroicon-o-' . $name" />`.
- **Sizes (CSS utility classes):** `icon-12`, `icon-13`, `icon-14`, `icon-16`, `icon-20`. Set `width` and `height` in `_op-components.scss`.
- **Colour:** inherits `currentColor`. Never two-tone.
- **Do not add** Bootstrap Icons, Tabler Icons, Font Awesome or any other icon library.

**Loading.** `blade-ui-kit/blade-heroicons` renders SVG at PHP compile time. No additional JS setup required.

**Emoji.** Never as UI primitives. Only permissible in free-text user-generated content (e.g. a note a professional types).

**Unicode.** Used only for typographical marks: `—` em dash in empty states, `·` middot as meta separator, `›` chevron for breadcrumbs when no icon is available.

**Logos & wordmark.** No municipal logo is shipped with the repo. A provisional VIDA 360 wordmark has been drafted as `vida360-wordmark.svg` using the product typography. **Flagged** — please provide the real municipal logo usage rules if this is to appear alongside the Ayuntamiento de Madrid brand.

**Ilustraciones.** Solo en la portada de acceso y páginas exteriores a la aplicación: SVG propio, colores de los tokens, formas planas sin degradados ni sombras, bloque independiente y `alt` apropiado (vacío si es decorativa). Referencia: `vida/public/images/portada/barrio.svg`. No se permiten en la superficie operativa ni en Filament. Los estados vacíos usan un único icono Heroicons y su texto.

---

## Folder contents

| Path | What it is |
|---|---|
| `README.md` | This file — the one document to read first. |
| `SKILL.md` | Portable skill descriptor for Claude Code / agents. |
| `stylesheets/colors_and_type.css` | Design tokens for design artifacts only. The application does not load it: operational and public surfaces take tokens from `vida/resources/scss/_bootstrap-overrides.scss` and `_vida-sass-tokens.scss`; Filament from its theme. Never use `var(--color-*)` outside Filament. |
| `vida360-mark.svg` | Provisional VIDA 360 mark. |
| `vida360-wordmark.svg` | Provisional VIDA 360 wordmark. |

---

*Flagged uncertainties are collected at the bottom of this turn's summary.*
