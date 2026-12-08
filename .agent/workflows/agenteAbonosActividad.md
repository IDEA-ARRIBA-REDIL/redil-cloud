---
description: Contexto de los abonos abiertos y cerrados de Actividades, checkout, conciliación, asistencia y comprobantes
---

## Plan de abonos

- El tipo de actividad debe permitir abonos. El plan asocia cada período (`Abono`) a una categoría y moneda mediante `AbonoCategoria`. Cada categoría de venta lleva un precio y un aforo propio. [Abono.php](../../app/Models/Abono.php) · [AbonoCategoria.php](../../app/Models/AbonoCategoria.php) · [Abonos.php](../../app/Livewire/Actividades/Abonos.php)
- En un plan **cerrado**, suma los mínimos de los períodos iniciados y resta los pagos aprobados de esa compra. Para un precio de $300.000 y tres cuotas de $100.000, si el primer abono fue de $150.000, el mínimo del segundo es $50.000. Si en el segundo se pagan $90.000, el tercero queda en $60.000. Si se omitió el primero, el mínimo del segundo es $200.000.
- En un plan **abierto**, el importe configurado del período es cero y la persona puede abonar varias veces durante la ventana. El medio de pago aplica sus límites y moneda. Si el saldo completo es inferior al mínimo del medio, el sistema permite liquidarlo por ese valor.
- El último día del plan exige todo el saldo en un solo pago. Si hay intentos vigentes que impiden cobrarlo completo, primero se verifica su estado. El cálculo usa el precio de la compra y descuenta del importe disponible los intentos enviados que siguen en verificación. [AbonosActividadService.php](../../app/Services/AbonosActividadService.php)
- Las fechas se pueden ajustar dentro de la ventana de inscripción de la actividad. Los cobros en curso o aprobados protegen los importes cerrados e impiden eliminar el período mientras esté en uso. [Vista de gestión de abonos](../../resources/views/livewire/actividades/abonos.blade.php)

## Inscripción, consulta y checkout

1. En la nueva inscripción, selecciona categoría, moneda y, cuando corresponda, a quién inscribes. El comprador registrado puede tener compras separadas para sus familiares. Un comprador externo registra nombre, tipo y número de documento, teléfono y correo. El botón de continuar se habilita con un valor de abono y el servidor valida el importe.
2. El carrito muestra el formulario de la actividad si está configurado. Guarda sus respuestas en la inscripción y continúa al checkout, donde aparecen los medios de pago disponibles. El primer medio en línea queda asociado cuando la compra tiene un pago aprobado o un intento vigente de ese medio. Los siguientes pagos en línea conservan ese medio y el personal habilitado puede registrar abonos por punto de pago o taquilla. [AbonoCarrito.php](../../app/Livewire/Carrito/AbonoCarrito.php) · [Checkout.php](../../app/Livewire/Carrito/Checkout.php) · [AbonoZonaPagosService.php](../../app/Services/AbonoZonaPagosService.php)
3. Para seguir abonando, abre la compra desde **Mis Compras** del perfil de la actividad. Si **Mostrar consulta de compras por abonos** está habilitado, el comprador externo puede abrir **Consultar una compra existente** e ingresar el número de compra y el correo de comprador. La vista confirma la consulta y ofrece un botón para abrir la compra en la misma sesión. El flujo funciona sin correo de recuperación. En el ingreso público, consulta y nueva inscripción empiezan plegadas cuando ambas están disponibles. [ConsultaCompraAbonosController.php](../../app/Http/Controllers/ConsultaCompraAbonosController.php) · [AccesoCompraAbonos.php](../../app/Services/AccesoCompraAbonos.php)
4. El detalle muestra comprador, total, pagos aprobados, saldo e historial de transacciones y comprobantes. **Actualizar formulario** abre la vista independiente del formulario si la actividad permite editarlo. Carga las respuestas y adjuntos existentes y guarda los cambios en la misma inscripción. [FormularioAbonoService.php](../../app/Services/FormularioAbonoService.php) · [agenteFormularioActividad.md](agenteFormularioActividad.md)

## Pagos pendientes y aforo

- Varios pagos pueden pertenecer a la misma compra. Un intento pendiente deja disponible el resto del saldo para un nuevo abono, sujeto al mínimo del plan y a la regla de liquidación del último día.
- **Verificar pagos** actúa sobre la compra abierta. Vence los intentos sin pasarela que cumplieron 20 minutos y consulta en Zona Pagos los de esa compra que requieren verificación. El comando programado `pagos:verificar-zonapagos` revisa los pendientes en segundo plano. [AbonoCarrito.php](../../app/Livewire/Carrito/AbonoCarrito.php) · [VerificarPagosPendientes.php](../../app/Console/Commands/VerificarPagosPendientes.php)
- El intento vencido queda en el historial. La conciliación libera el cupo de su categoría cuando ya no quedan intentos vigentes ni un pago aprobado. Si existe un pago aprobado, el cupo se conserva y la inscripción sigue pendiente hasta liquidar. [EstadoFinancieroService.php](../../app/Services/EstadoFinancieroService.php)
- La compra queda pagada y la inscripción realizada al cubrir el precio con pagos aprobados. Tanto la asistencia manual como la de QR exigen saldo cero. [agenteActividades.md](agenteActividades.md)

## Gestión interna

Cada operación valida el rol activo, la actividad y la compra y registra quién la hizo y por qué. [GestionAbonosActividad.php](../../app/Services/GestionAbonosActividad.php)

| Operación | Permiso |
| --- | --- |
| Archivar un intento que ya se puede retirar del flujo, conservando el historial | `actividades.archivar_pago_abono` |
| Cancelar una compra por abonos | `actividades.cancelar_compra_abono` |
| Cancelar una inscripción por abonos | `actividades.cancelar_inscripcion_abono` |
| Trasladar la inscripción y, opcionalmente, la compra | `actividades.trasladar_inscripcion_abono` |

- El traslado admite compras pendientes y pagadas mientras no haya asistencia registrada. El destino es una persona registrada en la misma congregación. Se conservan la compra, sus pagos y la inscripción. El traslado invalida el QR de asistencia anterior y ofrece un enlace firmado para editar el mismo formulario. [FormularioTrasladoAbonoController.php](../../app/Http/Controllers/FormularioTrasladoAbonoController.php)

## Confirmación y comprobantes

- Al liquidar la compra, `EnviarConfirmacionAbono` envía la confirmación existente de la inscripción. Con **Enviar comprobante completo** la actividad adjunta el PDF completo en lugar del ticket del correo. El perfil conserva la acción de ticket y habilita la descarga del comprobante correspondiente. [EnviarConfirmacionAbono.php](../../app/Jobs/EnviarConfirmacionAbono.php) · [ComprobanteActividadService.php](../../app/Services/ComprobanteActividadService.php)
- El PDF presenta datos del comprador y de la inscripción, categoría, importes y saldo. Si la inscripción habilita asistencia, incluye el QR de esa inscripción. Las respuestas del formulario comienzan en la segunda página cuando hay respuestas. El logo usa la marca autorizada de la cuenta o el logo predeterminado. [Vista del comprobante completo](../../resources/views/pdf/comprobante-actividad.blade.php)

## Verificación y publicación

- Prueba el plan cerrado con un excedente y con una cuota omitida. En el abierto, prueba dos abonos dentro del mismo período y el saldo final por debajo del mínimo del medio. Comprueba que el checkout mantiene los medios configurados y que cada inscripción familiar conserva sus propios pagos.
- Prueba un borrador vencido con y sin pagos aprobados, la consulta por número y correo desde otra sesión, la modificación del formulario y el traslado antes de asistir. Verifica el saldo cero en asistencia manual y QR.
- Con la opción de comprobante desactivada y activada, revisa los adjuntos, las descargas del perfil y una inscripción con suficientes respuestas para continuar en otra página. [AbonosActividadTest.php](../../tests/Feature/AbonosActividadTest.php) · [InvitacionesDirectasTest.php](../../tests/Feature/InvitacionesDirectasTest.php)
- Los entornos que incorporan el módulo requieren las migraciones de tenant de gestión de abonos, consulta de compra y comprobante completo. Para otorgar las nuevas capacidades internas, usa el seeder aditivo `PermisosGestionAbonosSeeder` y revisa los permisos del rol activo. [Arquitectura y promoción](../../ARCHITECTURE.md#10-deployment)
