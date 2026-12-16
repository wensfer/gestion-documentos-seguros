# Reflexión crítica

> **Cómo se escribió:** las respuestas marcadas como "En mis palabras" son de la estudiante (el asistente corrigió la ortografía y la redacción, sin cambiar las ideas). Los hechos y las propuestas que las acompañan los reunió el asistente de IA a partir de los registros del proyecto.

## 1. ¿Qué hicieron bien los agentes y en qué fallaron?

**Hicieron bien:**

- **El revisor de seguridad encontró un defecto que las pruebas no veían.** En HU-020 todo estaba en verde, pero detrás de nginx se habría guardado la IP del proxy y no la del usuario.
- **Los revisores no taparon un problema ajeno.** En HU-021, seguridad y calidad rechazaron por vulnerabilidades de Symfony publicadas ese día, y aclararon que el código de la historia era correcto.
- **El desarrollador declaró lo que no pudo hacer.** Avisó que faltaba una línea en `docker-compose.yml`, en lugar de dar el trabajo por terminado.

**Fallaron:**

- El desarrollador registró un middleware en un lugar distinto al de los demás, porque sus permisos no le dejaban usar el correcto. Los tres revisores lo aprobaron igual.
- Los revisores de HU-021 tomaron como actual un reporte de Semgrep de la noche anterior. Ninguno revisó la fecha.

**En mis palabras:** lo que más me sorprendió es que pueden trabajar varios al mismo tiempo.

## 2. ¿Qué defectos introdujo la IA que no habrían ocurrido con desarrollo manual, o al revés?

- **Introducidos por la IA:** el orquestador, también hecho con IA, tuvo varios defectos: leía mal algunos reportes, conservaba mediciones viejas y repetía la revisión después de un rechazo. Son peligrosos porque el sistema *parecía* funcionar: mostraba "aprobado" sin haber medido todo. También la guardia de permisos permitía leer archivos de otra unidad del disco (SEC-02).
- **Al revés:** sin los agentes habría sido difícil revisar cada cambio contra STRIDE, ASVS y OWASP, o notar el mismo día los avisos nuevos de Symfony (SEC-03).

**En mis palabras:** el agente de seguridad detectó la IP equivocada, pero el orquestador hecho con IA leía reportes viejos.

## 3. ¿Qué cambiaría en el diseño de los agentes?

- Que un dato faltante o viejo bloquee siempre. "Sin datos" no puede contar como aprobado.
- Permitir que el desarrollador *proponga* cambios en archivos protegidos (`bootstrap/`, `docker-compose.yml`) para que una persona los aplique, en vez de buscar un rodeo.
- Probar el orquestador igual que el sistema: la guardia tiene 40 pruebas y el orquestador no tenía ninguna.
- Elegir historias que no dependan una de otra en el BDD: por separado, ninguna de las tres ramas podía pasar el pipeline.

**En mis palabras:** no quitaría ninguno.

## 4. ¿Cuánto control real tuve sobre el resultado?

- **Control que sí tuve:** decidí en cada punto de control. Devolví HU-021 aunque los tres revisores la habían aprobado, para que el middleware quedara registrado en un solo lugar. Ningún agente podía integrar a `main`.
- **Límites de ese control:** buena parte del código y de los documentos los escribió la IA, y varias decisiones las tomé a partir de sus recomendaciones. Controlar de verdad exige entender lo que se aprueba, y eso lleva más tiempo que generarlo.

**En mis palabras:** tuve el control al momento de tomar decisiones sobre el diseño y el sistema. No lo tuve al hacer los diagramas, la documentación y el código. Lo que más me costaría explicar es el código y la seguridad aplicada.
