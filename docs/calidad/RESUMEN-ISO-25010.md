# Resumen ISO/IEC 25010: calidad de la aplicación

## Resultado: 91 % de calidad (73 de 80 puntos)

**Las 15 métricas automáticas cumplen su umbral.** Se comprobaron en el [pipeline de `main`](https://github.com/wensfer/gestion-documentos-seguros/actions/runs/49902988402) del 16/12/2026, donde el quality gate aprobó. Si una sola no cumple, o no tiene datos, el quality gate falla.

| Característica (ISO/IEC 25010) | Qué se midió | Umbral | ¿Cumple? | Pendiente conocido | Puntaje |
|---|---|---|---|---|---|
| Adecuación funcional | Escenarios BDD y pruebas PHPUnit que pasan | 100 % | ✅ 234/234 y 167/167 | Ninguno | **10/10** |
| Eficiencia de desempeño | Respuesta con 20 usuarios y tasa de errores | < 500 ms y < 1 % | ✅ | La carga se mide en una sola consulta | **9/10** |
| Compatibilidad | API documentada en OpenAPI y usada por el frontend | Contrato completo | ✅ Revisión manual | No se comprueba de forma automática | **9/10** |
| Capacidad de interacción (usabilidad) | Accesibilidad con Lighthouse y axe | ≥ 90 puntos y 0 fallas graves | ✅ 100 puntos y 0 fallas | Ninguno | **10/10** |
| Fiabilidad | Cobertura del código y pruebas E2E | ≥ 70 % y 100 % | ✅ | Un correo muy largo en el login podría dar error 500 | **9/10** |
| Seguridad | SAST, dependencias, secretos y ZAP | 0 hallazgos altos | ✅ 0 en las cuatro | Siete controles ASVS sin cumplir | **8/10** |
| Mantenibilidad | Código duplicado, PHPStan y ESLint | < 3 %, 0 avisos nuevos y 0 errores | ✅ 1,52 %, 0 y 0 | 126 avisos heredados de PHPStan y 7 de ESLint | **9/10** |
| Flexibilidad (portabilidad) | Se construye y arranca con Docker | Arranca sano | ✅ | Solo probado en el servidor del pipeline | **9/10** |
| Protección (*safety*) | No aplica: no controla equipos ni pone en riesgo a personas | — | — | — | — |
| | | | | **Total** | **73/80 = 91 %** |

### Cómo se calculó

Es una **autoevaluación**: la norma define las características, pero no un puntaje. Cada una suma:

- **8 puntos** si todas sus métricas cumplen el umbral.
- **2 puntos** si no hay pendientes conocidos; **1** si hay uno o dos; **0** si hay tres o más.

El 91 % no significa que falle el 9 % del sistema: son mejoras identificadas y documentadas.

### Con qué se midió

| Herramienta | Para qué |
|---|---|
| Cucumber y PHPUnit | Que el sistema haga lo que debe |
| Playwright y axe | Flujos completos y accesibilidad |
| k6 | Rendimiento |
| Lighthouse | Accesibilidad |
| Semgrep, composer/npm audit, Gitleaks y OWASP ZAP | Seguridad |
| jscpd, PHPStan y ESLint | Calidad del código |

Detalle: [`modelo-calidad.md`](modelo-calidad.md) · umbrales: [`umbrales.json`](umbrales.json) · seguridad: [`RESUMEN-OWASP.md`](../seguridad/RESUMEN-OWASP.md)
