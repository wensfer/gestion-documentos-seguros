# BDD — Gherkin y Cucumber

**Sistema:** Gestión y seguimiento de documentos en empresas aseguradoras
**Agente aplicado:** `04 agente_BDD.md` (v2.0)
**Fecha de generación:** 2026-12-01

## Objetivo

Transformar el PRD, las historias de usuario y el modelo de datos en especificaciones de comportamiento verificables (Gherkin), trazables a sus fuentes y preparadas para automatizarse con Cucumber.

## Fuentes analizadas (solo lectura)

| Fuente | Ruta | Versión / estado |
|---|---|---|
| PRD | `02_HU/PRD.md` | v0.6 — APROBADO (2026-12-01; incluye SOL-01 a SOL-04) |
| Decisiones funcionales | `BDD/solucion.md` | SOL-01 a SOL-04 (2026-12-01) |
| Diccionario de datos | `ER BD/diccionario_datos.md` | Creado el 2026-12-01 a partir de `database.sql` |
| Historias de usuario | `02_HU/HU-001` … `HU-016` | Estado declarado en cada HU: "Pendiente"; HU-005, 007, 008, 010, 012, 013, 015 y 016 actualizadas por SOL-01…04 |
| Modelo entidad-relación | `ER BD/modelo_entidad_relacion.png` | Actualizado a PRD v0.6 (alertas: estado, updated_at, UQ parcial) |
| Script de base de datos | `ER BD/database.sql` | PostgreSQL, convenciones Laravel |
| Observaciones al PRD | `02_HU/arreglo.md` | Incorporadas en el PRD v0.5 |

Detalle del inventario y de los conflictos de versiones: `HISTORIAL_CAMBIOS_BDD.md` y `HALLAZGOS_BDD.md`.

## Estructura

```
BDD/
├── README.md                     ← este archivo
├── BDD_GHERKIN.md                ← índice y síntesis de la especificación
├── MATRIZ_TRAZABILIDAD_BDD.md    ← requisito ↔ HU ↔ regla ↔ escenario
├── CASOS_PRUEBA_BDD.md           ← un caso de prueba por escenario
├── HALLAZGOS_BDD.md              ← ambigüedades, vacíos y preguntas
├── HISTORIAL_CAMBIOS_BDD.md      ← registro de esta generación
├── 04 agente_BDD.md              ← reglas del agente (fuente, no se modifica)
├── 04 Cucumber.pdf               ← material de referencia (no se modifica)
├── solucion.md                   ← decisiones SOL-01 a SOL-04 (fuente, no se modifica)
└── features/
    ├── usuarios/          HU-001, HU-016
    ├── clientes/          HU-002
    ├── documentos/        HU-003, HU-004, HU-009, HU-013, HU-015
    ├── consultas/         HU-005, HU-010
    ├── control-vigencia/  HU-006, HU-007
    ├── alertas/           HU-008
    ├── reportes/          HU-011
    ├── seguridad/         HU-012
    └── configuracion/     HU-014
```

Las carpetas siguen el campo **Módulo** de cada HU. HU-016 ("Gestión de usuarios y clientes") se agrupa con `usuarios/`. Se reutilizó la carpeta `BDD/` del proyecto en lugar del directorio predeterminado `docs/pruebas/bdd/`, para no crear una estructura paralela.

## Convenciones

- **Idioma Gherkin:** español. Cada archivo empieza con `# language: es` y solo usa `Característica`, `Regla`, `Antecedentes`, `Escenario`, `Esquema del escenario`, `Ejemplos`, `Dado`, `Cuando`, `Entonces`, `Y`.
- **Identificadores:** se conservan los de las fuentes (`HU-001`, `FR-001`, `CA-01`, `RN-01`). Escenario: `BDD-HHH-NN`; caso de prueba: `CP-HHH-NN` (HHH = número de la HU).
- **Etiquetas:**
  - de trazabilidad: `@HU-xxx`, `@FR-xxx`, `@CA-xx`, `@RN-xx`, `@NFR-xxx` (los `@RN-xx` de un escenario se refieren a las reglas de **su HU**);
  - de tipo: `@positivo`, `@negativo`, `@limite`, `@alternativo`, `@permisos`, `@seguridad`, `@integridad`, `@idempotencia`, `@robustez`;
  - de prioridad: `@prioridad-critica/alta/media/baja` (heredada de la prioridad de la HU y ajustada según el riesgo);
  - de estado: `@propuesta` y `@pendiente` (comportamiento no aprobado: **no se ejecuta**);
  - de decisión: `@SOL-01` … `@SOL-04` (escenarios definidos o modificados por `solucion.md`).
- **Fechas:** formato `dd/mm/aaaa`, como en las HU. Los escenarios con fechas fijan "hoy es 01/12/2026" para que el cálculo de días sea determinista.
- **Datos de prueba:** usuarios, clientes y documentos ficticios definidos en los `Antecedentes`. No forman parte de `database.sql`.
- **Comportamiento compartido:** cuando varias HU describen el mismo comportamiento, se escribe un solo escenario y la matriz lo referencia. Por ejemplo, el nuevo ciclo de alertas tras una renovación está en `BDD-008-04` y cubre HU-007 CA-07, HU-008 CA-04 y HU-009 CA-04.

## Procedimiento de validación

1. **Estructural (realizada):** script auxiliar en Python, fuera del repositorio. Comprueba la declaración de idioma, que no haya palabras clave en inglés, que cada escenario tenga `Cuando` y `Entonces`, la coherencia de los marcadores `<...>` con las columnas de `Ejemplos`, la consistencia de las columnas de las tablas y la unicidad y correspondencia de los IDs. Resultado (tras aplicar `solucion.md`): 16 archivos, 137 escenarios, 0 errores.
2. **Sintaxis con el parser oficial de Gherkin: PENDIENTE.** El paquete no está instalado en el proyecto y no se instalaron dependencias. Comando sugerido cuando se autorice:
   `npx @cucumber/gherkin-utils format --check "BDD/features/**/*.feature"` o ejecutar Cucumber en modo `--dry-run`.
3. **Definiciones de pasos: PENDIENTE.** El backend es Laravel (PHP). La herramienta de automatización (Behat, o Cucumber sobre la API REST) todavía no está definida.
4. **Ejecución: NO EJECUTADO.** Para excluir los escenarios no aprobados: `--tags "not @pendiente"`.

## Estado de los artefactos

| Artefacto | Estado |
|---|---|
| 16 archivos `.feature` (137 escenarios) | ACTUALIZADO · validación estructural realizada · sintaxis oficial PENDIENTE |
| BDD_GHERKIN.md | ACTUALIZADO |
| MATRIZ_TRAZABILIDAD_BDD.md | ACTUALIZADO |
| CASOS_PRUEBA_BDD.md | ACTUALIZADO (regenerado desde los `.feature`) |
| HALLAZGOS_BDD.md | ACTUALIZADO (decisiones y nuevas inconsistencias) |
| HISTORIAL_CAMBIOS_BDD.md | ACTUALIZADO |
| Definiciones de pasos | PENDIENTE |
| Ejecución de pruebas | NO EJECUTADO |
