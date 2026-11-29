# Instrucciones CLI — Páginas grandes, fase 2: trait VinculaCita y widget AccesosRecientes

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (fase 2) y el análisis (vínculo de cita y accesos recientes).
**Estado:** ejecutable cuando la fase 1 esté cerrada en `master`. PG-1 confirmada (retirar): la ficha no monta el widget. PG-7 confirmada: Encargo entra en el trait.
**Tests:** TF-PG-07 a TF-PG-14. Regresión: `CiudadanoPageTest`, `FichaCiudadanoPageTest`, `FichaAtencionTest` (cita + atención), tests de Encargo que cubran `?cita=` / `vincularCita`, `AccesosExpedienteTest`, `PanelAccesosRecentesTest`, `ConsultasExpedienteTest`.

Lee primero el índice y las lecturas previas. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

Dos extracciones pequeñas y repetidas, cada una en su módulo, sin tocar todavía relaciones, UC, resumen, herramientas de la HS ni secciones del plan.

## 1. Trait `VinculaCita` (PG-7)

Comprobado en `8fce6268`. Las tres páginas ya comparten el mismo contrato, no un `citaId` ni un método `vincularCita()`:

- Propiedad `#[Url(as: 'cita', except: null)] public ?int $citaPedida = null`.
- Flag `public bool $vincularCita = true` (casilla: si la actuación se vincula a la cita propuesta). **No es un método.**
- Computed `citaVinculable()` que delega en `AtencionCitaService::citaVinculable($ciudadanoId, $user, $this->citaPedida)`:
  - `CiudadanoPage` L1070, con `$this->historia->ciudadano_id`.
  - `FichaCiudadanoPage` L1387, con `$this->ciudadanoId`.
  - `EncargoPage` L410, con `$this->persona->id`.
- Tras guardar, se limpia la propuesta: `CiudadanoPage::olvidarCita()` (L1192, hoy `private`) hace `$this->citaPedida = null`, `$this->vincularCita = true` y `unset($this->citaVinculable)`. La ficha y Encargo hacen lo mismo en línea al final de su `guardar*`.

El trait vive en `Modules\Agenda\Livewire\Citas\Concerns\VinculaCita`, **junto a** `FormularioSolicitudCita` (ese directorio ya existe). No lo pongas en Intervención ni en Ciudadanía: la cita es de Agenda.

El trait:

- Declara `$citaPedida` (con el mismo `#[Url]`), `$vincularCita` y el computed `citaVinculable()`.
- No puede hardcodear el id de la persona: cada página implementa un hook (por ejemplo un método abstracto o `ciudadanoIdParaCita(): int`) que devuelve el ciudadano de esa pantalla.
- Expone `olvidarCita()` (público o protegido, el que permita llamarlo desde los `guardar*` de la página o del hijo). La ficha y Encargo dejan de copiar el bloque en línea.
- La regla de «cita vinculable» sale solo de `AtencionCitaService`. No la reimplementes en el trait.

Las tres páginas usan el trait y **borran** la copia local. Las vistas siguen leyendo `$this->citaVinculable` y el flag `$vincularCita` (en la HS, p. ej. el enlace a `intervencion.valoracion.nueva`). No cambies el contrato de la URL `?cita=`.

**Fuera del trait** (se quedan en `EncargoPage`): citar huecos del centro del encargo (`citar()`, `CitasEncargo`, `tipoCitaId`, propuesta de slots). Ese flujo no lo tienen la HS ni la ficha. Documenta en el CHANGELOG si el hook de id de persona o la visibilidad de `olvidarCita` exigen un ajuste mínimo.

## 2. Widget `AccesosRecientes`

Nuevo componente Livewire en `Modules\Intervencion\Http\Livewire\AccesosRecientes`, junto a `DetalleAccesoDrawer`. Vista en el mismo módulo.

Responsabilidad:

- Recibe la historia (o el sujeto de auditoría que ya usa `actividadReciente` / `accesosRecientes`). Autoriza `historia.leer` (o el ability que ya aplica `puedeVerAccesos`).
- Lista corta vía `AccesosExpedienteQuery` (la misma que ya usan las páginas). Respeta `puedeVerTodosLosAccesos` / el ability de ver todos: quien no lo tiene solo ve los propios.
- Reutiliza `intervencion.detalle-acceso-drawer`. El click abre el drawer con el evento que ya exista (`abrir-detalle-acceso` o el que use la ficha). No reescribas el drawer.
- **PG-3:** el widget **no** registra una lectura de expediente. Carga con `registrar: false` o recibe el modelo ya autorizado por el padre. El padre sigue auditando una sola vez en `mount`.

Montaje:

- Historia Social (`ciudadano-page.blade.php`): sustituye el bloque de accesos recientes del padre. Quita de `CiudadanoPage` `accesosRecientes()` (L407) y, si ya no se usan en el padre, `puedeVerTodosLosAccesos()` (L425).
- Ficha (PG-1): **no** monta este componente. Ya no calcula `actividadReciente` desde la fase 1 y no se pinta el widget.

No copies HTML. Un solo Blade compartido.

## Fuera de alcance de esta fase

- Relaciones, UC, resumen de persona, herramientas de la HS, secciones del plan.
- Cambiar `AccesosExpedienteQuery`, el drawer o el modelo de `audits`.
- Añadir un menú `⋯` o una pantalla nueva de expediente.
- Extraer más traits de Encargo (solo el vínculo de cita).

## Al terminar

Cierre común del índice. Commits sugeridos (uno o dos, no un monolitico):

- `refactor(agenda): trait VinculaCita compartido por HS, ficha y encargo`
- `refactor(intervencion): widget AccesosRecientes extraído de la Historia Social`

---

## Tests de esta fase

Además de los de regresión, cubre el trait en las **tres** páginas y el widget.

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-07 | Con `?cita=` de una cita vinculable, `CiudadanoPage` y `FichaCiudadanoPage` exponen la cita. Tras `olvidarCita()`, deja de exponerse y la URL se limpia igual que ahora. | [positivo] |
| TF-PG-08 | `EncargoPage` vincula la misma cita con el trait (`$citaPedida`, `$vincularCita`, `citaVinculable()`). El citar huecos (`CitasEncargo`) sigue en la página y no se ha roto. | [positivo] |
| TF-PG-09 | Una cita no vinculable (otro ciudadano, estado inválido, o sin permiso) no se expone. [negativo] | [negativo] |
| TF-PG-10 | El widget en la Historia Social muestra los accesos recientes que ya cubría `PanelAccesosRecentesTest` / `AccesosExpedienteTest`. | [positivo] |
| TF-PG-11 | Un usuario que solo puede ver los propios no ve accesos ajenos ni abre su detalle. [negativo] | [negativo] |
| TF-PG-12 | Abrir el drawer desde el widget no registra una segunda lectura de la persona o de la historia (PG-3). El `mount` del padre sí registra una. [negativo de auditoría] | [negativo] |
| TF-PG-13 | La ficha no monta el widget `AccesosRecientes` (PG-1). Ya cubierto por TF-PG-04; este test lo reafirma tras extraer el widget de la HS. | [negativo] |
| TF-PG-14 | `ConsultasExpedienteTest` sigue bajo techo. El widget no dispara una query N+1 distinta de la que ya hacía el padre. | [positivo, techo] |
