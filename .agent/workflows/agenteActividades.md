---
description: Contexto de Actividades, inscripciones, carrito, asistencia e informes
---

## Fuentes del módulo

1. Consulta la [ficha de Actividades](../../knowledge/tech/domains/actividades/current-state.md), la [guía de Actividades](../../_docs_agente/modulos/actividades.md), la [guía del carrito](../../_docs_agente/modulos/carrito.md) y el [mapa del módulo](../../_docs_agente/modulos/mapa_mental_actividades.md).
2. Contrasta el flujo en [Actividad.php](../../app/Models/Actividad.php), [Carrito.php](../../app/Livewire/Carrito/Carrito.php) y [routes/app.php](../../routes/app.php).
3. Abre el agente del flujo que corresponda. [Abonos de Actividad](agenteAbonosActividad.md) · [Invitados Directos](agenteInvitadosDirectosActividad.md) · [Formularios de Actividad](agenteFormularioActividad.md) · [Informes de Actividades](agenteInformesActividades.md)

## Categorías, inscripciones y asistencia

- Cada categoría lleva su propio `aforo` y `aforo_ocupado`. La compra relaciona a quien paga con sus inscripciones, cada una con su asistente, categoría y respuestas. Los acompañantes de un titular se relacionan mediante `inscripcion_asociada`.
- **Solo invitaciones directas** identifica una categoría gratuita y exclusiva de la vista de cortesías. El permiso `actividades.gestionar_invitaciones_directas` se evalúa en el rol activo. Reservar con el nombre marca `es_invitacion_directa` y ocupa de inmediato el cupo de la categoría.
- El invitado puede completar su información mediante el enlace firmado que comparte el personal. El personal también puede diligenciarla. Al guardar los datos de contacto y las respuestas requeridas se confirma la inscripción con una compra de $0 sin pago. La asistencia de cortesía es manual y exige el formulario completo. Cancelar antes de la asistencia recupera el cupo e invalida el enlace.
- En compras por abonos, solo el saldo cubierto por pagos aprobados habilita la asistencia por QR o manual. Si un intento vence, se libera el cupo únicamente cuando la inscripción queda sin pagos aprobados ni intentos vigentes que lo sostengan.
- La asistencia y el Informe de Inscripciones permiten filtrar **Solo invitados directos**. El informe y el Excel identifican la cortesía e incluyen las respuestas registradas para esa inscripción.

## Carrito y compras por abonos

- El carrito mantiene el paso de selección de categoría, el formulario de la actividad cuando está configurado y el checkout para elegir el medio de pago. La compra conserva su moneda, su precio y su inscrito al agregar otro abono.
- Los abonos cerrados calculan un mínimo acumulado por categoría, moneda y período. Los abiertos admiten varios pagos en el mismo período. El último día exige liquidar todo el saldo en un solo pago. Las reglas y los pasos de prueba están en la [guía de Abonos](agenteAbonosActividad.md).
- El perfil muestra las compras por inscrito. Cuando **Mostrar consulta de compras por abonos** está habilitado en la actividad, una persona externa puede consultar una compra con su número y el correo de comprador. La consulta abre el detalle desde la sesión y se completa sin enviar correo.
- **Actualizar formulario** abre la vista de formulario existente con las respuestas guardadas cuando la edición está habilitada para esa actividad. Se actualizan las respuestas de la misma inscripción.

## Ticket y comprobante de pago

- `enviar_comprobante_completo` es una opción por actividad, desactivada por defecto. Al confirmar una inscripción, el correo adjunta el ticket habitual o el comprobante completo según la configuración.
- Con la opción activa, el perfil ofrece el ticket cuando la inscripción está habilitada y el comprobante completo para los pagos aptos. En la consulta de una compra por abonos, el historial permite descargar el comprobante de sus pagos aprobados.
- La primera página del PDF presenta los datos de la compra, los pagos, el saldo y el QR de asistencia cuando corresponde. Las respuestas del formulario empiezan en una página aparte. La marca de la iglesia depende de su configuración y del plan. [ComprobanteActividadService.php](../../app/Services/ComprobanteActividadService.php) · [comprobante-actividad.blade.php](../../resources/views/pdf/comprobante-actividad.blade.php)

## Lógica transaccional en Escuelas

- `EscuelasCarrito.php` crea `Compra`, `Pago`, `Matricula` y `EstadoAcademico` en una sola transacción.
- `crearMatricula` asigna el `tipo_usuario_inicial_id` de la materia al usuario cuando está definido.
- `ServicioValidacionPeriodo` y `ServicioValidacionMateriaPeriodo` usan `AplicaEfectosAprobacion` para automatizar tareas, pasos de crecimiento y cambios al `tipo_usuario_objetivo_id` tras aprobar materias o niveles.
