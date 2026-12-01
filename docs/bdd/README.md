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
| Decisiones funcionales | `docs/bdd/solucion.md` | SOL-01 a SOL-04 (2026-12-01) |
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
    ├── HISTORIAL_CAMBIOS_BDD.md   ← registro de cambios
    └── solucion.md, solucion_2.md ← decisiones SOL-01 a SOL-15
```

Las carpetas siguen el campo **Módulo** de cada HU. El agente y el material de referencia están en `docs/agentes/`.

## Convenciones

- **Idioma Gherkin:** español. Cada archivo empieza con `# language: es` y solo usa `Característica`, `Regla`, `Antecedentes`, `Escenario`, `Esquema del escenario`, `Ejemplos`, `Dado`, `Cuando`, `Entonces`, `Y`.
- **Identificadores:** se conservan los de las fuentes (`HU-001`, `RF-01`, `CA-01`, `RN-01`). Escenario: `BDD-HHH-NN`; caso de prueba: `CP-HHH-NN` (HHH = número de la HU).
- **Etiquetas:**
  - de trazabilidad: `@HU-xxx`, `@RF-xx`, `@CA-xx`, `@RN-xx`, `@RNF-xx` (los `@RN-xx` de un escenario se refieren a las reglas de **su HU**);
  - de tipo: `@positivo`, `@negativo`, `@limite`, `@alternativo`, `@permisos`, `@seguridad`, `@integridad`, `@idempotencia`, `@robustez`;
  - de prioridad: `@prioridad-critica/alta/media/baja` (heredada de la prioridad de la HU y ajustada según el riesgo);
  - de estado: `@propuesta` y `@pendiente` (comportamiento no aprobado: **no se ejecuta**);
  - de decisión: `@SOL-01` … `@SOL-04` (escenarios definidos o modificados por `solucion.md`).
- **Fechas:** formato `dd/mm/aaaa`, como en las HU. Los escenarios con fechas fijan "hoy es 01/12/2026" para que el cálculo de días sea determinista.
- **Datos de prueba:** usuarios, clientes y documentos ficticios definidos en los `Antecedentes`. No forman parte de `database/schema.sql`.
- **Comportamiento compartido:** cuando varias HU describen el mismo comportamiento, se escribe un solo escenario y la matriz lo referencia. Por ejemplo, el nuevo ciclo de alertas tras una renovación está en `BDD-008-04` y cubre HU-007 CA-07, HU-008 CA-04 y HU-009 CA-04.

## Ejecución con Cucumber.js

Requisitos: Node.js 20 o superior, PHP con las dependencias de `BACKEND/` instaladas y una base PostgreSQL **de pruebas** (por defecto `backend_test`; nunca la de desarrollo, porque se reinicia en cada escenario).

```bash
npm install
npm run bdd:verificar   # --dry-run: analiza los 16 .feature con el parser oficial de Gherkin
npm run bdd:login       # escenarios de inicio de sesión (HU-012), contra la API real
npm run bdd             # todos los escenarios; informe HTML en reports/cucumber.html
BDD_DB=otra_base npm run bdd   # otra base de pruebas
```

`features/support/world.js` levanta la API en `http://127.0.0.1:8001` con esa base y `features/support/fixture.php` prepara los datos de los `Antecedentes`.

**Estado (2026-12-02):**

1. **Sintaxis con el parser oficial:** realizada. `npm run bdd:verificar` analiza los 153 escenarios (209 ejecuciones al expandir los `Ejemplos`) sin errores.
2. **Definiciones de pasos:** implementadas para el inicio de sesión de HU-012 (BDD-012-01 a BDD-012-04: 5 ejecuciones, 18 pasos) y para la digitalización de HU-017 (BDD-017-01 a BDD-017-08: 14 ejecuciones, 77 pasos); todos pasan contra la API (`npm run bdd:login`, `npm run bdd:digitalizacion`). El resto de los pasos aún no tiene definición: Cucumber los informa como *undefined* y genera el esqueleto de código para implementarlos.
3. **Cobertura del comportamiento:** cada escenario está verificado además por pruebas PHPUnit del backend (`BACKEND/tests`, 85 pruebas), vinculadas en `HISTORIAL_CAMBIOS_BDD.md`.

## Estado de los artefactos

| Artefacto | Estado |
|---|---|
| 17 archivos `.feature` (153 escenarios) | ACTUALIZADO · sintaxis validada con Cucumber · pasos de inicio de sesión implementados |
| BDD_GHERKIN.md | ACTUALIZADO |
| MATRIZ_TRAZABILIDAD_BDD.md | ACTUALIZADO |
| CASOS_PRUEBA_BDD.md | ACTUALIZADO (regenerado desde los `.feature`) |
| HALLAZGOS_BDD.md | ACTUALIZADO (decisiones y nuevas inconsistencias) |
| HISTORIAL_CAMBIOS_BDD.md | ACTUALIZADO |
| Definiciones de pasos | PENDIENTE |
| Ejecución de pruebas | NO EJECUTADO |
