# ADR-001 · Stack: Laravel + Vue/Quasar + PostgreSQL con API REST interna

- **Estado:** Aceptado · **Fecha:** 2026-09 (Primer Parcial) · **Decide:** la estudiante

## Contexto
El PRD (sección 4) pide un sistema web para el personal de una aseguradora: registro de documentos, cálculo de estado, alertas diarias, reportes y control de acceso por rol. El entorno académico ofrece servidores Apache + PHP y PostgreSQL; el equipo es una sola persona y el tiempo es un semestre.

## Decisión
Backend **Laravel 12 (PHP 8.2)** como API REST JSON; frontend **SPA Vue 3 + Quasar 2**; base **PostgreSQL**. La SPA y la API se comunican solo por la API interna (`/api`, contrato en `openapi.yaml`).

## Alternativas consideradas
| Alternativa | Por qué no |
|---|---|
| Laravel monolítico con Blade | Más simple, pero la interfaz de consultas con filtros, alertas y vista previa es más fluida como SPA y el curso pide API REST |
| Node/Express + React | Sin ORM, validación, colas ni programador integrados: más código propio que asegurar |
| Django + React | Válido, pero el entorno de despliegue disponible es PHP |
| MySQL | PostgreSQL ofrece mejores tipos de fecha, `CHECK` y transacciones para las reglas del modelo ER |

## Consecuencias
- (+) Laravel trae validación (`FormRequest`), ORM con consultas parametrizadas (mitiga A05), políticas de autorización, programador de tareas (alertas diarias RN-06) y Sanctum.
- (+) Quasar da componentes accesibles y consistentes (RNF-05).
- (−) Dos aplicaciones que desplegar y versionar (resuelto con Docker, ADR-004).
- (−) Hay que cuidar CORS y el almacenamiento del token en el navegador (ADR-003).
