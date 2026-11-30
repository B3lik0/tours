<?php

return [
    'panel' => [
        'brand' => 'Tours',
        'language' => 'Español',
    ],

    'nav' => [
        'catalogue' => 'Catalogue',
        'audit' => 'Audit',
        'tours' => 'Tours',
        'audit_log' => 'Audit log',
        'price_history' => 'Price history',
        'amortization' => 'Fee amortization',
    ],

    'tour' => [
        'singular' => 'Tour',
        'plural' => 'Tours',
        'content' => 'Content',
        'schedule' => 'Schedule',
        'featured' => 'Featured',
        'translations_es' => 'Spanish content',
        'translations_en' => 'English content',
    ],

    'fields' => [
        'slug' => 'Slug',
        'status' => 'Status',
        'name' => 'Name',
        'summary' => 'Summary',
        'description' => 'Description',
        'includes' => 'What is included',
        'excludes' => 'What is not included',
        'location' => 'Location',
        'meeting_point' => 'Meeting point',
        'arrival_instructions' => 'Arrival instructions',
        'timezone' => 'Timezone',
        'duration_minutes' => 'Duration (minutes)',
        'booking_cutoff_hours' => 'Booking cutoff (hours)',
        'cancellation_hours' => 'Cancellation window (hours)',
        'min_people' => 'Minimum people',
        'max_people' => 'Maximum people',
        'requires_adult' => 'Requires at least one adult',
        'is_featured' => 'Featured',
        'featured_order' => 'Featured order',
        'languages' => 'Tour languages',
        'image' => 'Image',
        'position' => 'Position',
        'alt_es' => 'Alt text (ES)',
        'alt_en' => 'Alt text (EN)',
        'age_from' => 'Age from',
        'age_to' => 'Age to',
        'is_national' => 'National rate',
        'occupies_capacity' => 'Occupies capacity',
        'is_reference_from' => 'Reference category for "from" price',
        'active' => 'Active',
        'type' => 'Type',
        'text_es' => 'Text (ES)',
        'text_en' => 'Text (EN)',
        'amount' => 'Amount',
        'currency' => 'Currency',
        'requires_acceptance' => 'Requires acceptance',
        'starts_at' => 'Start date and time',
        'capacity' => 'Capacity',
        'remaining' => 'Remaining capacity',
        'actor' => 'Actor',
        'action' => 'Action',
        'entity' => 'Entity',
        'entity_id' => 'Entity ID',
        'before' => 'Before',
        'after' => 'After',
        'old_value' => 'Previous value',
        'new_value' => 'New value',
        'changed_by' => 'Changed by',
        'changed_at' => 'Changed at',
        'created_at' => 'Date',
        'percentage_bp' => 'Percentage (basis points)',
        'rounding_rule' => 'Rounding rule',
    ],

    'status' => [
        'borrador' => 'Draft',
        'publicado' => 'Published',
        'archivado' => 'Archived',
    ],

    'departure_status' => [
        'abierta' => 'Open',
        'cerrada' => 'Closed',
        'cancelada' => 'Cancelled',
    ],

    'rounding' => [
        'ceil' => 'Round up',
        'floor' => 'Round down',
        'round' => 'Round to nearest',
    ],

    'publish' => [
        'missing_prices' => 'at least one active category with a base price in MXN and USD',
        'missing_image' => 'at least one image',
        'missing_departure' => 'at least one future departure',
        'blocked' => 'The tour cannot be published: missing :missing.',
    ],

    'forbidden' => 'You are not allowed to perform this action.',
    'saved' => 'Changes saved.',

    'actions' => [
        'save' => 'Save',
        'cancel' => 'Cancel',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'create' => 'Create',
        'preview' => 'Preview',
        'prices' => 'Prices',
        'generate' => 'Generate',
        'close' => 'Close',
        'open' => 'Open',
        'add_defaults' => 'Add default categories',
        'departure_prices' => 'Departure prices',
    ],

    'tours' => [
        'delete_blocked' => 'The tour has bookings and cannot be deleted; archive it instead.',
        'deleted' => 'Tour deleted.',
        'created' => 'Tour created. Complete the content and configure prices and departures.',
        'updated' => 'Tour updated.',
    ],

    'prices' => [
        'title' => 'Base prices by category',
        'heading' => 'Prices for :tour',
        'base' => 'Base price (:currency)',
        'public' => 'Public price',
        'confirmation' => 'The change applies to new bookings only.',
        'saved' => 'Prices updated.',
        'no_categories' => 'This tour has no categories yet. Add categories first.',
        'override_hint' => 'Leave blank to use the base price.',
        'departure_heading' => 'Prices for departure :date',
    ],

    'amortization' => [
        'title' => 'Fee amortization',
        'heading' => 'Amortization by currency',
        'intro' => 'The percentage is absorbed into the public price and applies to new bookings only.',
        'percentage' => 'Percentage (basis points, 0 to 9999)',
        'confirmation' => 'The change applies to new bookings only and invalidates the site cache.',
        'effect' => '+:percent % on all :currency prices',
        'saved' => 'Amortization updated.',
    ],

    'departures' => [
        'title' => 'Departures',
        'month' => 'Month',
        'all_months' => 'All months',
        'batch' => 'Generate departures',
        'from' => 'From',
        'to' => 'To',
        'weekdays' => 'Weekdays',
        'times' => 'Start times (tour timezone)',
        'times_hint' => 'Separate times with commas, for example 05:00, 08:00.',
        'capacity' => 'Capacity',
        'override_mxn' => 'Optional MXN price',
        'override_usd' => 'Optional USD price',
        'capacity_below_booked' => 'Capacity cannot be reduced below :booked people already booked or held.',
        'batch_result' => 'Created departures: :created. Skipped as existing: :skipped.',
        'created' => 'Departure created.',
        'updated' => 'Departure updated.',
        'closed' => 'Departure closed.',
        'opened' => 'Departure opened.',
        'delete_blocked' => 'The departure has bookings or holds and cannot be deleted.',
        'deleted' => 'Departure deleted.',
        'invalid_time' => 'Invalid time: :time',
        'invalid_range' => 'The end date must be on or after the start date.',
    ],

    'weekdays' => [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ],

    'categories' => [
        'title' => 'Traveler categories',
        'defaults' => 'Add default categories',
        'defaults_exist' => 'The tour already has categories.',
        'defaults_added' => 'Default categories added.',
        'created' => 'Category created.',
        'updated' => 'Category updated.',
        'deleted' => 'Category deleted.',
        'age_invalid' => 'Age to must be greater than or equal to age from.',
    ],

    'warnings' => [
        'title' => 'Warnings',
        'created' => 'Warning created.',
        'updated' => 'Warning updated.',
        'deleted' => 'Warning deleted.',
    ],

    'media' => [
        'title' => 'Images',
        'created' => 'Image added.',
        'updated' => 'Image updated.',
        'deleted' => 'Image deleted.',
    ],

    'audit' => [
        'title' => 'Audit log',
        'empty' => 'No records.',
    ],

    'price_history' => [
        'title' => 'Price history',
        'fee' => 'Amortization percentage',
        'category_price' => 'Category price',
        'departure_price' => 'Departure price',
    ],

    'bookings' => [
        'singular' => 'Booking',
        'plural' => 'Bookings',
        'yes' => 'Yes',
        'no' => 'No',
        'empty' => 'No records.',

        'sections' => [
            'booking' => 'Booking',
            'items' => 'Booked departures',
            'payments' => 'Payments',
            'refunds' => 'Refunds',
            'warnings' => 'Accepted warnings',
            'audit' => 'Booking audit',
        ],

        'fields' => [
            'booking_code' => 'Booking code',
            'contact_name' => 'Contact name',
            'contact_email' => 'Contact email',
            'contact_phone' => 'Contact phone',
            'state' => 'State',
            'total' => 'Total',
            'currency' => 'Currency',
            'tours' => 'Tours',
            'first_departure' => 'First departure',
            'created_at' => 'Created at',
            'terms_accepted_at' => 'Terms accepted',
            'invoice_requested' => 'Invoice requested',
            'departure_date' => 'Departure date',
            'departure' => 'Departure',
            'amount' => 'Amount',
            'payment_intent' => 'Payment intent',
            'reason' => 'Reason',
            'accepted_at' => 'Accepted at',
            'warning_text' => 'Warning text',
            'actor' => 'Actor',
            'action' => 'Action',
            'details' => 'Details',
            'participants' => 'Participants',
            'subtotal' => 'Subtotal',
            'base_prices' => 'Base price and amortization',
            'refund_amount' => 'Refund amount',
            'destination_departure' => 'Destination departure',
            'refund_attention' => 'Refunds needing attention',
            'each' => 'each',
        ],

        'order_status' => [
            'pendiente' => 'Pending',
            'confirmada' => 'Confirmed',
            'expirada' => 'Expired',
            'pagada_sin_cupo' => 'Paid without capacity',
            'reembolsada' => 'Refunded',
            'cancelada' => 'Cancelled',
        ],

        'item_status' => [
            'pendiente' => 'Pending',
            'confirmado' => 'Confirmed',
            'cancelado' => 'Cancelled',
        ],

        'refund_status' => [
            'pendiente' => 'Pending',
            'completado' => 'Completed',
            'fallido' => 'Failed',
        ],

        'payment_status' => [
            'pendiente' => 'Pending',
            'pagado' => 'Paid',
            'fallido' => 'Failed',
            'reembolsado' => 'Refunded',
        ],

        'filters' => [
            'from' => 'From',
            'until' => 'Until',
        ],

        'actions' => [
            'view' => 'View',
            'cancel_item' => 'Cancel departure',
            'reschedule' => 'Reschedule',
        ],

        'refund' => [
            'action' => 'Refund',
            'heading' => 'Manual refund',
            'description' => 'The refund is issued in the original payment currency.',
            'submit' => 'Refund',
            'available' => 'Available to refund: :amount',
            'failed' => 'Refund could not be created',
            'done' => 'Refund recorded.',
            'attention' => 'Failed refund',
            'attention_hint' => 'This booking has failed refunds. Review them in Stripe before retrying.',
        ],

        'cancel' => [
            'heading' => 'Cancel booking departure',
            'description' => 'The departure is released and the amount is refunded by policy.',
            'submit' => 'Cancel departure',
            'operator' => 'Cancelled by the operator',
            'operator_hint' => 'Operator cancellations always refund the full subtotal, regardless of the window.',
            'amount_hint' => 'Outside the window the refund is full; inside the window choose between 0 and the subtotal.',
            'default_reason' => 'Administrative cancellation',
            'failed' => 'The departure could not be cancelled',
            'cancelled_refund_failed' => 'Departure cancelled, but the refund failed',
            'done' => 'Departure cancelled.',
        ],

        'reschedule' => [
            'heading' => 'Reschedule departure',
            'description' => 'The booking can only move to another departure of the same tour with an equal total.',
            'submit' => 'Reschedule',
            'failed' => 'The booking could not be rescheduled',
            'done' => 'Booking rescheduled.',
            'remaining' => ':remaining seats left',
        ],

        'csv' => [
            'action' => 'Export CSV',
            'booking_code' => 'Booking code',
            'state' => 'State',
            'created_at' => 'Created at',
            'contact_name' => 'Contact name',
            'contact_email' => 'Contact email',
            'contact_phone' => 'Contact phone',
            'tour' => 'Tour',
            'departure_date' => 'Departure date',
            'departure_time' => 'Departure time',
            'participants' => 'Participants',
            'total' => 'Total',
            'currency' => 'Currency',
            'refunded_total' => 'Refunded total',
        ],

        'errors' => [
            'amount_invalid' => 'The amount must be greater than zero.',
            'reason_required' => 'Enter a reason.',
            'request_token_required' => 'The request token is missing; reopen the form.',
            'no_payment' => 'The booking has no approved payment to refund.',
            'currency_mismatch' => 'The payment is not in the original booking currency.',
            'exceeds_paid' => 'The refund exceeds the paid amount. Available: :available.',
            'gateway_failed' => 'Stripe rejected the refund. Review the failed refund before retrying.',
            'previous_failed' => 'This refund attempt already failed. Review the failed refund and reopen the form.',
            'outcome_unknown' => 'The refund result could not be confirmed with Stripe (timeout or server error?). The refund was left pending: retry from the same form and it will not be duplicated.',
            'order_not_cancellable' => 'Only departures of confirmed bookings can be cancelled.',
            'item_not_cancellable' => 'The departure is no longer confirmed or was already cancelled.',
            'within_window' => 'The booking is inside the cancellation window; the customer must contact the team.',
            'amount_range' => 'The amount must be between 0 and :max.',
            'order_not_reschedulable' => 'Only confirmed bookings can be rescheduled.',
            'item_not_reschedulable' => 'Only confirmed departures can be rescheduled.',
            'same_departure' => 'The destination departure is the current one.',
            'departure_not_found' => 'The destination departure does not exist.',
            'other_tour' => 'The destination departure must belong to the same tour.',
            'departure_closed' => 'The destination departure is closed.',
            'departure_past' => 'The destination departure is in the past.',
            'capacity' => 'The destination departure does not have enough capacity.',
            'missing_price' => 'There is no price for :category on the destination departure.',
            'price_mismatch' => 'The destination total is :new and the current total is :current; they must be equal.',
        ],
    ],

    'team' => [
        'singular' => 'Team member',
        'plural' => 'Team',

        'roles' => [
            'customer' => 'Customer',
            'staff' => 'Staff',
            'admin' => 'Administrator',
        ],

        'languages' => [
            'es' => 'Spanish',
            'en' => 'English',
        ],

        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'role' => 'Role',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'email_verified' => 'Email verified',
            'created_at' => 'Created at',
            'language' => 'Language',
        ],

        'filters' => [
            'audience' => 'View',
            'audience_team' => 'Team',
            'audience_customers' => 'Customers',
            'audience_all' => 'All',
            'all' => 'All',
        ],

        'actions' => [
            'create' => 'Create member',
            'save_role' => 'Save role',
            'change_role' => 'Change role',
            'promote' => 'Promote to team',
            'deactivate' => 'Deactivate',
            'reactivate' => 'Reactivate',
            'send_reset' => 'Send link',
        ],

        'create' => [
            'heading' => 'New team member',
            'description' => 'The account is created verified and without a password; the person receives a link to choose their own.',
        ],

        'change_role' => [
            'heading' => 'Change the role of :name',
            'description' => 'The change applies immediately. If they stop being an administrator, they lose access to the panel.',
        ],

        'promote' => [
            'heading' => 'Promote :name to the team',
            'description' => 'They can enter the panel with the chosen role and stop being a customer.',
        ],

        'deactivate' => [
            'heading' => 'Deactivate the account of :name',
            'description' => 'This person loses access to the panel and the site immediately. You can reactivate them later.',
        ],

        'reactivate' => [
            'heading' => 'Reactivate the account of :name',
            'description' => 'They regain access with the same role they had.',
        ],

        'reset' => [
            'heading' => 'Send a reset link to :name',
            'description' => 'A link will be sent to :email so they can choose a new password. For security, delivery is never confirmed.',
            'neutral' => 'Request recorded',
        ],

        'created' => 'Team member created.',
        'created_hint' => 'A link will be sent to :email so they can choose their password.',
        'role_changed' => 'Role updated.',
        'deactivated' => 'Account deactivated.',
        'reactivated' => 'Account reactivated.',

        'errors' => [
            'blocked' => 'The action could not be completed.',
            'own_role' => 'You cannot change your own role.',
            'own_deactivation' => 'You cannot deactivate your own account.',
            'last_admin' => 'The panel cannot be left without an active administrator.',
            'invalid_role' => 'The selected role is not valid.',
            'invalid_team_role' => 'A team member can only have the operator or administrator role.',
            'invalid_language' => 'The selected language is not valid.',
            'duplicate_email' => 'An account with that email already exists.',
            'invalid_data' => 'The account details are not valid.',
            'reset_throttled' => 'Too many requests for this account. Try again in :seconds seconds.',
        ],
    ],
];
