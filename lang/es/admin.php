<?php

return [
    'panel' => [
        'brand' => 'Tours',
        'language' => 'English',
    ],

    'nav' => [
        'catalogue' => 'Catálogo',
        'audit' => 'Auditoría',
        'tours' => 'Tours',
        'audit_log' => 'Registro de auditoría',
        'price_history' => 'Historial de precios',
        'amortization' => 'Amortización de comisión',
    ],

    'tour' => [
        'singular' => 'Tour',
        'plural' => 'Tours',
        'content' => 'Contenido',
        'schedule' => 'Programación',
        'featured' => 'Recomendado',
        'translations_es' => 'Contenido en español',
        'translations_en' => 'Contenido en inglés',
    ],

    'fields' => [
        'slug' => 'Identificador (slug)',
        'status' => 'Estado',
        'name' => 'Nombre',
        'summary' => 'Resumen',
        'description' => 'Descripción',
        'includes' => 'Qué incluye',
        'excludes' => 'Qué no incluye',
        'location' => 'Ubicación',
        'meeting_point' => 'Punto de encuentro',
        'arrival_instructions' => 'Indicaciones de llegada',
        'timezone' => 'Zona horaria',
        'duration_minutes' => 'Duración (minutos)',
        'booking_cutoff_hours' => 'Límite de reserva (horas)',
        'cancellation_hours' => 'Ventana de cancelación (horas)',
        'min_people' => 'Mínimo de personas',
        'max_people' => 'Máximo de personas',
        'requires_adult' => 'Requiere al menos un adulto',
        'is_featured' => 'Recomendado',
        'featured_order' => 'Orden de recomendación',
        'languages' => 'Idiomas del tour',
        'image' => 'Imagen',
        'position' => 'Posición',
        'alt_es' => 'Texto alternativo (ES)',
        'alt_en' => 'Texto alternativo (EN)',
        'age_from' => 'Edad desde',
        'age_to' => 'Edad hasta',
        'is_national' => 'Tarifa nacional',
        'occupies_capacity' => 'Ocupa cupo',
        'is_reference_from' => 'Categoría de referencia para "desde"',
        'active' => 'Activa',
        'type' => 'Tipo',
        'text_es' => 'Texto (ES)',
        'text_en' => 'Texto (EN)',
        'amount' => 'Monto',
        'currency' => 'Moneda',
        'requires_acceptance' => 'Requiere aceptación',
        'starts_at' => 'Fecha y hora de inicio',
        'capacity' => 'Capacidad',
        'remaining' => 'Cupo restante',
        'actor' => 'Actor',
        'action' => 'Acción',
        'entity' => 'Entidad',
        'entity_id' => 'ID de entidad',
        'before' => 'Antes',
        'after' => 'Después',
        'old_value' => 'Valor anterior',
        'new_value' => 'Valor nuevo',
        'changed_by' => 'Modificado por',
        'changed_at' => 'Fecha del cambio',
        'created_at' => 'Fecha',
        'percentage_bp' => 'Porcentaje (puntos base)',
        'rounding_rule' => 'Regla de redondeo',
    ],

    'status' => [
        'borrador' => 'Borrador',
        'publicado' => 'Publicado',
        'archivado' => 'Archivado',
    ],

    'departure_status' => [
        'abierta' => 'Abierta',
        'cerrada' => 'Cerrada',
        'cancelada' => 'Cancelada',
    ],

    'rounding' => [
        'ceil' => 'Hacia arriba',
        'floor' => 'Hacia abajo',
        'round' => 'Al más cercano',
    ],

    'publish' => [
        'missing_prices' => 'al menos una categoría activa con precio base en MXN y USD',
        'missing_image' => 'al menos una imagen',
        'missing_departure' => 'al menos una salida futura',
        'blocked' => 'No se puede publicar el tour: falta :missing.',
    ],

    'forbidden' => 'No tienes permiso para realizar esta acción.',
    'saved' => 'Cambios guardados.',

    'actions' => [
        'save' => 'Guardar',
        'cancel' => 'Cancelar',
        'delete' => 'Eliminar',
        'edit' => 'Editar',
        'create' => 'Crear',
        'preview' => 'Vista previa',
        'prices' => 'Precios',
        'generate' => 'Generar',
        'close' => 'Cerrar',
        'open' => 'Abrir',
        'add_defaults' => 'Agregar categorías por defecto',
        'departure_prices' => 'Precios de la salida',
    ],

    'tours' => [
        'delete_blocked' => 'El tour tiene reservas y no se puede eliminar; archívalo en su lugar.',
        'deleted' => 'Tour eliminado.',
        'created' => 'Tour creado. Completa el contenido y configura precios y salidas.',
        'updated' => 'Tour actualizado.',
    ],

    'prices' => [
        'title' => 'Precios base por categoría',
        'heading' => 'Precios de :tour',
        'base' => 'Precio base (:currency)',
        'public' => 'Precio público',
        'confirmation' => 'El cambio aplica solo a reservas nuevas.',
        'saved' => 'Precios actualizados.',
        'no_categories' => 'Este tour aún no tiene categorías. Agrega categorías primero.',
        'override_hint' => 'Deja vacío para usar el precio base.',
        'departure_heading' => 'Precios de la salida :date',
    ],

    'amortization' => [
        'title' => 'Amortización de la comisión',
        'heading' => 'Amortización por moneda',
        'intro' => 'El porcentaje se absorbe en el precio público y aplica solo a reservas nuevas.',
        'percentage' => 'Porcentaje (puntos base, 0 a 9999)',
        'confirmation' => 'El cambio aplica solo a reservas nuevas e invalida la caché del sitio.',
        'effect' => '+:percent % en todos los precios en :currency',
        'saved' => 'Amortización actualizada.',
    ],

    'departures' => [
        'title' => 'Salidas',
        'month' => 'Mes',
        'all_months' => 'Todos los meses',
        'batch' => 'Generar salidas',
        'from' => 'Desde',
        'to' => 'Hasta',
        'weekdays' => 'Días de la semana',
        'times' => 'Horas de inicio (zona horaria del tour)',
        'times_hint' => 'Separa las horas con comas, por ejemplo 05:00, 08:00.',
        'capacity' => 'Capacidad',
        'override_mxn' => 'Precio MXN opcional',
        'override_usd' => 'Precio USD opcional',
        'capacity_below_booked' => 'No se puede reducir la capacidad por debajo de :booked personas ya reservadas o bloqueadas.',
        'batch_result' => 'Salidas creadas: :created. Omitidas por existir: :skipped.',
        'created' => 'Salida creada.',
        'updated' => 'Salida actualizada.',
        'closed' => 'Salida cerrada.',
        'opened' => 'Salida abierta.',
        'delete_blocked' => 'La salida tiene reservas o bloqueos y no se puede eliminar.',
        'deleted' => 'Salida eliminada.',
        'invalid_time' => 'Hora inválida: :time',
        'invalid_range' => 'La fecha final debe ser igual o posterior a la inicial.',
    ],

    'weekdays' => [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ],

    'categories' => [
        'title' => 'Categorías de viajero',
        'defaults' => 'Agregar categorías por defecto',
        'defaults_exist' => 'El tour ya tiene categorías.',
        'defaults_added' => 'Categorías por defecto agregadas.',
        'created' => 'Categoría creada.',
        'updated' => 'Categoría actualizada.',
        'deleted' => 'Categoría eliminada.',
        'age_invalid' => 'La edad hasta debe ser mayor o igual a la edad desde.',
    ],

    'warnings' => [
        'title' => 'Advertencias',
        'created' => 'Advertencia creada.',
        'updated' => 'Advertencia actualizada.',
        'deleted' => 'Advertencia eliminada.',
    ],

    'media' => [
        'title' => 'Imágenes',
        'created' => 'Imagen agregada.',
        'updated' => 'Imagen actualizada.',
        'deleted' => 'Imagen eliminada.',
    ],

    'audit' => [
        'title' => 'Registro de auditoría',
        'empty' => 'Sin registros.',
    ],

    'price_history' => [
        'title' => 'Historial de precios',
        'fee' => 'Porcentaje de amortización',
        'category_price' => 'Precio de categoría',
        'departure_price' => 'Precio de salida',
    ],

    'bookings' => [
        'singular' => 'Reserva',
        'plural' => 'Reservas',
        'yes' => 'Sí',
        'no' => 'No',
        'empty' => 'Sin registros.',

        'sections' => [
            'booking' => 'Reserva',
            'items' => 'Salidas reservadas',
            'payments' => 'Pagos',
            'refunds' => 'Reembolsos',
            'warnings' => 'Advertencias aceptadas',
            'audit' => 'Auditoría de la reserva',
        ],

        'fields' => [
            'booking_code' => 'Código de reserva',
            'contact_name' => 'Nombre de contacto',
            'contact_email' => 'Correo de contacto',
            'contact_phone' => 'Teléfono de contacto',
            'state' => 'Estado',
            'total' => 'Total',
            'currency' => 'Moneda',
            'tours' => 'Tours',
            'first_departure' => 'Primera salida',
            'created_at' => 'Fecha de creación',
            'terms_accepted_at' => 'Términos aceptados',
            'invoice_requested' => 'Factura solicitada',
            'departure_date' => 'Fecha de salida',
            'departure' => 'Salida',
            'amount' => 'Monto',
            'payment_intent' => 'Payment intent',
            'reason' => 'Motivo',
            'accepted_at' => 'Aceptada',
            'warning_text' => 'Texto de la advertencia',
            'actor' => 'Actor',
            'action' => 'Acción',
            'details' => 'Detalle',
            'participants' => 'Participantes',
            'subtotal' => 'Subtotal',
            'base_prices' => 'Precio base y amortización',
            'refund_amount' => 'Monto a reembolsar',
            'destination_departure' => 'Salida destino',
            'refund_attention' => 'Reembolsos por atender',
            'each' => 'c/u',
        ],

        'order_status' => [
            'pendiente' => 'Pendiente',
            'confirmada' => 'Confirmada',
            'expirada' => 'Expirada',
            'pagada_sin_cupo' => 'Pagada sin cupo',
            'reembolsada' => 'Reembolsada',
            'cancelada' => 'Cancelada',
        ],

        'item_status' => [
            'pendiente' => 'Pendiente',
            'confirmado' => 'Confirmado',
            'cancelado' => 'Cancelado',
        ],

        'refund_status' => [
            'pendiente' => 'Pendiente',
            'completado' => 'Completado',
            'fallido' => 'Fallido',
        ],

        'payment_status' => [
            'pendiente' => 'Pendiente',
            'pagado' => 'Pagado',
            'fallido' => 'Fallido',
            'reembolsado' => 'Reembolsado',
        ],

        'filters' => [
            'from' => 'Desde',
            'until' => 'Hasta',
        ],

        'actions' => [
            'view' => 'Ver',
            'cancel_item' => 'Cancelar salida',
            'reschedule' => 'Reprogramar',
        ],

        'refund' => [
            'action' => 'Reembolsar',
            'heading' => 'Reembolso manual',
            'description' => 'El reembolso se emite en la moneda original del cobro.',
            'submit' => 'Reembolsar',
            'available' => 'Disponible para reembolsar: :amount',
            'failed' => 'No se pudo reembolsar',
            'done' => 'Reembolso registrado.',
            'attention' => 'Reembolso fallido',
            'attention_hint' => 'Hay reembolsos fallidos en esta reserva. Revísalos en Stripe antes de reintentar.',
        ],

        'cancel' => [
            'heading' => 'Cancelar salida de la reserva',
            'description' => 'La salida se libera y el importe se reembolsa según la política.',
            'submit' => 'Cancelar salida',
            'operator' => 'Cancelada por el operador',
            'operator_hint' => 'La cancelación por el operador reembolsa siempre el subtotal completo, sin importar la ventana.',
            'amount_hint' => 'Fuera de la ventana el reembolso es completo; dentro de la ventana eliges entre 0 y el subtotal.',
            'default_reason' => 'Cancelación administrativa',
            'failed' => 'No se pudo cancelar la salida',
            'cancelled_refund_failed' => 'Salida cancelada, pero el reembolso falló',
            'done' => 'Salida cancelada.',
        ],

        'reschedule' => [
            'heading' => 'Reprogramar salida',
            'description' => 'Solo se permite mover la reserva a otra salida del mismo tour con el mismo total.',
            'submit' => 'Reprogramar',
            'failed' => 'No se pudo reprogramar',
            'done' => 'Reserva reprogramada.',
            'remaining' => 'cupo :remaining',
        ],

        'csv' => [
            'action' => 'Exportar CSV',
            'booking_code' => 'Código de reserva',
            'state' => 'Estado',
            'created_at' => 'Fecha de creación',
            'contact_name' => 'Nombre de contacto',
            'contact_email' => 'Correo de contacto',
            'contact_phone' => 'Teléfono de contacto',
            'tour' => 'Tour',
            'departure_date' => 'Fecha de salida',
            'departure_time' => 'Hora de salida',
            'participants' => 'Participantes',
            'total' => 'Total',
            'currency' => 'Moneda',
            'refunded_total' => 'Total reembolsado',
        ],

        'errors' => [
            'amount_invalid' => 'El monto debe ser mayor que cero.',
            'reason_required' => 'Escribe un motivo.',
            'request_token_required' => 'Falta el token de la solicitud; vuelve a abrir el formulario.',
            'no_payment' => 'La reserva no tiene un pago aprobado que se pueda reembolsar.',
            'currency_mismatch' => 'El pago no está en la moneda original de la reserva.',
            'exceeds_paid' => 'El reembolso supera lo cobrado. Disponible: :available.',
            'gateway_failed' => 'Stripe rechazó el reembolso. Revisa el reembolso fallido antes de reintentar.',
            'previous_failed' => 'Este intento de reembolso ya falló. Revisa el reembolso fallido y vuelve a abrir el formulario.',
            'outcome_unknown' => 'No se pudo confirmar el resultado del reembolso con Stripe (¿tiempo de espera o error del servidor?). El reembolso quedó pendiente: reintenta con el mismo formulario y no se duplicará.',
            'order_not_cancellable' => 'Solo se pueden cancelar salidas de reservas confirmadas.',
            'item_not_cancellable' => 'La salida ya no está confirmada o fue cancelada.',
            'within_window' => 'La reserva está dentro de la ventana de cancelación; el cliente debe contactar al equipo.',
            'amount_range' => 'El monto debe estar entre 0 y :max.',
            'order_not_reschedulable' => 'Solo se pueden reprogramar reservas confirmadas.',
            'item_not_reschedulable' => 'Solo se pueden reprogramar salidas confirmadas.',
            'same_departure' => 'La salida destino es la misma que la actual.',
            'departure_not_found' => 'La salida destino no existe.',
            'other_tour' => 'La salida destino debe ser del mismo tour.',
            'departure_closed' => 'La salida destino está cerrada.',
            'departure_past' => 'La salida destino ya pasó.',
            'capacity' => 'La salida destino no tiene cupo suficiente.',
            'missing_price' => 'No hay precio para :category en la salida destino.',
            'price_mismatch' => 'El total en la salida destino es :new y el actual es :current; deben ser iguales.',
        ],
    ],

    'team' => [
        'singular' => 'Miembro del equipo',
        'plural' => 'Equipo',

        'roles' => [
            'customer' => 'Cliente',
            'staff' => 'Operador',
            'admin' => 'Administrador',
        ],

        'languages' => [
            'es' => 'Español',
            'en' => 'Inglés',
        ],

        'fields' => [
            'name' => 'Nombre',
            'email' => 'Correo electrónico',
            'role' => 'Rol',
            'active' => 'Activo',
            'inactive' => 'Inactivo',
            'email_verified' => 'Correo verificado',
            'created_at' => 'Fecha de creación',
            'language' => 'Idioma',
        ],

        'filters' => [
            'audience' => 'Vista',
            'audience_team' => 'Equipo',
            'audience_customers' => 'Clientes',
            'audience_all' => 'Todos',
            'all' => 'Todos',
        ],

        'actions' => [
            'create' => 'Crear miembro',
            'save_role' => 'Guardar rol',
            'change_role' => 'Cambiar rol',
            'promote' => 'Promover al equipo',
            'deactivate' => 'Desactivar',
            'reactivate' => 'Reactivar',
            'send_reset' => 'Enviar enlace',
        ],

        'create' => [
            'heading' => 'Nuevo miembro del equipo',
            'description' => 'La cuenta se crea verificada y sin contraseña; la persona recibirá un enlace para elegir la suya.',
        ],

        'change_role' => [
            'heading' => 'Cambiar el rol de :name',
            'description' => 'El cambio se aplica de inmediato. Si deja de ser administrador, perderá el acceso al panel.',
        ],

        'promote' => [
            'heading' => 'Promover a :name al equipo',
            'description' => 'Podrá entrar al panel con el rol elegido y dejará de ser cliente.',
        ],

        'deactivate' => [
            'heading' => 'Desactivar la cuenta de :name',
            'description' => 'Esta persona perderá el acceso al panel y al sitio de inmediato. Podrás reactivarla después.',
        ],

        'reactivate' => [
            'heading' => 'Reactivar la cuenta de :name',
            'description' => 'Recuperará el acceso con el mismo rol que tenía.',
        ],

        'reset' => [
            'heading' => 'Enviar enlace de restablecimiento a :name',
            'description' => 'Se enviará un enlace a :email para que elija una contraseña nueva. Por seguridad no se confirma si el correo se entregó.',
            'neutral' => 'Solicitud registrada',
        ],

        'created' => 'Miembro del equipo creado.',
        'created_hint' => 'Se enviará un enlace a :email para que elija su contraseña.',
        'role_changed' => 'Rol actualizado.',
        'deactivated' => 'Cuenta desactivada.',
        'reactivated' => 'Cuenta reactivada.',

        'errors' => [
            'blocked' => 'No se pudo completar la acción.',
            'own_role' => 'No puedes cambiar tu propio rol.',
            'own_deactivation' => 'No puedes desactivar tu propia cuenta.',
            'last_admin' => 'No se puede dejar el panel sin un administrador activo.',
            'invalid_role' => 'El rol seleccionado no es válido.',
            'invalid_team_role' => 'Un miembro del equipo solo puede tener el rol de operador o administrador.',
            'invalid_language' => 'El idioma seleccionado no es válido.',
            'duplicate_email' => 'Ya existe una cuenta con ese correo electrónico.',
            'invalid_data' => 'Los datos de la cuenta no son válidos.',
            'reset_throttled' => 'Demasiadas solicitudes para esta cuenta. Inténtalo de nuevo en :seconds segundos.',
        ],
    ],
];
