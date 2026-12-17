# Resumen OWASP Top 10: puntaje de la aplicación

## Resultado: 90 / 100

**Las 10 categorías tienen un control implementado y verificado.** No hay vulnerabilidades críticas ni altas conocidas.

| # | Categoría (OWASP Top 10:2025) | Cómo se protege la aplicación | Cómo se comprobó | Pendiente conocido | Puntaje |
|---|---|---|---|---|---|
| A01 | Control de acceso roto | Roles ADM, SEG y SUPER validados en la API; cada SEG solo opera sus documentos | BDD-005-08, BDD-012-06, `DocumentoPolicyTest` | Ninguno | **10/10** |
| A02 | Configuración insegura | Cabeceras de seguridad, depuración apagada, base de datos sin puertos públicos | OWASP ZAP, BDD-021 | Falta HSTS; los errores de nginx no llevan todas las cabeceras; otro proxy delante exige reconfigurar | **8/10** |
| A03 | Cadena de suministro | Revisión de dependencias en cada cambio | composer audit, npm audit, Trivy | Ninguno | **10/10** |
| A04 | Fallas criptográficas | Contraseñas con bcrypt, tokens guardados como hash, copias con SHA-256 | Gitleaks: 0 secretos | Datos personales sin cifrar en la base | **9/10** |
| A05 | Inyección (SQL, XSS) | Consultas parametrizadas, validación de entradas, Vue escapa el texto, CSP | Semgrep: 0; ESLint: 0 errores | El token se guarda en el navegador (`localStorage`) | **9/10** |
| A06 | Diseño inseguro | Modelo de amenazas STRIDE con 28 amenazas; reglas de negocio en el servidor | Escenarios BDD | Límite de peticiones solo en el inicio de sesión; subidas sin cuota de disco | **9/10** |
| A07 | Fallas de autenticación | Bloqueo de 15 min tras 5 intentos, sesión de 8 h, cierre de sesiones | BDD-012, BDD-022 | Contraseña mínima de 8 (ASVS pide 12); no se comparan contraseñas filtradas; sin aviso al cambiarla | **8/10** |
| A08 | Integridad de software y datos | `main` protegida con quality gate; archivos validados y con hash | BDD-017-03 a 06 | Ninguno | **10/10** |
| A09 | Registro y alertas de seguridad | Se registran accesos, bloqueos y denegados, sin guardar contraseñas | BDD-020 | No registran evento: límite por IP, cambio de contraseña y cierre de todas las sesiones | **8/10** |
| A10 | Condiciones excepcionales | Errores en JSON sin mostrar detalles internos; transacciones | BDD-007-05, ZAP | Un correo muy largo en el login podría dar error 500 | **9/10** |
| | | | | **Total** | **90/100** |

### Cómo se calculó

Es una **autoevaluación**: OWASP no define un puntaje oficial. Cada categoría suma:

- **4 puntos** si el control está implementado.
- **4 puntos** si está comprobado con una prueba o herramienta.
- **2 puntos** si no hay pendientes conocidos; **1** si hay uno o dos; **0** si hay tres o más.

**Segunda medida, con OWASP ASVS 4.0.3:** de 71 controles aplicables, **cumplen 64 (90 %)** y 7 no cumplen. Detalle en [`asvs.md`](asvs.md).

## Vulnerabilidades que no se encontraron en la aplicación

| Vulnerabilidad | Resultado | Por qué | Comprobado con |
|---|---|---|---|
| Inyección SQL | ✅ No detectada | Eloquent y consultas parametrizadas | Semgrep |
| XSS (código en las páginas) | ✅ No detectada | Vue escapa el texto y `v-html` está prohibido | Semgrep, ESLint, ZAP |
| Ver documentos de otro responsable (IDOR) | ✅ No detectada | `DocumentoPolicy` | PHPUnit, BDD-005-08 |
| Usar funciones de otro rol | ✅ No detectada | Middleware de rol en la API | BDD-012-06 |
| Fuerza bruta en el inicio de sesión | ✅ Mitigada | Bloqueo por correo y límite por IP | BDD-012-09, BDD-020-03 |
| Clickjacking | ✅ No detectada | `X-Frame-Options: DENY` en la API | BDD-021 |
| Contraseñas en texto plano | ✅ No detectada | bcrypt | Revisión ASVS V6 |
| Secretos en el repositorio | ✅ 0 | `.env` fuera de Git | Gitleaks, historial completo |
| Dependencias con fallas altas o críticas | ✅ 0 | Se actualizaron (SEC-01 y SEC-03) | composer audit, npm audit |
| Alertas altas con el sistema encendido | ✅ 0 | Cabeceras y configuración | OWASP ZAP |
| Subida de archivos peligrosos | ✅ No detectada | Solo PDF, JPG y PNG, con tamaño máximo | BDD-017-03 a 06 |

"No detectada" significa que las pruebas y herramientas no la encontraron; ninguna herramienta garantiza que no exista.

## Vulnerabilidades que sí tuvo y se corrigieron

| Hallazgo | Severidad | Estado | Antes → después |
|---|---|---|---|
| SEC-01: dependencias vulnerables | Crítica / alta | Corregido | `e2f98da` → `fdeaa58` |
| SEC-02: la guardia de los agentes leía fuera del repositorio | Alta | Corregido | `5d170ee` → `5d2ff0c` |
| SEC-03: avisos nuevos de Symfony | Alta | Corregido | `e5a40d8` → `1ceff32` |
| SEC-HU-020-1: se registraba la IP del proxy y no la del usuario | Media | Corregido | `34dc7ca` → `3e18540` |

Análisis completo: [`owasp-top10.md`](owasp-top10.md) · [`modelo-amenazas.md`](modelo-amenazas.md) · [`hallazgos.md`](hallazgos.md)
