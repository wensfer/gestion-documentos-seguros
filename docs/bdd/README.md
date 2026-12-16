# BDD — Gherkin y Cucumber

**Sistema:** Gestión y seguimiento de documentos en empresas aseguradoras
**Agente aplicado:** `04 agente_BDD.md` (v2.0)
**Fecha de generación:** 2026-12-01

## Objetivo

Transformar el PRD, las historias de usuario y el modelo de datos en especificaciones de comportamiento verificables (Gherkin), trazables a sus fuentes y preparadas para automatizarse con Cucumber.

## Fuentes analizadas (solo lectura)

| Fuente | Ruta | Versión / estado |
|---|---|---|
| PRD | `docs/PRD.md` | v0.6 — APROBADO (2026-12-01; incluye SOL-01 a SOL-04) |
| Decisiones funcionales | `docs/agentes/04 solucion.md` | SOL-01 a SOL-04 (2026-12-01) |
| Diccionario de datos | `ER BD/docs/modelo-er/diccionario-datos.md` | Creado el 2026-12-01 a partir de `database/schema.sql` |
| Historias de usuario | `docs/historias-usuario.md` (HU-001 … HU-016) | Estado declarado en cada HU: "Pendiente"; HU-005, 007, 008, 010, 012, 013, 015 y 016 actualizadas por SOL-01…04 |
| Modelo entidad-relación | `ER BD/docs/modelo-er/diagrama-er.png` | Actualizado a PRD v0.6 (alertas: estado, updated_at, UQ parcial) |
| Script de base de datos | `ER BD/database.sql` | PostgreSQL, convenciones Laravel |
| Observaciones al PRD | `docs/agentes/02 arreglo.md` | Incorporadas en el PRD v0.5 |

Detalle del inventario y de los conflictos de versiones: `HISTORIAL_CAMBIOS_BDD.md` y `HALLAZGOS_BDD.md`.

## Estructura

Desde la v0.8 la especificación sigue la estructura del repositorio exigida por el Segundo Parcial:

```
/
├── package.json · cucumber.js    ← Cucumber.js (npm run bdd)
├── features/                     ← escenarios ejecutables
│   ├── usuarios/          HU-001, HU-016
│   ├── clientes/          HU-002
│   ├── documentos/        HU-003, HU-004, HU-009, HU-013, HU-015, HU-017
│   ├── consultas/         HU-005, HU-010
│   ├── control-vigencia/  HU-006, HU-007
│   ├── alertas/           HU-008
│   ├── reportes/          HU-011
│   ├── seguridad/         HU-012
│   ├── configuracion/     HU-014
│   ├── step_definitions/  definiciones de pasos (JavaScript)
│   └── support/           entorno: servidor de la API y datos de prueba
└── docs/bdd/
    ├── README.md                  ← este archivo
    ├── BDD_GHERKIN.md             ← índice y síntesis de la especificación
    ├── MATRIZ_TRAZABILIDAD_BDD.md ← requisito ↔ HU ↔ regla ↔ escenario (detalle)
    ├── CASOS_PRUEBA_BDD.md        ← un caso de prueba por escenario
    ├── HALLAZGOS_BDD.md           ← ambigüedades, vacíos y preguntas
    └── HISTORIAL_CAMBIOS_BDD.md   ← registro de cambios (incluye el resumen de SOL-01 a SOL-16)
```

Las carpetas siguen el campo **Módulo** de cada HU. El agente, el material de referencia y las notas de sesión con la IA que originaron las decisiones SOL (`04 solucion.md`, `04 solucion_2.md`) están en `docs/agentes/`.

## Convenciones

- **Idioma Gherkin:** español. Cada archivo empieza con `# language: es` y solo usa `Característica`, `Regla`, `Antecedentes`, `Escenario`, `Esquema del escenario`, `Ejemplos`, `Dado`, `Cuando`, `Entonces`, `Y`.
- **Identificadores:** se conservan los de las fuentes (`HU-001`, `RF-01`, `CA-01`, `RN-01`). Escenario: `BDD-HHH-NN`; caso de prueba: `CP-HHH-NN` (HHH = número de la HU).
- **Etiquetas:**
  - de trazabilidad: `@HU-xxx`, `@RF-xx`, `@CA-xx`, `@RN-xx`, `@RNF-xx` (los `@RN-xx` de un escenario se refieren a las reglas de **su HU**);
  - de tipo: `@positivo`, `@negativo`, `@limite`, `@alternativo`, `@permisos`, `@seguridad`, `@integridad`, `@idempotencia`, `@robustez`;
  - de prioridad: `@prioridad-critica/alta/media/baja` (heredada de la prioridad de la HU y ajustada según el riesgo);
  - de estado: `@propuesta` y `@pendiente` (comportamiento no aprobado: **no se ejecuta**);
  - de decisión: `@SOL-01` … `@SOL-04` (escenarios definidos o modificados por `docs/agentes/04 solucion.md`).
- **Fechas:** formato `dd/mm/aaaa`, como en las HU. Los escenarios con fechas fijan "hoy es 01/12/2026" para que el cálculo de días sea determinista.
- **Datos de prueba:** usuarios, clientes y documentos ficticios definidos en los `Antecedentes`. No forman parte de `database/schema.sql`.
- **Comportamiento compartido:** cuando varias HU describen el mismo comportamiento, se escribe un solo escenario y la matriz lo referencia. Por ejemplo, el nuevo ciclo de alertas tras una renovación está en `BDD-008-04` y cubre HU-007 CA-07, HU-008 CA-04 y HU-009 CA-04.

## Ejecución con Cucumber.js

Requisitos: Node.js 20 o superior, PHP con las dependencias de `src/backend/` instaladas y una base PostgreSQL **de pruebas** (por defecto `backend_test`; nunca la de desarrollo, porque se reinicia en cada escenario).

```bash
npm install
npm run bdd:verificar   # --dry-run: analiza los 16 .feature con el parser oficial de Gherkin
npm run bdd:login       # escenarios de inicio de sesión (HU-012), contra la API real
npm run bdd             # todos los escenarios; informe HTML en reports/cucumber.html
BDD_DB=otra_base npm run bdd   # otra base de pruebas
```

`features/support/world.js` levanta la API en `http://127.0.0.1:8001` con esa base y `features/support/fixture.php` prepara los datos de los `Antecedentes`.

**Estado (2026-12-09):**

1. **Sintaxis con el parser oficial:** realizada. `npm run bdd:verificar` analiza los 163 escenarios (221 ejecuciones al expandir los `Ejemplos`) sin errores ni pasos ambiguos.
2. **Definiciones de pasos:** implementadas para las 19 historias y en verde contra la API real: **221 ejecuciones y 1 236 pasos, todas pasan** (`npm run bdd`, 2026-12-09, unos 34 minutos porque la base se reinicia en cada escenario).

   | Archivo de pasos | Historias |
   |---|---|
   | `comunes.steps.js` | Fecha fija, sesión y catálogos (todas) |
   | `administracion.steps.js` | HU-001, HU-002, HU-016 y la edición "cambia el … de … a …" |
   | `tipos.steps.js` | HU-014 |
   | `documentos.steps.js` | HU-003, HU-006, HU-009 |
   | `modificacion.steps.js` | HU-004, HU-015 |
   | `reasignacion.steps.js` | HU-013 |
   | `consultas.steps.js` | HU-005, HU-010, HU-019 |
   | `vigencia.steps.js` | HU-007 |
   | `alertas.steps.js` | HU-008, HU-018 |
   | `reportes.steps.js` | HU-011 |
   | `seguridad.steps.js` | HU-012 |
   | `digitalizacion.steps.js` | HU-017 |

   Los correos de los escenarios usan el transporte `array` (no salen del equipo). "Dado que hoy es 01/12/2026" fija la fecha de la API y de la revisión diaria mediante `BDD_RELOJ` (solo en `APP_ENV=testing`); también acepta fecha y hora, para el bloqueo de 15 minutos y la sesión de 8 horas (HU-012). El menú por rol y la redirección al inicio de sesión (HU-012) se comprueban sobre la configuración de la SPA (`router/routes.js`, `router/index.js`, menú de `MainLayout.vue`) y, cuando la función tiene consulta propia, también contra la API.
3. **Cobertura del comportamiento:** cada escenario está verificado además por pruebas PHPUnit del backend (`src/backend/tests`, 96 pruebas), vinculadas en `HISTORIAL_CAMBIOS_BDD.md`.

## Estado de los artefactos

| Artefacto | Estado |
|---|---|
| 19 archivos `.feature` (163 escenarios) | ACTUALIZADO · sintaxis validada con Cucumber · pasos implementados para todas las historias |
| BDD_GHERKIN.md | ACTUALIZADO |
| MATRIZ_TRAZABILIDAD_BDD.md | ACTUALIZADO |
| CASOS_PRUEBA_BDD.md | ACTUALIZADO (regenerado desde los `.feature`) |
| HALLAZGOS_BDD.md | ACTUALIZADO (decisiones y nuevas inconsistencias) |
| HISTORIAL_CAMBIOS_BDD.md | ACTUALIZADO |
| Definiciones de pasos | COMPLETO: 19 historias |
| Ejecución de pruebas | EJECUTADO: 221 ejecuciones (1 236 pasos), todas pasan (2026-12-09) |
