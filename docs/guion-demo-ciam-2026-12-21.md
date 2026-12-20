# Guion de la demo de VIDA360 a las responsables de los CIAM — 21 de diciembre de 2026

**Entorno:** staging, mundo «Prueba CIAM» (datos ficticios, etiqueta `TEST_CIAM`).
**Duración:** unos 60 minutos de demo y 20–30 de preguntas.
**Hilo conductor:** la identidad única de la persona. Carmen ya existe en VIDA porque la atendieron en su CSS; el CIAM la encuentra, la atiende desde sus competencias y nadie repite lo que ya se sabe.
**Lo que queremos que se lleven:** que VIDA360 no es una aplicación para el CIAM, sino la de los servicios sociales del municipio, y que el CIAM entra en ella con su manera de trabajar, sus planes y sus instrumentos, configurados y no programados.

---

## 0. Antes del 21 (checklist)

| # | Qué | Quién | Estado |
|---|---|---|---|
| 1 | Lanzar en staging el seeder de Alba (`DemoCiamConsentimientosSeeder`, primero con `CIAM_DEMO_DRY_RUN=1`) | Desarrollador | Hecho (16 dic, según CHANGELOG) |
| 2 | Arreglar el domicilio «—» del documento del plan (`plan.blade.php:166`, `domicilio` → `direccion_texto`) | CLI | Hecho (16 dic, según CHANGELOG) |
| 3 | Arreglar el `{{ numero_pagina }}` literal en el pie del documento | CLI | Hecho (16 dic, según CHANGELOG) |
| 4 | Quitar el «N. » del texto de los objetivos del catálogo (sale «1. 1. Restablecer…») | CLI (datos) | Hecho (16 dic, según CHANGELOG) |
| 5 | Ensayo completo en el navegador, con cada usuario, siguiendo este guion. Anotar lo que falle o confunda | Tú | 18 o 19 dic |
| 6 | Un perfil de navegador (o ventana privada) por usuario, ya identificado, para cambiar de uno a otro sin escribir contraseñas delante del público. Contraseñas en `credenciales-demo.json` | Tú | El mismo 21 |
| 7 | Comprobar que Carmen **no** tiene aún PIA ni nada en el CIAM (si el ensayo los creó, recargar su escena o usar otra persona del CSS) | Tú | Tras el ensayo |
| 8 | Llevar impresa una hoja de encuesta del taller de Inés, rellenada a mano, para grabarla en directo | Tú | El mismo 21 |
| 9 | Comprobar el estado limpio actual y recrear la instantánea `demo-ciam` antes de usarla para restaurar; la del 16 dic no incluye los datos añadidos el 17 | Responsable | **Hecho según confirmación del responsable (20 dic)** |
| 10 | Tras cada sesión, restaurar únicamente la instantánea actualizada y ejecutar `demo:ciam:comprobar` | Responsable | Tras cada sesión |

El responsable confirma el 20 dic que `demo-ciam` ha sido recreada y comprobada. No utilizar la copia antigua del 16 dic. Consultar el procedimiento en `SESSION.md`; una restauración devuelve toda la base compartida y la custodia al estado de la instantánea, por lo que solo la ejecuta el responsable entre sesiones. ChatGPT no ha accedido al servidor ni ha ejecutado restauraciones, comprobaciones o seeders. El Markdown es la copia de trabajo: el PDF exportado anteriormente no incorpora por sí mismo esta actualización.

**Coincidencias de nombre:** la directora se llama Carmen (Ortega) y la trabajadora social del CIAM, Lucía (Benítez); las personas atendidas son Carmen Ruiz Dorado y Lucía Moreno Gil. **Busca siempre por apellidos.**

---

## 1. Usuarios

| Login | Persona | Centro | Rol en VIDA | Escenas |
|---|---|---|---|---|
| `aux1.ciam@vida.local` | Silvia Prieto, auxiliar de recepción | CIAM Puente de Vallecas | consulta básica | 1, 6 |
| `ts1.ciam@vida.local` | Lucía Benítez, trabajadora social | CIAM Puente de Vallecas | intervención | 2 |
| `ts1.css@vida.local` | Trabajadora social del CSS | CSS Entrevías | intervención | 3 |
| `psicologa.ciam@vida.local` | Marta Iglesias, psicóloga | CIAM Puente de Vallecas | intervención | 4, 7 |
| `abogada.ciam@vida.local` | Elena Rubio, abogada | CIAM Puente de Vallecas | intervención | 4 (breve) |
| `psicologa.infantil.ciam@vida.local` | Irene Salvador, psicóloga infantil | CIAM Puente de Vallecas | intervención | 5 |
| `dir.ciam@vida.local` | Carmen Ortega, directora | CIAM Puente de Vallecas | intervención + supervisión | 8 |
| `admin@vida.local` | Administración del sistema | — | adm_sistema (Filament) | 9 |

## 2. Personas

| Persona | Situación al empezar | Escenas |
|---|---|---|
| **Carmen Ruiz Dorado** (38) y su hijo **Mario** (9) | Alta en el CSS Entrevías en julio: NIF, unidad de convivencia, ficha sociodemográfica, Historia Social con PISO activo de la TS del CSS. **Nada en el CIAM** | 1, 2, 3 |
| **Lucía Moreno Gil** (42), protegida | Centro territorial asignado: CSS Entrevías; Historia Social en el CIAM (la asignación territorial no concede autoridad de acceso): valoraciones, E-EIIM pre (septiembre) y post (diciembre), plan de seguridad, PIA social (TS) y PIA psicológico (psicóloga) | 1, 3, 4 |
| **Alba Herrera Moreno** (11), hija de Lucía, protegida | Consentimiento de atención psicológica otorgado y PIA infantil activo | 5 |
| **Nerea Vidal Campos** (14) y su madre **Yolanda** | Historia en el CIAM; **sin consentimiento** | 5, 6 |
| **Inés Navarro Lozano** (29) | Malestares de género: entrevista, E-EIIM pre y post, PIA trimestral, grupo «Cuerpo, cuidados y malestar» con seis sesiones, una encuesta del taller grabada | 7 |
| **Rosario Delgado Fuentes** (61), protegida | Madre de una víctima mortal: valoración del duelo y PIA de familiares | 4 (opcional) |

---

## 3. Guion

Cada escena: quién entra, qué hace, qué se quiere mostrar (flujo, acceso, denegación, interfaz) y la frase que debería quedarse.

### Apertura (3 min) — sin pantalla

- VIDA360 es la aplicación de **todos** los servicios sociales del municipio: CSS, mayores, jóvenes, CIAM… Una persona, una historia, muchos profesionales.
- Tres principios que van a ver: **identidad única** (la persona existe una vez), **cada profesional desde su competencia** (ve y hace lo que le corresponde), **configurar, no programar** (sus documentos entran sin esperar a un desarrollo).
- Hoy hay datos de prueba de un CIAM y un CSS. Algunas cosas están a medio hacer y lo diremos.

### Escena 1 — Recepción: Carmen ya existe (7 min)

**Usuario:** `aux1.ciam` (Silvia, recepción).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Carmen llega al CIAM. Silvia la busca por «Ruiz Dorado» (o por el NIF 50873142B) | **Flujo / identidad única:** la encuentra. La dieron de alta en el CSS Entrevías en julio. No se crea otra persona |
| 2 | Abre su ficha | **Interfaz de recepción:** datos identificativos y de contacto, unidad de convivencia (Mario), su profesional de referencia en el CSS, sus citas. Los sociodemográficos ya están: no se los vuelven a preguntar |
| 3 | Intenta entrar en la Historia Social | **Denegación:** recepción no ve la intervención social. No es desconfianza: no lo necesita para su trabajo |
| 4 | Va a la **Agenda del centro** y da cita a Carmen con Lucía Benítez (TS) | **Interfaz:** vista semanal del centro con colores, huecos por profesional. Las ausencias salen como «No disponible», sin motivo |
| 5 | Busca «Moreno Gil» | **Acceso por centro:** recepción del CIAM ve la ficha de Lucía, cuya Historia Social pertenece al CIAM, pero no la abre. Recepción de otro centro sin acceso vería sus iniciales solo al solicitar acceso |

> **Frase:** «Carmen no ha tenido que contar quién es ni con quién vive. Ya lo sabíamos.»

### Escena 2 — Trabajadora social del CIAM: la misma historia, otra competencia (10 min)

**Usuario:** `ts1.ciam` (Lucía Benítez).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Abre a Carmen | **Acceso / visión 360:** la Historia Social que abrió el CSS, el PISO de su compañera del CSS, la entrevista inicial. Todo el contexto sin llamar por teléfono |
| 2 | «+ Abrir plan» → **PIA · Área social** | **Flujo / principio:** el CIAM abre su plan **sobre la misma historia**, con entrada directa: no necesita derivación ni que haya PISO. Ofrece los tipos del CIAM |
| 3 | Bloque **«Instrumentos recomendados para este plan»** | **Interfaz:** el plan sabe qué valoraciones lo sustentan. Ninguna es obligatoria: lo decide el protocolo del centro |
| 4 | «Registrar» → *Valoración VG · Historia de la relación y tipología de la violencia*; marca varias tipologías | **Interfaz:** selección múltiple con «Otros». Es una ficha configurada a partir de su documento, troceada por bloques |
| 5 | «Incluir en el diagnóstico» y escribe dos líneas de síntesis | **Flujo:** la valoración sustenta el diagnóstico y propone objetivos |
| 6 | Añade dos objetivos del catálogo del PIA social | **Interfaz:** objetivos e indicadores del catálogo, los de su documento |
| 7 | Marca a Carmen como **persona protegida**, con motivo | **Acceso:** puede marcarla porque trabaja con ella desde un plan de su centro. Se aplican las reglas de protección y enmascaramiento, no se revela a quien carece de acceso. La retirada exige las condiciones de `modulo-ciudadania.md` §6.3 |

> **Frase:** «Cada profesional trabaja desde su competencia sobre la misma persona. El CIAM no empieza de cero y el CSS no pierde a Carmen.»

### Escena 3 — Trabajadora social del CSS: coordinación sin teléfono (4 min)

**Usuario:** `ts1.css`.

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Abre a Carmen | **Acceso:** como profesional de referencia sigue viendo ficha, Historia Social, PISO y PIA del CIAM con quién lo lleva, también tras marcarla protegida |
| 2 | Busca a Lucía Moreno Gil | **Denegación:** persona protegida que no es de su ámbito: no la ve |

> **Frase:** «El CSS sabe que Carmen está acompañada en el CIAM. Lo que no le corresponde, no lo ve.»

### Escena 4 — Psicóloga: resultados de un caso completo (10 min)

**Usuario:** `psicologa.ciam` (Marta Iglesias). Con Lucía Moreno, el caso que ya tiene recorrido.

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Abre a Lucía. Banner de persona protegida | **Acceso:** el equipo del CIAM sí la ve. Su acceso queda registrado |
| 2 | Muestra los planes: plan de seguridad y PIA social (de la TS), PIA psicológico (suyo) | **Principio:** un PIA por área, cada uno con su responsable y su ciclo; todo el equipo ve todos |
| 3 | Abre su PIA psicológico → instrumentos: **E-EIIM** de septiembre y de diciembre | **Interfaz:** los seis ejes con porcentaje y color (rojo, ámbar, verde) y cómo cambian del pre al post. **Arriba, la valoración profesional escrita**: la escala sustenta la valoración, no la sustituye |
| 4 | Genera el **documento del PIA** | **Protección de datos:** título propio, referencia a las valoraciones (no su contenido), resultado de la escala, nunca las notas ni las respuestas. Es lo que firma y se lleva Lucía |
| 5 | Abre el documento del **plan de seguridad** | **Protección de datos:** solo lo acordado con ella. Puede llegar a manos del agresor |
| 6 *(opcional)* | Rosario Delgado: PIA de familiares de víctimas | **Principio:** otro PIA, mismo funcionamiento; nada programado para cada caso |
| 7 | Cambia a `abogada.ciam` (Elena) y abre a Lucía | **Acceso:** la abogada lee la historia completa del equipo, como hoy deciden en el centro. Abriría el PIA jurídico igual |

> **Frase:** «Medimos para acompañar, no para clasificar. Y lo que sale en papel es lo que se acuerda con la mujer, no su expediente.»

### Escena 5 — Psicóloga infantil: menores y consentimientos (8 min)

**Usuario:** `psicologa.infantil.ciam` (Irene Salvador).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Abre a Alba (hija de Lucía) → tarjeta **Consentimientos** | **Flujo:** consentimiento de atención psicológica otorgado por su madre, con la hoja firmada en la custodia, vinculada a madre e hija |
| 2 | Muestra el PIA infantil de Alba | El consentimiento se comprobó al abrirlo |
| 3 | Abre a Nerea (14) → «+ Abrir plan» → PIA infantil | **Denegación (bloqueante, en rojo):** falta el consentimiento de los titulares de la patria potestad. Nadie se lo salta, tampoco la directora |
| 4 | «Generar» la hoja de consentimiento para Yolanda | **Interfaz:** PDF con los datos rellenos y la marca **BORRADOR** porque el texto aún no lo han validado Jurídica y el DPD. Se firma en papel y se sube escaneada con su código |

> **Frase:** «VIDA acompaña el cumplimiento legal: no deja abrir la intervención con una menor sin consentimiento, y prepara la hoja para firmar.»

### Escena 6 — Recepción otra vez: la misma regla, otro nivel (3 min)

**Usuario:** `aux1.ciam` (Silvia).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Inscribe a Nerea en una actividad abierta del CIAM | **Requisito salvable (ámbar):** sin autorización de actividades, pide una justificación y deja inscribir. Queda registrada en su historia |

> **Frase:** «Cada centro decide qué exige y con qué fuerza: bloquear, pedir justificación o solo avisar. Es configuración.»

### Escena 7 — Psicóloga: grupos, escalas y encuestas (7 min)

**Usuario:** `psicologa.ciam` (Marta).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Abre a Inés → PIA de malestares (revisión trimestral) | **Configuración:** la periodicidad viene del tipo de plan |
| 2 | En la Historia Social de Inés, banda «Recursos prescritos»: grupo «Cuerpo, cuidados y malestar», seis sesiones celebradas, prescritas desde su PIA. Después, «Prescribir recurso» → actividad → grupo → sesión del 22 o 23 de diciembre, ligada al PIA | **Flujo:** de lo individual a lo grupal sin salir de la historia |
| 3 | E-EIIM pre y post de Inés | Igual que con Lucía, en otro tipo de plan |
| 4 | **Encuestas** → grabar la hoja en papel que llevas | **Principio:** la encuesta es anónima (sin nombre ni historia: solo la actividad) y es la misma para todos los centros. Cuándo y a quién se pasa lo decide el protocolo del centro; el análisis, fuera de VIDA |

> **Frase:** «Las encuestas, como los sociodemográficos, son comunes a todos los servicios. Así se pueden comparar.»

### Escena 8 — Directora: comunitaria y supervisión (5 min)

**Usuario:** `dir.ciam` (Carmen Ortega).

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | **Intervención comunitaria:** la Mesa de Igualdad de Puente de Vallecas, sus contactos, una reunión en la agenda dinamizadora y la actividad de sensibilización acordada, con asistentes por sexo | **Flujo:** lo comunitario en la misma herramienta y la misma agenda |
| 2 | Configuración de su centro: avisos de inscripciones, módulo comunitario activo | **Interfaz:** lo que decide la dirección, sin pedirlo a informática |
| 3 | **Auditoría** de accesos a Lucía Moreno | **Acceso / transparencia:** quién ha entrado y cuándo, incluidos los de esta demo |

> **Frase:** «La responsabilidad es de cada profesional; la auditoría permite a la dirección comprobarlo.»

### Escena 9 — Administración: configurar, no programar (8 min)

**Usuario:** `admin@vida.local` en Filament.

| Paso | Qué hace | Qué se muestra |
|---|---|---|
| 1 | Tipo de plan **PIA · Área social**: documento (título, qué se imprime), periodicidad, instrumentos recomendados, catálogo de objetivos | **Principio:** todos los planes tienen la misma estructura; lo que cambia es configuración. El CIAM es un tipo de centro más |
| 2 | **En directo:** añade un objetivo al catálogo, o una opción a una pregunta de selección múltiple de una ficha | Vuelve a la aplicación (`ts1.ciam`, Carmen) y aparece |
| 3 | Escala **E-EIIM**: ejes con interpretación en porcentaje y tonos | **Interfaz:** el tono lo decide quien configura (en empoderamiento, alto es bueno; en malestar, malo) |
| 4 | Escala **CMGB**: configurada, **inactiva** | **Honestidad:** falta que una sección pueda marcarse «no aplica» (módulo G). Es un cambio pequeño y general |

> **Frase:** «Sus documentos se convierten en configuración. Cuando cambien, se cambia la configuración.»

### Cierre (5 min) — lo que no está y por qué

Sin pantalla o con una sola transparencia:

- **Todavía no:** RVD-BCN (respuestas «se desconoce» y licencia), CMGB activa, reserva del espacio de cuidados, campos que aparecen según la respuesta, marcar protegida automáticamente al abrir un PIA de violencia, consultas a VIOGEN, CIVIS y VIOL-G.
- **No lo haremos como lo piden algunos documentos**, y por qué: que la escala decida la intervención (solo sugiere), datos identificativos de quien solo pide información «para estadística», encuestas «anónimas» cruzadas con el expediente.
- **Para trabajar juntas:** los textos de consentimiento (el de tratamiento de datos nombra a la entidad gestora y la LOPD derogada), datos penales y de terceros, salud en el área social, categorías especiales en las escalas, y los errores detectados en los documentos.

Después, las preguntas de `docs/plan-demo-ciam-2026-12-21.md` §5.

---

## 4. Si algo falla

- **Un fallo en directo:** decirlo con naturalidad («es un entorno de pruebas») y pasar al caso equivalente con datos ya cargados: Lucía para todo lo de PIA y escalas, Inés para actividades.
- **Carmen ya tiene PIA** (por el ensayo): hacer la escena 2 con otra persona del CSS Entrevías sin nada en el CIAM, o enseñar el PIA ya abierto y continuar desde el paso 3.
- **Alba sin datos** (seeder no lanzado): saltar el paso 1 de la escena 5 y empezar por Nerea.
- **Sin tiempo:** se pueden quitar la escena 3, el paso 6 de la 4 y la escena 6 sin perder el hilo.
