# ADR-002 · El estado del documento se calcula; las alertas las genera una revisión diaria idempotente

- **Estado:** Aceptado · **Fecha:** 2026-10 · **Decide:** la estudiante

## Contexto
El estado (VIGENTE, PRÓXIMO A VENCER, VENCIDO) depende de la fecha de hoy. Si se guardara solo al editar, quedaría desactualizado; si el usuario pudiera elegirlo, podría ocultar un vencimiento (amenaza T-11). Las alertas de 30/15/7 días deben generarse aunque nadie abra el documento, y la tarea podría no ejecutarse algún día.

## Decisión
- El estado se calcula con `Documento::calcularEstado($vencimiento, $hoy)` (usado por `EstadoDocumentoService`) a partir de `fecha_vencimiento`; no es un campo editable por la API.
- Una tarea diaria (`RevisionVencimientosService`, programador de Laravel) recalcula estados y crea, por documento, la alerta del **umbral más urgente alcanzado** si no existe en el ciclo actual. Es idempotente y recupera días omitidos.
- Al renovar, las alertas del ciclo anterior se invalidan.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| Estado elegido por el usuario | Viola RN y abre manipulación |
| Calcular solo al consultar (sin tarea) | No genera alertas ni correos si nadie entra |
| Disparadores en PostgreSQL | Lógica de negocio repartida y difícil de probar con BDD |

## Consecuencias
- (+) Reglas en un solo lugar, probadas con pruebas unitarias (`EstadoDocumentoTest`, `UmbralAlertaTest`) y BDD-007.
- (−) Requiere un proceso programado: en Docker es el contenedor `scheduler`, y el monitor Uptime Kuma avisa si no corre (T-22).
