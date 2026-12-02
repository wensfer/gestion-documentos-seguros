# HU-003 — Registrar Documento

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-003 |
| Título | Registrar Documento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG); también Administrador (ADM) |
| Prioridad | CRÍTICA |
| Estimación | 5 SP |
| Dependencias | HU-001, HU-002, HU-014, HU-006 |
| Estado | Pendiente |
| Requisito origen | FR-003 · NFR-006 |

## Historia de usuario

> **Como** Personal de seguros,
> **quiero** registrar los documentos de seguros de cada cliente,
> **para** tenerlos centralizados, con un responsable y un estado que me permita darles seguimiento.

## Estimación

**5 SP** — Formulario con selección de cliente y tipo, número de póliza condicional, asignación del responsable, validación de duplicados y cálculo del estado. Las fechas se detallan en HU-004.

## Dependencias

- **HU-001 Registrar Usuario:** el registrador y el responsable son usuarios.
- **HU-002 Registrar Cliente:** todo documento pertenece a un cliente activo.
- **HU-014 Gestionar Tipos de Documento:** el tipo se elige de los tipos activos.
- **HU-006 Calcular Estado del Documento:** el estado se calcula al registrar.

## Precondiciones

- El usuario ha iniciado sesión con rol SEG o ADM.
- Existe al menos un cliente activo y un tipo de documento activo.

## Reglas de negocio

### RN-01 — Tipos de documento
El tipo se elige entre los tipos activos (iniciales: Póliza, Certificado de seguro, Documento del cliente, Documento para renovación; más los configurados). *(PRD FR-003, 6.4.3)*

### RN-02 — Número de póliza condicional
El número de póliza es obligatorio si el tipo de documento lo requiere. *(PRD 6.4.3, 6.4.4)*

### RN-03 — Responsable
Si registra un SEG, el responsable es él mismo. Si registra un ADM, debe elegir un usuario SEG activo como responsable. *(PRD RN-07)*

### RN-04 — Estado calculado
El estado no se asigna como "Vigente" por defecto: se calcula con la fecha de vencimiento (HU-006). *(PRD RN-02)*

### RN-05 — Sin duplicidad
El código de documento es único, y no se permiten dos documentos del mismo tipo, cliente y fechas de vigencia/vencimiento. *(PRD RN-09)*

### RN-06 — Auditoría del registro
Se guardan automáticamente el usuario que registró y la fecha de registro, y se crea el evento "Registro" en el historial. *(PRD 6.4.4, 6.4.7)*

## Descripción funcional

1. **Qué hace:** registra un nuevo documento de un cliente.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Código de documento | Obligatorio, único |
   | Nombre del documento | Obligatorio |
   | Tipo de documento | Obligatorio (tipo activo) |
   | Cliente asociado | Obligatorio (cliente activo) |
   | Número de póliza | Obligatorio si el tipo lo requiere |
   | Fecha de inicio de vigencia | Obligatorio (HU-004) |
   | Fecha de vencimiento | Obligatorio (HU-004) |
   | Personal responsable | Automático si registra SEG; obligatorio si registra ADM |
   | Archivo adjunto PDF | **Fuera de la v1** (SOL-14) |
   | Observaciones | Opcional |
   | Estado | Automático (HU-006) |
   | Usuario que registró, fecha de registro | Automáticos |

3. **Validaciones:** obligatorios, código único, tipo y cliente activos, número de póliza según el tipo, fechas válidas (HU-004), no duplicidad, responsable SEG activo.
4. **Resultado exitoso:** el documento queda registrado con su responsable y su estado calculado.
5. **Resultado ante error:** mensaje con el motivo; no se guarda nada.
6. **Información que se actualiza:** documentos del cliente, documentos del responsable e historial.

## Criterios de aceptación

### CA-01 — Registro por Personal de seguros
**Dado que** el usuario SEG "Ana" ha iniciado sesión
**Cuando** registra una póliza con todos los datos obligatorios y vencimiento dentro de 200 días
**Entonces** el documento se guarda con Ana como responsable y estado "Vigente".

### CA-02 — Estado calculado al registrar
**Dado que** el usuario SEG registra un documento
**Cuando** la fecha de vencimiento está dentro de 20 días
**Entonces** el documento se guarda con estado "Próximo a vencer".

### CA-03 — Registro por Administrador
**Dado que** el Administrador registra un documento
**Cuando** selecciona como responsable al usuario SEG activo "Luis"
**Entonces** el documento se guarda con Luis como responsable.

### CA-04 — Administrador sin responsable
**Dado que** el Administrador registra un documento
**Cuando** no selecciona responsable
**Entonces** el sistema indica que el responsable es obligatorio.

### CA-05 — Número de póliza requerido
**Dado que** el tipo "Póliza" requiere número de póliza
**Cuando** el usuario registra una póliza sin número
**Entonces** el sistema rechaza el registro.

### CA-06 — Código duplicado
**Dado que** existe un documento con código DOC-0001
**Cuando** el usuario registra otro con código DOC-0001
**Entonces** el sistema rechaza el registro.

### CA-07 — Documento duplicado
**Dado que** existe una póliza del cliente "Transportes Andes" con las mismas fechas
**Cuando** el usuario registra otra póliza igual para ese cliente
**Entonces** el sistema rechaza el registro por duplicidad.

### CA-08 — Cliente o tipo inactivo
**Dado que** un cliente o un tipo de documento está inactivo
**Cuando** el usuario registra un documento
**Entonces** ese cliente o tipo no aparece disponible para seleccionar.

### CA-09 — Historial inicial
**Dado que** se registró un documento
**Cuando** se consulta su historial
**Entonces** aparece el evento "Registro" con el estado calculado, el usuario y la fecha.

### CA-10 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta registrar un documento
**Entonces** el sistema deniega la operación.

## Caso exitoso

**Entrada:** código DOC-0001, "Póliza automotor", tipo Póliza, cliente Transportes Andes, póliza N.º 55-001, vigencia 01/12/2026, vencimiento 30/11/2027, registrado por Ana (SEG)
→ **Validación:** obligatorios, código único, sin duplicado, fechas válidas
→ **Procesamiento:** responsable = Ana; estado calculado = Vigente; evento "Registro" en historial
→ **Resultado:** documento visible en las consultas de Ana, del Supervisor y del Administrador.

## Casos de error

### Error 1 — Datos obligatorios faltantes
- **Condición:** falta código, nombre, tipo, cliente, fechas o número de póliza requerido.
- **Acción:** guardar.
- **Resultado:** rechazo con el campo indicado.
- **Datos que NO deben modificarse:** no se crea el documento ni el historial.

### Error 2 — Duplicado
- **Condición:** código repetido, o mismo tipo, cliente y fechas.
- **Acción:** guardar.
- **Resultado:** rechazo por duplicidad.
- **Datos que NO deben modificarse:** el documento existente y su historial.

### Error 3 — Responsable inválido
- **Condición:** el responsable elegido por el ADM no es SEG o está inactivo.
- **Acción:** guardar.
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** no se crea el documento.

## Integridad / no modificación

El documento, su estado y el evento "Registro" del historial se guardan juntos. Si algo falla, no se guarda ninguno.

## Información pendiente

- ~~Archivo adjunto PDF~~: **Fuera de la v1** (SOL-14).

## Gherkin / BDD

```gherkin
Feature: Registro de documentos

  Scenario: Personal de seguros registra un documento vigente
    Given el usuario "SEG" "Ana" ha iniciado sesión
    And existe el cliente activo "Transportes Andes"
    When registra una "Póliza" con código "DOC-0001" y vencimiento dentro de 200 días
    Then el documento queda registrado
    And el responsable es "Ana"
    And el estado es "Vigente"

  Scenario: Documento registrado cerca del vencimiento
    Given el usuario "SEG" está registrando un documento
    When la fecha de vencimiento está dentro de 20 días
    Then el documento queda con estado "Próximo a vencer"

  Scenario: Código de documento duplicado
    Given existe un documento con código "DOC-0001"
    When el usuario registra otro documento con código "DOC-0001"
    Then el sistema rechaza el registro
```
