# PRD: Sitio de reservas de tour (nombre provisional: tours-app)

| Campo | Valor |
|-------|-------|
| Estado | Borrador v0.5 |
| Fecha | 2026-11-25 |
| Producto de referencia | https://amigotours.com/es (página de inicio revisada, más capturas de la página de un tour aportadas por el equipo) |
| Stack | **Laravel** (PHP 8.4) con Blade y Livewire (front y backend en un solo proyecto), MySQL, correo por SMTP, Stripe (pagos) |
| Hosting objetivo | VPS con cPanel **sin acceso root**: PHP 8.4, MySQL y Node 22 (este último solo para compilar los recursos del front) |
| Origen | Reimplementación en Laravel del prototipo en Node (repositorio `tours-app`), que queda como referencia de comportamiento: Next.js, NestJS, Prisma y Supabase |
| **Alcance del MVP** | **Portada con tarjetas de tours y marca de recomendado; cada tour con un solo nivel.** Carrito simple guardado en la sesión del servidor; filtros, búsqueda, destinos y niveles quedan para la Fase 2 |
| Modelo de inventario | Inventario propio; el sistema **solo vende el tour** (sin alojamiento) |
| Logística | Solo el tour: sin transporte ni recogida; el viajero llega por su cuenta al sitio |
| Monedas | **MXN** (moneda nacional) y **USD**. En el resto del documento, "moneda nacional" = MXN |
| Equipo operativo | 1 administrador + 3 empleados |

## 1. Resumen

Sitio web para promocionar y vender un tour guiado. El visitante entra a una portada con tarjetas de tours (los recomendados primero), abre uno, elige fecha y hora de inicio, indica cuántos participantes hay por **categoría** (adulto, niño, infante, nacional...), paga con Stripe en MXN o USD y recibe su voucher. El equipo administra desde un panel el contenido del tour, los precios por categoría y por fecha, la disponibilidad, las advertencias y las reservas, sin intervención de desarrollo.

**Resultado del MVP:** un visitante reserva y paga el tour sin ayuda, y el equipo gestiona precios, fechas y reservas por sí mismo.

**Preparado para crecer:** la base de datos se diseña para que la Fase 2 agregue más tours, catálogo, carrito y niveles sin rehacer lo existente.

## 2. Objetivos y no objetivos

### Objetivos

- Convertir tráfico orgánico y de pago en reservas pagadas (página rápida en móvil, apta para SEO).
- Cero sobreventa: la capacidad se controla siempre en el servidor, incluso con pagos tardíos.
- **Autonomía operativa:** el equipo configura precios, fechas y advertencias desde el panel.
- Los cambios de precio nunca alteran reservas ya pagadas.

### No objetivos (MVP)

- Filtros, búsqueda y páginas de destino del catálogo (Fase 2).
- Carrito persistente (fusionado al iniciar sesión) y con varios tours distintos (Fase 2).
- Niveles dentro del tour, como PLUS / VIP / DELUXE (Fase 2).
- Marketplace multi-proveedor (cuentas de proveedores, comisiones, pagos a terceros).
- Venta de alojamiento (noches de hotel, habitaciones): el sistema **solo vende el tour**.
- Transporte y recogida en hotel: el viajero llega por su cuenta al sitio.
- Apps móviles nativas.
- Precios dinámicos automáticos (yield management).
- Integraciones con inventario externo (Viator, GetYourGuide, Bokun).
- Puntos de lealtad, tarjetas de regalo, programa de afiliados.

## 3. Observaciones del sitio de referencia

Fuentes: página de inicio de amigotours.com/es y dos capturas de la página de un tour.

| Observación | Implicación para nosotros |
|-------------|---------------------------|
| Un tour ofrece varios **tipos** (PLUS, VIP, DELUXE), cada uno con descripción, qué incluye, duración, idioma, punto de encuentro, cancelación y "Desde $X por persona" | Niveles: **Fase 2**. En el MVP el tour tiene un solo nivel |
| Tras elegir fecha: **selector de hora de inicio** (05:00, 08:00) | La salida = fecha + hora |
| **Participantes por categoría** con rango de edad y precio propio: Adulto (+12), Niño (3-11), Infante (0-2), Adulto nacional (+12), Niño nacional (3-11); total calculado | Categorías de viajero configurables, con tarifa nacional (sección 6.3) |
| "Todas las tasas e impuestos incluidos" | El precio público incluye todas las tasas e impuestos (decidido) |
| Avisos dentro de la descripción, como un recargo adicional en destino | Advertencias configurables (sección 6.9) |
| Recogida en hotel y almuerzo incluido según el tipo | No aplica la recogida: no hay transporte en nuestro caso |
| "Cancelación gratuita hasta 24 hr antes del inicio" | Ventana de cancelación configurable |
| Selector ES / EN, precios en USD | i18n desde el día 1; dos monedas (MXN y USD) desde el MVP |
| Destinos por país, menú de varios tours, Guías / Blog | Catálogo, destinos y blog: Fase 2 |
| Prueba social: reseñas de TripAdvisor / Google | Reseñas verificadas: Fase 2 |
| Páginas legales: términos, cancelación y reembolso, cookies, privacidad | Obligatorias antes del lanzamiento |

## 4. Usuarios

| Perfil | Necesidad | Flujos clave |
|--------|-----------|--------------|
| **Viajero** (invitado o registrado) | Entender el tour, elegir fecha y hora, pagar con seguridad, tener comprobante | Página del tour, reserva, pago, voucher, mis reservas |
| **Empleado** (3) | Operar el día a día: contenido, salidas y reservas | Editar el tour en borrador, calendario de salidas, lista de reservas, reprogramaciones |
| **Administrador** (1) | Publicar, controlar precios y cupos, reembolsos y cuentas del equipo | Todo lo anterior, más publicar, precios, reembolsos, usuarios |

## 5. Alcance por fases

### MVP (Fase 1)

| Área | Requisito |
|------|-----------|
| Sitio | La página principal es una portada con tarjetas de tours, con los recomendados primero y marcados; cada tarjeta abre la página del tour; páginas de contacto y legales |
| Página del tour | Galería, descripción, qué incluye, duración, idiomas, ubicación y punto de encuentro, indicaciones de llegada, política de cancelación, advertencias y formulario de reserva |
| Reserva | Fecha → hora de inicio → participantes por categoría → total → agregar al carrito |
| Carrito | Carrito simple guardado en la sesión del servidor: una o varias reservas del mismo tour (una por fecha y hora), con resumen y total; de ahí se pasa al checkout |
| Precios | Precio por categoría de viajero y por moneda (MXN y USD); precios configurables por fecha; comisión de Stripe absorbida en el precio público |
| Disponibilidad | Salidas con cupo; generación en lote por regla recurrente |
| Checkout | Invitado o con cuenta; datos del viajero; aceptación de términos; pago con Stripe (solo tarjeta) |
| Autenticación | Autenticación de Laravel: formulario (correo + contraseña) con verificación de correo; recuperación de contraseña. Google y Facebook quedan en la Fase 2 |
| Cuenta | Mis reservas, voucher PDF, acceso de invitado por enlace seguro, añadir la reserva al calendario (Google Calendar y archivo `.ics`) |
| Cancelaciones | Autoservicio dentro de la ventana, con reembolso automático; reprogramación por empleado / admin a igual total |
| Advertencias | Avisos configurables, visibles en todo el flujo, con aceptación registrada |
| Administración | Tour, categorías de viajero, precios, salidas, advertencias, reservas, reembolsos, cuentas del equipo, auditoría |
| Correos | Confirmación con voucher, cancelación / reembolso, aviso interno al equipo por reserva nueva |
| Facturación (provisional) | El viajero solicita factura con un formulario; sus datos llegan por correo al equipo, que la emite manualmente (6.13) |
| Transversal | i18n ES/EN, SEO, páginas legales y cookies, contacto / WhatsApp, analítica básica |

### Fase 2

- Más tours: filtros, búsqueda y páginas de destino; creación y duplicado de tours desde el panel.
- **Carrito persistente**, fusionado al iniciar sesión, y con varios tours distintos (en el MVP vive en la sesión del servidor y se pierde al caducar la sesión).
- **Niveles dentro del tour** (PLUS, VIP, DELUXE...), cada uno con su descripción, categorías, precios y salidas.
- Reprogramación por el cliente y con diferencia de precio.
- Precios por temporada y cambios de precio programados; edición masiva de precios.
- Lista de favoritos; reseñas verificadas; ordenar por popularidad y valoración.
- Códigos promocionales.
- Facturación electrónica (CFDI) integrada al sistema, con proveedor por elegir entre los candidatos FackT, Facturama y CONTPAQi (ninguno evaluado aún): reemplaza la solicitud por correo del MVP (6.13) con captura de datos fiscales en el checkout o autofactura.
- Carga masiva de tours (CSV).
- Blog / guías de viaje (ADM-28); correos de carrito abandonado.
- Registro e inicio de sesión con Google y Facebook (Socialite): AUTH-6, AUTH-7 y AUTH-8, incluida la app de Meta con su política de privacidad y el mecanismo de eliminación de datos. Decidido fuera del MVP el 2026-11-28.
- Añadir la reserva a Apple Wallet (pase `.pkpass`, que exige una cuenta de Apple Developer, un identificador de tipo de pase y su certificado de firma). Decidido fuera del MVP el 2026-11-27. El calendario sí entra al MVP (CAL-1).
- Panel de métricas para el admin; captcha en el checkout.

### Fase 3

- Cuentas de proveedores, comisiones y pagos a terceros (Stripe Connect).
- Métodos de pago diferidos o locales (OXXO, transferencias), con manejo de eventos asíncronos.
- PWA o app móvil.
- Sincronización con canales de venta (OTA).

## 6. Requisitos funcionales

Prioridad: **P0** = bloquea el lanzamiento, **P1** = necesario poco después del lanzamiento, **Fase 2** = fuera del MVP.

### 6.1 Sitio y página del tour

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| SIT-1 | La página principal (`/es`, `/en`) es una portada con tarjetas de los tours publicados; cada tarjeta muestra imagen, nombre, resumen, duración, "Desde $X por persona" (PRC-5) y, si aplica, la marca "Recomendado" | P0 |
| SIT-5 | La página del tour vive en `/[idioma]/tours/[slug]` y muestra galería, descripción, qué incluye / no incluye, duración, idiomas, ubicación y punto de encuentro, indicaciones de llegada, política de cancelación, advertencias y el formulario de reserva | P0 |
| SIT-2 | URL estable en ES y EN | P0 |
| SIT-3 | El tour tiene estado `borrador` / `publicado` / `archivado`; si no está publicado, el sitio muestra un aviso | P0 |
| SIT-4 | "Desde $X por persona" en el encabezado de la página (PRC-5) | P1 |
| CAT-8 | Listado de tours publicados en la portada: primero los recomendados (por su orden de recomendación) y después el resto por orden alfabético | P0 |
| CAT-9 | **Recomendaciones:** cada tour puede marcarse como recomendado y tener un orden de recomendación; las tarjetas recomendadas llevan la marca "Recomendado". Quién marca: solo `admin` (ver ADM-23) | P0 |
| CAT-1 | Filtros (categoría, precio, duración, fecha), orden por el visitante, búsqueda y páginas de destino | Fase 2 |
| CAT-2 | Orden por popularidad y valoración | Fase 2 |

### 6.2 El tour y sus niveles

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| TOUR-1 | El tour tiene nombre, descripción, qué incluye / no incluye, duración, idiomas, ubicación, punto de encuentro, indicaciones de llegada (mapa y hora recomendada), ventana de cancelación, límite de reserva, mínimo y máximo de personas y regla "al menos un adulto", todo en ES/EN. El viajero llega por su cuenta: no hay transporte ni recogida | P0 |
| LVL-1 | Un tour puede tener varios **niveles** (ej.: PLUS, VIP, DELUXE) con descripción, qué incluye, categorías, precios y políticas propios. La migración crea un nivel por defecto con los datos actuales del tour | Fase 2 |
| LVL-2 | El detalle muestra "Escoge el tipo de tour" con una tarjeta por nivel y su "Desde $X por persona" | Fase 2 |
| LVL-3 | Capacidad por nivel o compartida entre niveles (ver Q9) | Fase 2 |

### 6.3 Disponibilidad, categorías de viajero y precios

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| AVL-1 | Una **salida** es: fecha + hora de inicio + capacidad + estado (`abierta` / `cerrada` / `cancelada`) | P0 |
| AVL-2 | El tour tiene zona horaria; todas las fechas y horas de salida se interpretan y se muestran en ella | P0 |
| AVL-3 | Cupo restante = capacidad − personas en reservas confirmadas − personas en bloqueos activos (según `ocupa_cupo`, PRC-8) | P0 |
| AVL-4 | Las salidas se generan en lote desde una regla recurrente (ej.: diario 05:00 y 08:00, cupo 20, desde-hasta) | P0 |
| AVL-5 | Límite de reserva: no se puede reservar a menos de N horas de la salida (configurable) | P0 |
| AVL-6 | Un cambio de precio solo afecta a reservas nuevas; las ya pagadas conservan el precio con el que se compraron (copia en `order_item_line`) | P0 |
| AVL-7 | Reducir la capacidad de una salida por debajo de lo ya reservado está bloqueado, con mensaje claro | P0 |
| AVL-8 | El tour solo se puede publicar si tiene: al menos una categoría activa con precio base en MXN **y** USD, al menos una imagen y al menos una salida futura | P0 |
| PRC-1 | El tour tiene **categorías de viajero** configurables: nombre ES/EN, rango de edad, si es tarifa **nacional**, si ocupa cupo y posición. Plantilla por defecto, tomada de la referencia: Adulto (12+), Niño (3-11), Infante (0-2), Adulto nacional (12+), Niño nacional (3-11) | P0 |
| PRC-2 | Cada categoría tiene un **precio base** por moneda (MXN y USD), definido por el administrador; no hay conversión automática por tipo de cambio | P0 |
| PRC-3 | **Precio por fecha:** una salida puede tener precios propios por categoría y moneda que reemplazan al precio base. Al generar salidas en lote se pueden aplicar esos precios a todas | P0 |
| PRC-4 | Orden de resolución del precio: precio de la salida, si existe; si no, precio base. Sobre el resultado se aplica la amortización de la comisión (6.10) para obtener el **precio público** | P0 |
| PRC-5 | "**Desde**": precio público más bajo de la categoría de referencia (por defecto Adulto) entre las salidas futuras abiertas. Se calcula en servidor y se guarda en caché | P1 |
| PRC-6 | El selector de participantes muestra, por categoría, rango de edad, precio por persona y contador; el total se actualiza al instante. Reglas: mínimo y máximo de personas por reserva y "al menos un adulto" (por defecto, sí) | P0 |
| PRC-7 | Las categorías nacionales muestran una advertencia con aceptación obligatoria: se debe presentar identificación al abordar (ver Q10) | P0 |
| PRC-8 | Cada categoría indica si **ocupa cupo** (por defecto sí, incluso infantes; ver Q11) | P0 |
| PRC-9 | El precio mostrado indica que incluye todas las tasas e impuestos | P0 |
| PRC-10 | El viajero elige la moneda (selector visible, se recuerda su elección). La reserva y la orden usan **una sola moneda**; cambiar de moneda recalcula el total | P0 |

### 6.4 Reserva y bloqueo de cupo

En el MVP el carrito es simple y vive en la sesión del servidor (decidido el 2026-11-26; el servidor recalcula todos los precios y el cupo, nunca confía en datos del navegador). Puede tener varias reservas del mismo tour (cada una con su fecha, hora y participantes); cada reserva del carrito pasa a ser un `order_item`.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| CRT-1 | "Agregar al carrito" guarda la reserva (fecha, hora, participantes por categoría, moneda y precios vistos) en la sesión del servidor; el carrito permite ver el resumen y el total, quitar y editar reservas | P0 |
| CRT-2 | "Pagar" desde el carrito lleva al checkout con todas las reservas del carrito | P0 |
| CRT-8 | Carrito persistente (se conserva entre sesiones y dispositivos), fusionado al iniciar sesión, y con varios tours distintos | Fase 2 |
| CRT-3 | Nunca se confía en precios del cliente: el servidor recalcula los totales al pagar | P0 |
| CRT-4 | Al iniciar el pago se **bloquea** el cupo por **35 minutos**. La sesión de Stripe Checkout se crea con vencimiento de **30 minutos** (el mínimo que permite Stripe) y, al liberarse el bloqueo, la sesión se expira por API | P0 |
| CRT-5 | Si la salida ya no tiene cupo, el usuario lo ve y puede elegir otra fecha u hora | P0 |
| CRT-6 | La selección guarda el precio y la moneda que el usuario vio; si cambiaron antes de pagar, se muestra un aviso con el precio anterior y el nuevo | P0 |
| CRT-7 | Límites de bloqueos de cupo por IP y por correo para evitar acaparar cupo | P0 |
| CRT-9 | Si ya existe una orden pendiente de la misma selección, se reutiliza en lugar de crear otro bloqueo | P0 |

### 6.5 Checkout y pagos

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| PAY-1 | Usar **Stripe Checkout (alojado)** para minimizar el alcance PCI | P0 |
| PAY-2 | La reserva se confirma solo desde el webhook, nunca por la redirección. La página de éxito puede invocar la misma función idempotente, que consulta la sesión por API | P0 |
| PAY-3 | El manejador de webhooks verifica la firma; valida `payment_status = paid`, y que monto y moneda coincidan con la orden; registra el evento y procesa en **una sola transacción**, con bloqueo por orden, porque Stripe puede entregar el mismo evento de forma concurrente | P0 |
| PAY-4 | Las transiciones de estado son condicionales (`UPDATE … WHERE estado = 'pendiente'`) para evitar carreras entre expiración, cancelación y webhook | P0 |
| PAY-5 | Un pago fallido o expirado libera el bloqueo de cupo | P0 |
| PAY-6 | Recibos y facturas: recibo de Stripe más nuestro correo con voucher | P1 |
| PAY-7 | La sesión de Stripe se crea en la moneda elegida, con el precio recalculado en servidor | P0 |
| PAY-8 | Los reembolsos se emiten en la misma moneda del cobro original | P0 |
| PAY-9 | En el MVP solo se aceptan **tarjetas** (`allowed_payment_method_types: ['card']`; Stripe retiró `payment_method_types` al crear sesiones de Checkout); métodos diferidos requieren manejar los eventos asíncronos (Fase 3) | P0 |
| PAY-10 | **Pago tardío:** si el webhook llega con el bloqueo vencido, se intenta volver a bloquear el cupo. Si no hay cupo, la orden pasa a `pagada_sin_cupo`, se reembolsa el total automáticamente y se avisa al cliente y al admin | P0 |
| PAY-11 | Tarea periódica de conciliación: revisa las órdenes `pendiente` y los pagos recientes contra Stripe y corrige diferencias | P0 |
| PAY-12 | Contracargos (`charge.dispute.created`): marcar la orden y avisar al admin | P1 |
| PAY-13 | Configuración de la sesión de Checkout: `mode: payment`, página alojada por Stripe, `automatic_tax` desactivado (el precio ya incluye impuestos), códigos promocionales desactivados (no hay promociones en el MVP) y teléfono no solicitado a Stripe (lo pedimos nosotros, ACC-4). Se fija la versión del SDK de Stripe; el valor de `ui_mode` depende de esa versión | P0 |
| PAY-14 | Las líneas de la sesión se envían con `price_data` dinámico (moneda, monto unitario y nombre de la categoría), no con IDs de precio creados en el Dashboard, porque los precios salen de la categoría, la fecha y la moneda | P0 |
| PAY-15 | La verificación de la firma del webhook necesita el cuerpo de la petición sin procesar (`$request->getContent()`); la ruta del webhook queda fuera de la protección CSRF y de cualquier middleware que modifique el cuerpo | P0 |

### 6.6 Autenticación y cuentas

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| AUTH-1 | Laravel gestiona el registro con **formulario** (correo + contraseña, con verificación de correo), el inicio de sesión y la recuperación de contraseña. **Google** y **Facebook** con Socialite pasan a la Fase 2 | P0 |
| AUTH-2 | Las rutas protegidas usan la sesión de Laravel (cookies seguras y protección CSRF); las rutas de administración comprueban el rol en el servidor con políticas o middleware | P0 |
| AUTH-3 | Roles: `customer` (por defecto), `staff` (3 personas) y `admin` (1 persona). Se guardan en la tabla de usuarios (`rol_id`), en el servidor; el usuario no puede editarlos | P0 |
| AUTH-4 | Las reservas de invitado se vinculan a una cuenta por coincidencia de correo **verificado** | P1 |
| AUTH-5 | Permisos de `staff` (supuesto, ver Q14): edita el tour en borrador, el contenido, las salidas y las advertencias, reprograma (REF-8) y ve reservas. Publicar, precios, reembolsos, cancelaciones y usuarios son solo de `admin` | P0 |
| AUTH-6 | Si Facebook no entrega correo, se pide antes de completar el registro | Fase 2 |
| AUTH-7 | El mismo correo por métodos distintos resuelve a una sola cuenta; el correo escrito a mano tras Facebook se verifica antes de vincularlo. Con Socialite, vincular por correo verificado y no crear cuentas duplicadas | Fase 2 |
| AUTH-8 | Facebook requiere una app en Meta con política de privacidad pública y un mecanismo de eliminación de datos; es parte del checklist de lanzamiento | Fase 2 |
| AUTH-9 | Todo usuario nuevo recibe el rol `customer` al registrarse; el primer admin se crea con un seeder o un comando de Artisan, no desde el sitio | P0 |

### 6.7 Administración

El panel es parte central del MVP: el negocio debe operar sin intervención de desarrollo.

#### Tour

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| ADM-1 | Crear y editar el tour (en el MVP, uno solo) con campos ES/EN (TOUR-1) | P0 |
| ADM-2 | CRUD de destinos y categorías de catálogo (solo `admin`) | Fase 2 |
| ADM-3 | Subida de imágenes (disco del servidor, con el enlace simbólico `storage`) con orden y texto alternativo | P0 |
| ADM-4 | Estados del tour: borrador, publicado, archivado. `staff` edita; **solo `admin` publica** | P0 |
| ADM-5 | La validación antes de publicar es AVL-8 | P0 |
| ADM-6 | Crear más tours y duplicarlos | Fase 2 |
| ADM-7 | Vista previa del tour antes de publicar | P1 |
| ADM-8 | Un tour con reservas no se puede borrar; solo archivar | P0 |
| ADM-23 | Marcar o desmarcar un tour como recomendado y fijar su orden de recomendación (solo `admin`). Hasta que exista el panel, la marca se carga con el seed | P0 |

#### Contenido del sitio (CMS ligero)

Además del tour, el equipo edita desde el panel los textos fijos del sitio, sin intervención de desarrollo. No es un CMS general: solo las páginas y ajustes listados; el blog es Fase 2.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| ADM-24 | **Páginas editables** en ES/EN: términos, privacidad, cancelación y reembolso, cookies y contacto, más los textos de la portada (título y subtítulo). Cada página tiene slug, título y cuerpo por idioma, con formato básico (títulos, listas, enlaces, negritas) saneado en el servidor; si falta una traducción se muestra la del otro idioma (I18-1) | P0 |
| ADM-25 | Estado de cada página (`borrador` / `publicado`): `staff` edita, **solo `admin` publica**. Las páginas legales no se pueden eliminar, solo editar; hasta que haya contenido publicado, el sitio muestra el texto provisional de los archivos de traducción | P0 |
| ADM-26 | **Ajustes del sitio**: correo y teléfono de contacto, enlace de WhatsApp, enlaces a redes sociales y buzón interno de avisos y de facturación (CON-1, EML-3, FAC-2). Solo `admin` | P0 |
| ADM-27 | Los cambios en páginas y ajustes quedan en el registro de auditoría (ADM-19) | P0 |
| ADM-28 | Blog / guías de viaje con el mismo editor | Fase 2 |

#### Precios

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| ADM-9 | Editar el **precio base** por categoría y moneda (solo `admin`); el panel muestra el precio público calculado | P0 |
| ADM-10 | Editar precios por salida (PRC-3), también en lote al generar o seleccionar salidas (solo `admin`) | P0 |
| ADM-11 | **Historial de precios:** cada cambio registra quién, cuándo, valor anterior y nuevo, incluidos los precios por salida y el porcentaje de amortización | P0 |
| ADM-12 | Confirmación al guardar un cambio de precio, indicando que aplica solo a reservas nuevas | P0 |
| ADM-13 | Precios por temporada (rango de fechas) y cambios programados | Fase 2 |
| ADM-14 | Edición masiva de precios (porcentaje o monto fijo) | Fase 2 |

#### Disponibilidad, reservas y equipo

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| ADM-15 | Calendario de salidas: crear, editar capacidad, cerrar fechas | P0 |
| ADM-16 | Lista de reservas con filtros (estado, fecha, correo, código de reserva) y búsqueda | P0 |
| ADM-17 | Cancelación y reembolso manual (total o parcial): solo `admin` | P0 |
| ADM-18 | Cancelar una salida notifica y reembolsa a los viajeros afectados | P1 |
| ADM-19 | **Registro de auditoría** de cambios en precios, porcentaje de amortización, capacidad, reembolsos y reprogramaciones | P0 |
| ADM-20 | Exportar reservas a CSV | P1 |
| ADM-21 | El `admin` crea, desactiva y asigna rol a las cuentas del equipo | P0 |

### 6.8 Cancelaciones, reembolsos y reprogramación

Una orden puede tener varias reservas del mismo tour, una por salida (`order_item`); con el catálogo de la Fase 2 serán de tours distintos.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| REF-1 | Política configurable: horas antes de la salida con reembolso total (por defecto 24 h) | P0 |
| REF-2 | Cancelación del cliente dentro de la ventana: reembolso automático por la API de Stripe | P0 |
| REF-3 | Reembolsos parciales y múltiples permitidos; la suma nunca supera lo cobrado. Se crean con clave de idempotencia y bloqueo de fila de la orden para evitar dobles reembolsos (doble clic, o cliente y admin a la vez) | P0 |
| REF-4 | Webhook `refund.failed`: marcar el reembolso como fallido y alertar al admin | P0 |
| REF-5 | Stripe **no devuelve** su comisión. El negocio la amortiza dentro del precio (6.10); ver FEE-7 | P0 |
| REF-6 | Cancelación por el operador (clima, guía no disponible, etc.): siempre reembolso total, sin importar la ventana | P0 |
| REF-7 | Los correos de reembolso dicen que el cliente lo verá en su estado de cuenta normalmente en 5 a 10 días hábiles, y que algunos casos tardan más | P0 |
| REF-8 | **Reprogramación** por `staff` o `admin`: mover la reserva a otra salida del mismo tour con **igual total**; sin movimiento de dinero | P0 |
| REF-9 | Reprogramación con diferencia de precio: cobrar la diferencia con un nuevo pago, o reembolsar la diferencia | Fase 2 |
| REF-10 | La reprogramación libera el cupo de la salida anterior y bloquea el de la nueva en una sola transacción; si no hay cupo, no se cambia nada | P0 |
| REF-11 | Reprogramación por el propio cliente, con límite configurable (por defecto hasta 24 h antes) | Fase 2 |
| REF-12 | Toda reprogramación y reembolso queda en el registro de auditoría | P0 |

### 6.9 Advertencias del tour

Avisos configurables para costos o condiciones que no van incluidos en el precio. Ejemplos: "la entrada al sitio no está incluida y se paga en la taquilla", o un recargo adicional en destino.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| WRN-1 | El tour puede tener 0 o más advertencias: tipo (`costo adicional en el sitio`, `restricción`, `recomendación`), texto ES/EN, monto y moneda opcionales, y si requiere aceptación | P0 |
| WRN-2 | `admin` y `staff` crean, editan y quitan advertencias desde el formulario, sin ayuda de desarrollo | P0 |
| WRN-3 | Se muestran de forma destacada en la página del tour (antes de reservar), checkout, correo de confirmación y voucher | P0 |
| WRN-4 | Si requiere aceptación, el viajero marca una casilla antes de pagar | P0 |
| WRN-5 | La orden guarda una copia del texto de cada advertencia y la fecha de aceptación | P0 |
| WRN-6 | El monto de una advertencia es informativo: se paga en el sitio y **no** entra al total ni a Stripe | P0 |
| WRN-7 | Plantillas de advertencia reutilizables | Fase 2 |

### 6.10 Amortización de la comisión de Stripe dentro del precio

La comisión de Stripe se **absorbe en el precio**: el cliente ve un solo precio por persona, sin línea de cargo aparte. El administrador captura el **precio base** (lo que el negocio quiere recibir) y el sistema calcula el **precio público** con un porcentaje de amortización configurable **por moneda** (MXN y USD). Si Stripe cambia sus tarifas, el admin ajusta el porcentaje sin desarrollo.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| FEE-1 | Configuración por moneda: porcentaje de amortización (guardado en puntos base, entero, con 0 ≤ p < 100 %) y regla de redondeo (por defecto, hacia arriba a la unidad entera). Solo `admin`. Los valores reales se cargan antes del lanzamiento (Q8) | P0 |
| FEE-2 | Cálculo en servidor con aritmética entera: `precio_público = redondeo(precio_base / (1 − porcentaje))`, por persona y por categoría. El porcentaje debe cubrir la parte variable de la comisión, una estimación de la parte fija por transacción y, en USD, la conversión de divisa si aplica | P0 |
| FEE-3 | El cliente solo ve el precio público; el precio base y el porcentaje no aparecen en el sitio, el correo ni el voucher | P0 |
| FEE-4 | El panel muestra, para cada categoría y moneda, el precio base y el precio público calculado, antes de guardar | P0 |
| FEE-5 | Cambiar el porcentaje de una moneda cambia el precio público de **todas** las categorías en esa moneda: el panel pide confirmación mostrando el efecto (ej.: "+1,2 % en todos los precios en USD"), aplica solo a órdenes nuevas, queda en la auditoría e invalida la caché de la página | P0 |
| FEE-6 | Cada línea de la orden guarda el precio base, el precio público cobrado y el porcentaje usado | P0 |
| FEE-7 | Reembolsos: se reembolsa el importe que pagó el cliente, según la política de cancelación. La comisión no devuelta por Stripe es el costo que la amortización busca cubrir | P0 |
| FEE-8 | Prueba unitaria de la fórmula con casos en MXN y USD, con redondeo y con valores límite del porcentaje | P0 |

Aproximación conocida: la parte fija de la comisión es por transacción, no por persona; al repartirla en el porcentaje, una compra pequeña paga de más y una grande de menos. Se acepta para el MVP.

### 6.11 Cuenta, voucher y correos

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| ACC-1 | "Mis reservas": próximas y pasadas, con detalle y acciones permitidas (cancelar si está en ventana) | P0 |
| ACC-2 | Voucher en PDF con código de reserva, tour, fecha y hora, participantes por categoría, punto de encuentro, indicaciones de llegada y advertencias | P0 |
| ACC-3 | Los invitados acceden a la confirmación y al voucher con un **enlace con token no adivinable** (nunca con el id de la orden) | P0 |
| ACC-4 | Datos del checkout: nombre, correo y teléfono de contacto; mínimo y máximo de personas por reserva según PRC-6 | P0 |
| ACC-5 | Casilla de aceptación de términos y condiciones en el checkout; se guarda con fecha | P0 |
| EML-1 | Correo de confirmación con voucher | P0 |
| EML-2 | Correos de cancelación y de reembolso | P0 |
| EML-3 | Aviso interno por correo al equipo por cada reserva nueva | P0 |
| EML-4 | Correo al cliente si el pago llega sin cupo (PAY-10) | P0 |
| CAL-1 | **Añadir al calendario:** la página de confirmación, el detalle de "Mis reservas" y el correo de confirmación ofrecen "Añadir al calendario": un enlace a Google Calendar por reserva y un archivo `.ics` (Apple Calendar, Outlook y otros) con todas las reservas confirmadas de la orden. El evento lleva el nombre del tour, la fecha y hora de inicio, el punto de encuentro, el código de reserva, los participantes y las indicaciones de llegada, con un aviso 24 h antes; nunca incluye precios. Se sirve por el enlace con token de la orden (ACC-3), sin cuentas ni certificados | P0 |

### 6.12 Transversales

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| I18-1 | Interfaz y contenido en ES y EN; si falta una traducción, se muestra la del otro idioma | P0 |
| SEO-1 | Página del tour renderizada en servidor, sitemap y datos estructurados (`Product`, `Offer`) | P0 |
| LEG-1 | Términos, privacidad, cancelación y reembolso, cookies, con banner de consentimiento; el texto se edita desde el panel (ADM-24) | P0 |
| CON-1 | Página de contacto y enlace de WhatsApp configurable desde los ajustes del sitio (ADM-26) | P0 |
| ANA-1 | Analítica básica de embudo: vista del tour, inicio de pago, pago completado | P0 |

### 6.13 Solicitud de factura (provisional, mientras se define el sistema de facturación)

El viajero elige si quiere factura y envía sus datos fiscales; el equipo la emite a mano fuera del sistema. No se integra ningún proveedor en el MVP.

| ID | Requisito | Prioridad |
|----|-----------|-----------|
| FAC-1 | La página de confirmación y el correo de confirmación incluyen "Solicitar factura": un formulario con razón social, RFC, régimen fiscal, código postal fiscal, uso de CFDI y correo para recibirla | P0 |
| FAC-2 | Al enviar, el sistema manda un correo al buzón interno de facturación con esos datos, el código de reserva, la fecha, el total y la moneda pagados | P0 |
| FAC-3 | Los datos fiscales **no se guardan** en la base de datos; solo se registra que la factura fue solicitada y cuándo (`factura_solicitada_en`) para evitar solicitudes duplicadas | P0 |
| FAC-4 | El texto del formulario indica el plazo para solicitar la factura (por definir con un contador) y que el precio ya incluye impuestos | P0 |
| FAC-5 | El formulario valida el formato del RFC y limita el envío por reserva y por IP | P0 |

## 7. Flujos clave

### Flujo de reserva

```text
Página del tour → fecha → hora → participantes → Agregar al carrito → Carrito → Pagar
  → Checkout (datos, términos, advertencias; el servidor revalida precios y cupo)
  → API: crear orden (pendiente) + bloqueo de cupo (35 min) + sesión de Stripe (vence en 30 min)
  → Pago en Stripe
  → Webhook: valida pago, monto y moneda → orden = confirmada, bloqueo → reserva, correos
  → Página de confirmación (enlace con token)
```

Rutas de fallo:
- El pago falla o el usuario abandona: la sesión expira, la orden pasa a `expirada` y el cupo se libera.
- Pago tardío con bloqueo vencido: se intenta bloquear de nuevo; si no hay cupo, `pagada_sin_cupo` y reembolso automático (PAY-10).

### Flujo de cambio de precio

```text
Admin edita precio (base, por salida o porcentaje) → confirma aviso "solo aplica a reservas nuevas"
  → API guarda el cambio + auditoría → la página muestra el nuevo precio
  → Quien ya tenía una selección ve un aviso de cambio → las reservas pagadas no cambian
```

### Estados

- **Orden:** `pendiente` → `confirmada` | `expirada` | `pagada_sin_cupo` (→ reembolsada); `confirmada` → `cancelada`.
- **Tour reservado (`order_item`):** `confirmado` → `cancelado`. El dinero devuelto se registra en `refund`.

## 8. Arquitectura

```text
Navegador ──►  Laravel (Blade + Livewire)  ──►  MySQL
                  │  ▲
                  │  └── Webhooks de Stripe
                  ▼
        API de Stripe, SMTP (correo), disco (imágenes)
```

| Aspecto | Decisión | Motivo |
|---------|----------|--------|
| Front y backend | **Laravel** con Blade y Livewire (y Alpine para la interacción ligera), en un solo proyecto | El VPS tiene cPanel, PHP 8.4 y MySQL, y no hay acceso root (no se puede instalar Docker ni procesos permanentes). Blade renderiza en servidor, bueno para SEO |
| Base de datos | MySQL con Eloquent y migraciones de Laravel; bloqueo de fila (`lockForUpdate`) para el cupo | Es lo que ofrece el VPS |
| Auth | Autenticación de Laravel (sesión, verificación de correo, recuperación); Socialite para Google y Facebook | Sin dependencia de un proveedor externo |
| Roles | Catálogo `rol` (customer / staff / admin) y políticas o middleware de Laravel | Autorización en el servidor |
| Pagos | Stripe Checkout + webhooks con el SDK `stripe-php`, solo tarjeta en el MVP | Menor carga PCI; el flujo ya se validó con Stripe real en el prototipo |
| Archivos | Disco local del servidor con `storage:link` | Sin servicio adicional |
| Panel admin | Rutas `/admin` en el mismo proyecto, protegidas por rol; se evalúa Filament para acelerar el CRUD | Una sola base de código |
| Correo | Mail de Laravel por SMTP (ZeptoMail) | Ya hay una cuenta configurada |
| Hosting | VPS con cPanel: el `public/` del proyecto como raíz del sitio, `.env` fuera del directorio público, despliegue por Git de cPanel o por `rsync` | Es lo que hay disponible |
| Observabilidad | Registro de Laravel y alertas de errores (Sentry o similar), panel de Stripe | Los flujos de dinero necesitan visibilidad |
| Tareas periódicas | El programador de Laravel (`schedule:run`) con una tarea de cron de cPanel cada minuto: expirar bloqueos y órdenes, reintentar correos, conciliación con Stripe (PAY-11) | cPanel ofrece cron, no procesos permanentes |

## 9. Modelo de datos (alto nivel)

La tabla `tour` ya existe aunque el MVP tenga un solo tour, y las órdenes ya usan `order_item`, para que la Fase 2 agregue más tours, carrito y niveles sin migrar tablas de dinero.

| Entidad | Campos clave |
|---------|--------------|
| `tour` | id, slug, estado, zona_horaria, traducciones (nombre, descripción, incluye / no incluye), duración, idiomas, ubicación, punto_encuentro, indicaciones_llegada (ES/EN), horas_cancelación, horas_límite_reserva, mín_y_máx_personas, requiere_adulto, es_recomendado, orden_recomendacion |
| `tour_media` | tour_id, url, posición, alt |
| `participant_category` | id, tour_id, nombre (ES/EN), edad_desde, edad_hasta, es_nacional, ocupa_cupo, es_referencia_desde, posición, activa |
| `category_price` | category_id, moneda (MXN/USD), precio_base (entero, unidad menor) |
| `departure` | id, tour_id, starts_at, capacidad, estado (`abierta` / `cerrada` / `cancelada`) |
| `departure_price` | departure_id, category_id, moneda, precio_base (reemplaza al base) |
| `fee_amortization_config` | moneda (única), porcentaje_pb (puntos base), regla_redondeo, updated_by, updated_at |
| `tour_warning` | tour_id, tipo, texto (ES/EN), monto y moneda opcionales, requiere_aceptación, posición |
| `order` | id, token_público, código_reserva, user_id nullable, nombre / correo / teléfono de contacto, estado, total, moneda, términos_aceptados_en, factura_solicitada_en, stripe_session_id |
| `payment` | order_id, stripe_payment_intent_id, monto, moneda, estado (una orden puede tener varios pagos) |
| `order_item` | order_id, departure_id, estado, subtotal (una fila por reserva del carrito) |
| `order_item_line` | order_item_id, category_id, nombre copiado, cantidad, precio_base, precio_público, porcentaje_pb (copia al comprar) |
| `order_warning_ack` | order_id, texto copiado, monto, aceptada_en |
| `capacity_hold` | departure_id, order_id, personas, expires_at |
| `payment_event` | stripe_event_id (único), tipo, processed_at |
| `refund` | id, order_id, order_item_id nullable, payment_id, monto, moneda, estado, stripe_refund_id, clave_idempotencia, motivo |
| `price_history` | entidad (precio de categoría, de salida o porcentaje), id, moneda, anterior, nuevo, changed_by, changed_at |
| `audit_log` | actor, acción, entidad, antes/después, fecha |
| `page` | id, slug (único), estado (`borrador` / `publicado`), es_legal, updated_by, updated_at |
| `page_traduccion` | page_id, idioma, título, cuerpo |
| `site_setting` | clave (única), valor (texto), updated_by, updated_at |
| `users` | tabla de usuarios de Laravel, ampliada con rol_id (catálogo `rol`: `customer` / `staff` / `admin`), idioma, activo |

Los importes se guardan como enteros en la unidad menor de la moneda; los porcentajes, en puntos base. Las líneas de la orden guardan copia de los precios al momento de la compra.

**Convenciones de migraciones** (ver [AGENTS.md](../AGENTS.md)): tablas en singular; sin columnas ENUM, así que los estados y tipos de este documento (estado de orden, de salida y de tour; tipo de advertencia; rol; moneda) son columnas VARCHAR con FK a tablas de catálogo (ej.: `estado_orden`, `estado_salida`, `moneda`, `rol`); sin columnas JSON para datos relacionales, por lo que las traducciones ES/EN van en tablas `*_traduccion` con FK a un catálogo de idiomas; los catálogos usan `activo BOOLEAN DEFAULT TRUE` en lugar de `deleted_at`.

Fase 2: `destination`, `category`, `tour_level` (con migración que crea un nivel por defecto por tour), `cart` y `cart_item`.

## 10. Requisitos no funcionales

| Área | Objetivo |
|------|----------|
| Rendimiento | LCP < 2,5 s en 4G móvil para la página del tour; p95 de la API < 300 ms en lecturas |
| Disponibilidad | 99,5 % mensual en el flujo de pago |
| Seguridad | OWASP top 10; middleware, políticas y Form Requests de Laravel en cada ruta; límite de peticiones (`throttle`) en auth y bloqueos de cupo; secretos solo en variables de entorno; firma verificada en webhooks; rutas admin protegidas por rol en servidor |
| Privacidad | Consentimiento de cookies; exportación y borrado de datos bajo solicitud; retención mínima de datos personales (plazos por definir con asesoría legal) |
| Accesibilidad | WCAG 2.1 AA en el flujo de reserva |
| Concurrencia | Cambios de capacidad en transacción con bloqueo de fila sobre la salida; transiciones de estado condicionales; reembolsos con clave de idempotencia |
| Pruebas | Unitarias en precios, amortización y capacidad; e2e del flujo completo con Stripe en modo de prueba (la prueba de carga y de concurrencia real queda descartada el 2026-11-28) |

## 11. Métricas de éxito

| Métrica | Objetivo (primeros 90 días tras el lanzamiento) |
|---------|--------------------------------------------------|
| Conversión del checkout (inicio de pago → pagado) | ≥ 40 % |
| Conversión del sitio (visita → pagado) | ≥ 1,5 % |
| Reservas sobrevendidas | 0 |
| Tasa de éxito de pagos | ≥ 95 % |
| Reembolsos en ventana procesados automáticamente | 100 % |
| Tiempo para configurar el tour (categorías, precios, salidas, advertencias) | < 45 min, sin ayuda de desarrollo |

Las métricas se miden con ANA-1. Los objetivos son provisionales hasta tener tráfico real.

## 12. Hitos (sugeridos)

| Fase | Entregable | Esfuerzo (1–2 desarrolladores) |
|------|------------|--------------------------------|
| M0 | Repositorio, proyecto Laravel base, entorno local con Docker, comprobación de límites del cPanel, cuenta de Stripe en modo de prueba, trámite de la app de Meta, base del sistema de diseño | 1 semana |
| M1 | Página del tour, admin del tour / categorías / medios, campos ES/EN | 2–3 semanas |
| M2 | Salidas (con lote), precios por categoría y por salida, dos monedas, amortización, advertencias, auditoría | 3 semanas |
| M3 | Carrito simple, bloqueos, auth (formulario), checkout, webhooks, órdenes, correos | 3–4 semanas |
| M4 | Cuenta y voucher, cancelaciones y reembolsos, reprogramación, admin de reservas y equipo, SEO, páginas legales, contacto, analítica | 3 semanas |
| M5 | Endurecimiento, conciliación, pruebas e2e y de carga, UAT, lanzamiento | 2 semanas |

Total estimado: **14 a 16 semanas**.

## 13. Riesgos

| Riesgo | Impacto | Mitigación |
|--------|---------|-----------|
| Pago que llega con el bloqueo vencido | Sobreventa | Bloqueo mayor que la sesión de Stripe, expirar la sesión por API, pago tardío con reembolso automático (CRT-4, PAY-10) |
| Webhooks perdidos, duplicados o concurrentes | Pagado sin confirmar, o doble procesamiento | Registro del evento y procesamiento en una transacción, validación de monto, conciliación periódica (PAY-3, PAY-11) |
| Doble reembolso | Pérdida de dinero | Bloqueo de fila e idempotencia (REF-3) |
| Cambiar el porcentaje mueve todos los precios de una moneda | Precios inesperados | Confirmación con efecto visible (FEE-5); aviso de cambio de precio (CRT-6) |
| Tarifas de Stripe cambian | Margen erosionado | El admin ajusta el porcentaje de amortización por moneda sin desarrollo |
| Error humano al cambiar precios | Ventas a precio incorrecto | Confirmación, historial y auditoría |
| Muchas combinaciones de precios (categorías × monedas × fechas) | Carga operativa y errores | Edición en lote al generar salidas (PRC-3); vista del precio público al editar (FEE-4) |
| Tarifa nacional usada sin derecho | Pérdida de ingreso | Advertencia con aceptación y verificación al abordar (PRC-7) |
| Dos monedas con precios fijos | Desfase frente al tipo de cambio; la cuenta de Stripe puede aplicar comisiones al cobrar en otra moneda | Revisión periódica de precios; confirmar con Stripe las monedas y comisiones antes del lanzamiento (Q7) |
| Revisión de la app de Meta (Facebook) | Retraso del lanzamiento | Iniciar el trámite en M0 (AUTH-8) |
| Límites del cPanel sin root (memoria, procesos, tiempo de ejecución) | Lentitud o cortes | Laravel nativo en PHP; cron en lugar de procesos permanentes; comprobar los límites reales antes del despliegue |
| Directorio público mal configurado en cPanel | Exposición de `.env` y secretos | La raíz del sitio es `public/`; `.env` fuera del directorio público; revisión antes de cada despliegue |
| Impuestos y facturación (CFDI) | Exposición legal si hay obligación de facturar desde la primera venta | Solicitud de factura por correo en el MVP (6.13); validar plazo y obligaciones con un contador; elegir proveedor en la Fase 2 (Q5) |
| Contracargos | Pérdida de ingreso | Aviso al admin (PAY-12); evidencia con voucher y aceptación de términos |
| Migrar a varios tours, carrito y niveles en la Fase 2 | Retrabajo | Modelo de datos preparado desde el MVP (sección 9) |

## 14. Decisiones tomadas y preguntas abiertas

### Decisiones tomadas

| Tema | Decisión |
|------|----------|
| Alcance del MVP | Portada con tarjetas de tours y marca de recomendado; cada tour con un solo nivel; carrito simple en la sesión del servidor; sin filtros ni búsqueda |
| Portada | Mejor UX que abrir directo el tour: tarjetas con recomendados primero, y la página del tour en `/[idioma]/tours/[slug]` |
| Inventario | Propio; sin proveedores externos |
| Alcance de venta | Solo el tour; sin hoteles, sin transporte ni recogida |
| Tipos de tour (niveles PLUS / VIP / DELUXE) | Fase 2 |
| Precios | Por categoría de viajero (adulto, niño, infante, nacional) y por moneda; configurables por fecha |
| Monedas | MXN y USD, con precio fijo definido en cada una |
| Impuestos | El precio público incluye todas las tasas e impuestos |
| Comisión de Stripe | Absorbida en el precio público; el cliente ve un solo precio |
| Registro | Formulario, Google y Facebook |
| Equipo | 1 administrador y 3 empleados |
| Compra como invitado | Permitida |
| Ventana de cancelación | 24 h por defecto, como en la referencia |
| Tecnología | **Laravel en el VPS con cPanel** (decidido el 2026-11-26: sin acceso root, MySQL y PHP 8.4 disponibles). El prototipo en Node queda como referencia |
| ORM | Eloquent y migraciones de Laravel |
| Registro social | Google y Facebook quedan fuera del MVP (decidido el 2026-11-28); el MVP usa correo y contraseña |
| Pruebas de concurrencia | La prueba de carga y concurrencia real en el límite de cupo queda descartada (decidido el 2026-11-28); el bloqueo de filas se cubre con pruebas automáticas |
| Facturación | MVP: el viajero solicita factura por formulario y los datos llegan por correo al equipo (emisión manual). Fase 2: sistema integrado; candidatos FackT, Facturama y CONTPAQi (sin cuenta con ninguno todavía) |

### Preguntas abiertas

**Antes del lanzamiento (no bloquean el desarrollo)**

| # | Pregunta | Valor por defecto |
|---|----------|-------------------|
| Q5 | ¿Qué plazo y qué reglas aplican para facturar, y basta con la emisión manual del MVP (6.13)? | Solicitud por formulario y correo en el MVP (FAC-1 a FAC-5); sistema de facturación en Fase 2. Validar plazo y obligaciones con un contador |
| Q7 | El desarrollo usa el modo de prueba. Antes del lanzamiento: ¿la cuenta activada cobra en USD además de MXN y con qué moneda de liquidación? Investigado: Stripe convierte automáticamente si la moneda de cobro difiere de la de liquidación; mínimos de cobro MXN 10 y USD 0,50; la lista de monedas por país no se pudo leer | Probar una sesión en USD en el sandbox y confirmar en el Dashboard de la cuenta activada. Se asume liquidación en MXN |
| Q8 | Tarifas públicas de Stripe México (página de precios, sin IVA): tarjeta nacional 3,6 % + MXN 3,00; tarjeta internacional +0,5 %; conversión de moneda +2 % si es obligatoria; disputa recibida MXN 150. Los porcentajes son configurables (FEE-1) | Valores de partida estimados, sin IVA: MXN ≈ 4,3 % (mezcla con tarjetas internacionales) y USD ≈ 6,3 % (con conversión a MXN). Confirmar con la cuenta real y con un contador el tratamiento del IVA de la comisión |
| Q12 | ¿Plazo máximo de reembolso de Stripe para tarjetas? La documentación de reembolsos no menciona ningún límite, pero tampoco lo descarta; hay reservas con meses de anticipación | Confirmar con soporte de Stripe antes del lanzamiento |

**Tienen un valor por defecto seguro**

| # | Pregunta | Valor por defecto |
|---|----------|-------------------|
| ~~Q1~~ | ~~¿Next.js o React SPA?~~ **Resuelta:** Laravel con Blade y Livewire, renderizado en servidor | Laravel |
| Q2 | ¿Otros mercados o idiomas además de ES + EN? | No |
| Q10 | ¿Qué significa "nacional" (nacionalidad o residencia) y cómo se verifica? | Declaración del cliente, advertencia aceptada y verificación de identificación al abordar |
| Q11 | ¿Los infantes ocupan cupo? | Sí; configurable por categoría |
| Q13 | ¿Una reprogramación puede cambiar de tour? | Solo otra salida del mismo tour |
| Q14 | ¿Qué pueden hacer los 3 empleados? | Lo descrito en AUTH-5 |
| Q15 | ¿Cuántas personas máximo por reserva y mínimo de adultos? | Mínimo 1 adulto; máximo configurable |

**Para la Fase 2**

| # | Pregunta |
|---|----------|
| Q9 | Con varios niveles a la misma hora, ¿la capacidad es compartida (mismo grupo o guía) o independiente por nivel? |
| Q16 | ¿Qué proveedor de facturación (FackT, Facturama, CONTPAQi) y con qué integración con los pagos? |

## 15. Checklist de lanzamiento

- [ ] Claves live de Stripe, endpoint de webhook registrado y firma verificada en producción; cuenta habilitada en MXN y USD
- [ ] Porcentajes de amortización reales definidos y probados en ambas monedas
- [ ] Páginas legales publicadas; consentimiento de cookies funcionando
- [ ] El flujo de reserva pasa e2e en modo de prueba de Stripe, incluyendo expiración, pago tardío sin cupo, reembolso total, parcial y fallido (`refund.failed`)
- [ ] Un administrador configura el tour con categorías y precios por fecha, y lo publica sin ayuda de desarrollo
- [ ] Un empleado edita el tour en borrador y reprograma una reserva, pero no puede publicar, cambiar precios ni reembolsar
- [ ] El historial de precios registra el cambio y las reservas previas conservan su precio
- [ ] El precio público se calcula bien en MXN y USD y el cliente solo ve ese precio
- [ ] Registro con formulario funcionando en producción (Google y Facebook: Fase 2)
- [ ] Una advertencia de costo en el sitio y la advertencia de tarifa nacional se muestran en la página, checkout y voucher, y exigen aceptación
- [ ] La conciliación con Stripe corre y corrige una orden pendiente de prueba
- [ ] El formulario "Solicitar factura" envía los datos al buzón interno, sin guardarlos en la base de datos, y no permite duplicados por reserva
- [ ] Sitemap enviado; datos estructurados validados; analítica de embudo registrando eventos
- [ ] Alertas de errores (Sentry o similar) en fallos de webhooks y pagos
- [ ] Copias de seguridad de la base de datos activas y una restauración probada
