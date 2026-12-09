# Resumen para la defensa

**Sistema:** Gestión y seguimiento de documentos en empresas aseguradoras · **Integrante:** Wendy Fernandez

Una hoja por artefacto. Cada hoja dice qué es, las cifras, las decisiones que hay que saber justificar y las preguntas más probables con su respuesta corta. El detalle está en el archivo indicado en cada título.

**La idea en una frase:** cada documento de seguros tiene un responsable, un estado que el sistema **calcula** desde la fecha de vencimiento (Vigente > 30 días, Próximo a vencer 0–30, Vencido < 0) y alertas a los 30, 15 y 7 días que **no se duplican**; todo cambio queda en un historial que no se borra.

---

## 1. PRD — `docs/PRD.md` (v1.1)

**Qué es:** la especificación de requisitos. Define qué hace el sistema, para quién y cómo se verifica.

| Cifra | Valor |
|---|---|
| Requisitos funcionales | 18 (RF-01 a RF-18) |
| Requisitos no funcionales | 8 (RNF-01 a RNF-08) |
| Reglas de negocio | 15 (RN-01 a RN-15) |
| Objetivos con métrica | 7 (OBJ-01 a OBJ-07) |
| Roles | 3 con acceso: ADM, SEG, SUPER. El cliente **no** entra al sistema |

**Decisiones que hay que saber explicar:**

1. **El estado se calcula, no se asigna** (RN-01, RF-06). Un estado escrito a mano queda desactualizado al día siguiente.
2. **Matriz RBAC** (3.2): el SEG solo ve y opera sus documentos asignados; el SUPER consulta todo pero no modifica nada; el ADM gestiona.
3. **Alertas por ciclo de vigencia** (RN-04): como máximo una alerta por documento, umbral y ciclo. Al renovar empieza un ciclo nuevo y las alertas del anterior pasan a "Invalidada".
4. **Avisos por correo (RF-18, SOL-17):** la única integración externa es el correo saliente. Cada alerta se avisa una sola vez (`correo_enviado_at`) y, si el correo falla, la alerta se genera igual y el aviso se reintenta al día siguiente.
5. **RNF-03 se mide** con Uptime Kuma: `GET /up` cada minuto (comprueba también la base de datos), meta ≥ 99 % en horario laboral (máx. ~3 h de caída al mes), más avisos de la revisión diaria y del respaldo (7.3).

**Preguntas probables:**

- *¿Por qué 30 días es "Próximo a vencer" y no "Vigente"?* Porque el primer aviso es a los 30 días: desde ese día el documento ya requiere acción (RN-01, límite probado en BDD-006-01).
- *¿Qué es un objetivo medible?* OBJ-02: 0 % de documentos que vencen sin alerta previa; se mide cruzando el reporte de vencidos con la tabla `alertas`.
- *¿Qué riesgos identificaste?* Sección 9: por ejemplo R-07, pérdida de copias digitales, mitigado con disco privado, sin borrado y huella SHA-256.

---

## 2. Historias de usuario — `docs/historias-usuario.md`

**Qué es:** los requisitos contados desde el usuario, con criterios de aceptación verificables.

| Cifra | Valor |
|---|---|
| Historias | 19 (HU-001 a HU-019); HU-011 y HU-012 divididas en 5 partes → **22 historias estimables** |
| Puntos | 82 SP; ninguna historia supera 5 SP |
| MoSCoW | Must 10 · Should 8 · Could 4 |
| Formato | *Como … quiero … para …*, CA en Dado/Cuando/Entonces, tabla INVEST |

**Decisiones que hay que saber explicar:**

1. **MoSCoW sale de la criticidad del levantamiento:** CRÍTICA → Must, ALTA → Should, BAJA → Could. Los reportes (HU-011) son Could porque el sistema funciona sin ellos.
2. **División de historias grandes:** HU-011 (8 SP) se dividió por tipo de reporte (por estado 3, renovaciones 2, agrupados 3); HU-012 (8 SP) en iniciar sesión (5) y autorizar por rol (3). La épica conserva su ID para no romper la trazabilidad.
3. **INVEST:** las dependencias son de datos, no de código; cada historia se prueba sola con `database/seed.sql`.

**Preguntas probables:**

- *¿Por qué HU-003 es Must?* Sin registrar documentos no hay nada que controlar; es la base de todas las demás.
- *¿Qué hace "testeable" a una historia?* Cada CA tiene un escenario BDD con el mismo identificador (por ejemplo HU-003 CA-05 → BDD-003-06).
- *¿Por qué el correo es Could?* El sistema ya alerta en pantalla (HU-008, Must); el correo es un canal adicional para quien no entra al sistema.
- *¿Cómo estimaste?* Puntos Fibonacci comparando con HU-001 (3 SP, un formulario con validaciones).

---

## 3. Modelo ER y diccionario — `docs/modelo-er/`

**Qué es:** las entidades del negocio, sus relaciones y el significado de cada columna.

| Tabla | Para qué | Rasgo clave |
|---|---|---|
| `users` | Personal ADM, SEG, SUPER | correo único sin importar mayúsculas |
| `clientes` | Natural o jurídico, sin acceso | `ci_nit` único |
| `tipos_documento` | Catálogo administrable | `requiere_numero_poliza` |
| `documentos` | Fechas, estado, responsable | `CHECK (vencimiento > vigencia)` |
| `renovaciones` | Fechas anteriores y nuevas | **inmutable** |
| `alertas` | 30/15/7 días por ciclo | índice único parcial; `correo_enviado_at` |
| `historial_documentos` | Eventos de cada documento | **inmutable**, autor NULL = "Sistema" |
| `archivos_documento` | Copias digitales | SHA-256 único por documento |

**Decisiones que hay que saber explicar:**

1. **Históricos que no se borran:** renovaciones, historial y copias solo se insertan; así el historial respalda el seguimiento (RF-10).
2. **`fecha_vencimiento_ciclo` en `alertas`:** identifica el ciclo de vigencia; es lo que permite saber qué alerta es "pendiente" y cuál es histórica.
3. **El estado se guarda aunque se calcule:** para poder filtrar y contar por estado con índices (RNF-01); se recalcula al consultar y en la revisión diaria.

**Preguntas probables:**

- *¿Por qué `historial_documentos.usuario_id` puede ser NULL?* Los cambios de estado por paso del tiempo no los hace nadie: autor "Sistema" (SOL-08). Un `CHECK` obliga a tener usuario en los demás eventos.
- *¿Cardinalidad documento–alerta?* 1 a N: un documento tiene hasta 3 alertas activas por ciclo y todas las históricas.

---

## 4. Base de datos — `database/schema.sql`, `database/seed.sql`

**Qué es:** el DDL en PostgreSQL 18 y los datos de prueba. Ambos corren sin errores.

**Decisiones que hay que saber explicar:**

1. **PostgreSQL en vez de MySQL** (decisión propia, contra lo que sugería la IA): índice único **parcial**, `JSONB` para el detalle del historial, `CHECK` entre columnas e `INSERT … ON CONFLICT`.
2. **Índice único parcial de alertas:** `uq_alertas_documento_umbral_ciclo ON alertas (documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'`. La base garantiza que no haya alertas duplicadas aunque la revisión diaria corra dos veces, y deja conservar las invalidadas.
3. **Reglas en la base, no solo en el código:** `CHECK` de fechas, de estados, de umbrales (30, 15, 7), de tipos y tamaño de archivo (10 MB), y reglas por evento del historial.
4. **Índices** sobre `fecha_vencimiento`, `estado`, `responsable_id` y `cliente_id` para los filtros de consulta (RNF-01).

**Preguntas probables:**

- *¿Qué pasa si la revisión diaria se ejecuta dos veces el mismo día?* Nada: `insertOrIgnore` choca con el índice parcial y no inserta (BDD-008-03, ejecutado).
- *¿Por qué el número de póliza obligatorio no es un `CHECK`?* Depende de otra tabla (`tipos_documento`) y un `CHECK` no puede consultar otra tabla; se valida en Laravel.

---

## 5. BDD — `features/`, `docs/bdd/`

**Qué es:** el comportamiento escrito en Gherkin (español) y ejecutado con Cucumber.js contra la API real.

| Cifra | Valor |
|---|---|
| Archivos `.feature` | 19, uno por historia |
| Escenarios | 163, con etiquetas `@HU`, `@CA`, `@RN`, `@BDD-HHH-NN` |
| Ejecutados con pasos implementados | 80 ejecuciones en verde: HU-003, HU-006, HU-008, HU-009 (las *Must* centrales), HU-012 (inicio de sesión), HU-017, HU-018, HU-019 y la búsqueda de HU-005 |

**Cómo funciona la ejecución:** `npm run bdd` levanta la API Laravel con una base de pruebas (`backend_test`, nunca la de desarrollo), reinicia la base en cada escenario y fija la fecha ("Dado que hoy es 01/12/2026") con `BDD_RELOJ`, que solo actúa en el entorno de pruebas. Los pasos llaman a la API por HTTP, igual que el frontend.

**Decisiones que hay que saber explicar:**

1. **Fecha fija:** sin ella los escenarios de 30/15/7 días fallarían según el día en que se ejecuten.
2. **Esquemas con valores límite:** BDD-006-01 prueba 31, 30, 15, 7, 0 y −1 días.
3. **Hallazgos:** el agente BDD encontró ambigüedades (H-01 a H-15, N-01 a N-07); cada una se decidió (SOL-01 a SOL-16) antes de programar.

**Preguntas probables:**

- *¿Qué es el ciclo BDD?* Escribir el escenario → ejecutarlo y verlo fallar (paso *undefined*) → implementar el paso y el código → verlo pasar.
- *Muestra un escenario ejecutándose:* `npx cucumber-js --tags @HU-008`.
- *¿Diferencia entre PHPUnit y Cucumber?* PHPUnit prueba el código por dentro; Cucumber prueba el comportamiento con el lenguaje del negocio.

---

## 6. Trazabilidad — `docs/trazabilidad.md`

**Qué es:** la cadena requisito → historia → tabla → escenario. Detalle por CA y RN en `docs/bdd/MATRIZ_TRAZABILIDAD_BDD.md`.

**Ejemplo para contar de memoria (RF-08, alertas):**
RF-08 → HU-008 → tablas `alertas`, `documentos`, `users` → BDD-008-01 "Generar la alerta del umbral para el responsable" y BDD-008-03 "No duplicar una alerta del mismo ciclo" → `RevisionVencimientosService` → índice `uq_alertas_documento_umbral_ciclo`.

**Comprobaciones de consistencia:** ningún requisito sin historia, ninguna historia sin escenario, ninguna tabla sin requisito (sección 3).

**Pregunta probable:** *¿Cómo sabes que no falta nada?* La sección 3 cruza las tres direcciones; las tablas técnicas de Laravel (`cache`, `jobs`, `personal_access_tokens`) no son del negocio y por eso no están en el ER.

---

## 7. Bitácora de IA — `docs/bitacora-ia.md`

**Qué es:** qué herramientas de IA se usaron, con qué prompts, qué errores cometió la IA y qué se decidió en contra de ella.

**Lo que hay que saber contar:**

1. **Herramientas:** Claude Code (Claude Opus 5.5) y OpenCode (Claude Sonnet). Los agentes están en `docs/agentes/`, incluidas las notas de sesión que originaron las decisiones SOL.
2. **Errores de la IA detectados:** PRD con estado "Vigente" fijo, decisiones sin resolver, código que no compilaba, una prueba que pasaba en SQLite y fallaba en PostgreSQL, y la recomendación de dejar fuera el archivo adjunto (corregida con la digitalización, HU-017).
3. **Decisiones en contra de la IA:** PostgreSQL en vez de MySQL; número de póliza obligatorio según el tipo; las correcciones de `02 arreglo.md` al PRD v0.4.

**Pregunta probable:** *¿Cómo controlaste a la IA?* Revisando cada entregable contra el levantamiento y el enunciado, ejecutando las pruebas en el motor real (PostgreSQL) y decidiendo yo cada punto abierto antes de que la IA programara.
