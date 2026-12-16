# Gestión y seguimiento de documentos en empresas aseguradoras

Sistema web que centraliza los documentos de seguros (pólizas, certificados, documentos del cliente y para renovación), guarda su **copia digital** (PDF o imagen escaneada) como respaldo, asigna un responsable a cada uno, calcula su estado (**Vigente**, **Próximo a vencer**, **Vencido**), genera alertas a los **30, 15 y 7 días** antes del vencimiento y conserva el historial de renovaciones, reasignaciones y modificaciones.

**Problema que resuelve:** en la aseguradora los documentos y sus fechas se controlan a mano y en lugares distintos; los vencimientos se detectan tarde, no se sabe quién es responsable de cada documento ni qué cambios tuvo. Detalle en `docs/PRD.md`.

**Universidad Boliviana de Informática — Taller de Sistemas III — Segundo Parcial**
**Integrante:** Wendy Fernandez

## Contenido del repositorio

```
/
├── README.md                    ← este archivo
├── docs/
│   ├── PRD.md                   ← requisitos (RF-01…RF-17, RNF-01…RNF-08), objetivos y métricas, alcance, riesgos
│   ├── historias-usuario.md     ← HU-001…HU-017 con MoSCoW, puntos, INVEST y criterios de aceptación
│   ├── trazabilidad.md          ← requisito ↔ historia ↔ entidades ↔ escenario BDD
│   ├── bitacora-ia.md           ← herramientas, prompts, errores de la IA y decisiones
│   ├── modelo-er/
│   │   ├── diagrama-er.png      ← diagrama ER (imagen)
│   │   ├── diagrama-er.mmd      ← fuente Mermaid (notación Crow's Foot)
│   │   ├── diagrama-er.svg
│   │   └── diccionario-datos.md ← campos, tipos, nulabilidad, restricciones, normalización e índices
│   ├── bdd/                     ← matriz detallada, casos de prueba, hallazgos e historial de decisiones SOL-01…SOL-16
│   ├── agentes/                 ← levantamiento inicial, agentes de IA de cada etapa y notas de sesión (SOL)
│   └── RESUMEN_DEFENSA.md       ← una hoja resumen por artefacto para la defensa
├── database/
│   ├── schema.sql               ← DDL completo (PostgreSQL 18)
│   └── seed.sql                 ← datos de prueba realistas
├── features/                    ← 19 archivos .feature (163 escenarios en español) + pasos de Cucumber.js
├── package.json · cucumber.js   ← ejecución de los escenarios BDD
├── src/backend/                 ← API REST (Laravel 12, PHP 8.2)
├── src/frontend/                ← interfaz web (Vue 3 + Quasar 2)
└── tests/                       ← unit/, integration/ (PHPUnit), e2e/, performance/
```

## Tecnologías

| Capa | Tecnología |
|---|---|
| Base de datos | **PostgreSQL 18** (probado en 18.6; requiere 12 o superior) |
| Backend | Laravel 12, PHP 8.2, autenticación por token con Sanctum |
| Frontend | Vue 3, Quasar 2 (Vite) |
| BDD | Gherkin en español, Cucumber.js 13 (Node.js 20 o superior) |

## Cómo ejecutar

### 1. Solo la base de datos (scripts del entregable)

```bash
createdb gestion_documentos
psql -d gestion_documentos -f database/schema.sql
psql -d gestion_documentos -f database/seed.sql
```

El seed crea 5 usuarios (contraseña `Clave2026` para todos; por ejemplo `carla.mendoza@aseguradora.local`, Administrador), 8 clientes, 15 documentos en los tres estados, 2 renovaciones, 19 alertas y 32 eventos de historial. Las fechas son relativas al día en que se ejecuta.

### 2. Sistema completo

```bash
# Backend (http://localhost:8000)
cd src/backend
composer install
cp .env.example .env          # configurar DB_* de PostgreSQL
php artisan key:generate
php artisan migrate
php artisan sistema:crear-administrador
php artisan serve

# Frontend (http://localhost:9000), en otra consola
cd src/frontend
npm install
npx quasar dev
```

La revisión diaria de vencimientos se ejecuta con `php artisan schedule:work` (desarrollo) o a mano con `php artisan documentos:revisar-vencimientos`. Al terminar envía por correo los avisos de las alertas nuevas (RF-18): con `MAIL_MAILER=log` (valor de `.env.example`) los correos se escriben en `src/backend/storage/logs/laravel.log`; en producción se configura `MAIL_MAILER=smtp` y los `MAIL_*` del servidor de correo, y `FRONTEND_URL` para el enlace del correo. Más detalle en `src/backend/README.md` y `src/frontend/README.md`.

### 3. Escenarios BDD

Necesita una base PostgreSQL **de pruebas** (`backend_test` por defecto), porque se reinicia en cada escenario.

```bash
npm install
npm run bdd:verificar        # analiza los 163 escenarios con el parser de Gherkin (dry-run)
npm run bdd:login            # inicio de sesión (HU-012) contra la API real
npm run bdd:digitalizacion   # digitalización de documentos (HU-017) contra la API real
npm run bdd:must             # historias Must centrales: registro (HU-003), estado (HU-006), alertas (HU-008) y renovación (HU-009)
npm run bdd:mejoras          # correo (HU-018), panel (HU-019), búsqueda rápida (BDD-005-12/13) y vista previa (BDD-017-09)
npm run bdd             # todos: 221 ejecuciones de las 19 historias (unos 34 minutos)
```

### 4. Pruebas del backend

```bash
cd src/backend
php artisan test        # 96 pruebas (SQLite en memoria)
```
