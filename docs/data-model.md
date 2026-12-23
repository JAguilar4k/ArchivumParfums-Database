# Modelo de datos

El esquema está en tercera forma normal (3FN). Este documento describe con todo su detalle las tablas que ya existen y a nivel de relación las que están previstas; cada módulo completa las suyas en el pull request que agrega su migración (ver [Regla para cada migración nueva](#regla-para-cada-migración-nueva)).

Las convenciones de nombres, llaves, fechas, dinero, roles y migraciones están en [database.md](database.md) y no se repiten aquí. Las tablas previstas salen de la sección 7 de [la especificación](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/blob/main/docs/especificacion.md#7-modelo-de-datos-inicial) y sus nombres, del [lenguaje ubicuo](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/blob/main/docs/ubiquitous-language.md).

## Diagrama

Toda tabla de una tienda lleva además `business_id` y su relación con `businesses`; el diagrama dibuja esa relación solo en las tablas de primer nivel para no saturarse. Las líneas punteadas no tienen llave foránea. Las relaciones con tablas todavía previstas describen el diseño de esos módulos y no una restricción ya instalada.

```mermaid
erDiagram
    businesses ||--o{ members : "emplea"
    businesses ||--o{ business_roles : "define"
    business_roles |o--o{ members : "se asigna a"
    businesses ||--o{ customers : "atiende a"
    businesses ||--o{ services : "ofrece"
    businesses ||--o{ business_hours : "abre en"
    businesses ||--o{ perfumes : "vende"
    businesses ||--o{ suppliers : "compra a"
    businesses ||--o{ decant_pack_plans : "ofrece"
    businesses ||--o{ customer_notice_attempts : "registra"
    users ||--o| members : "es personal"
    users ||--o{ customers : "es cliente"
    users ||..o{ personal_access_tokens : "ingresa con"

    members ||--o{ staff_schedules : "atiende en"
    members |o--o{ schedule_blocks : "se bloquea"
    members ||--o| calendar_connections : "conecta"
    customers ||--o{ reviews : "escribe"
    perfumes ||--o{ reviews : "recibe"
    appointments |o--o{ reviews : "da lugar a"
    orders |o--o{ reviews : "da lugar a"
    perfumes ||--o| review_summaries : "se resume en"
    members ||--o{ appointments : "atiende"
    services ||--o{ appointments : "se reserva como"
    services ||--o{ waitlist_entries : "se espera para"
    members |o--o{ waitlist_entries : "se prefiere en"
    customers ||--o{ appointments : "reserva"
    customers ||--o{ waitlist_entries : "se anota en"
    waitlist_entries |o--o| appointments : "ofrece"
    appointments ||--o{ appointment_perfumes : "prueba"
    appointments ||--o{ appointment_reminders : "recuerda"
    perfumes ||--o{ appointment_perfumes : "se prueba en"

    perfumes ||--o{ perfume_notes : "tiene"
    perfumes ||--o{ perfume_tags : "se etiqueta con"
    perfumes ||--o{ perfume_variants : "se presenta en"
    perfume_variants ||--o{ decant_bottles : "se abre como"
    decant_bottles ||--o{ decant_movements : "registra"
    users |o--o{ decant_movements : "hace"

    customers ||--o{ orders : "hace"
    orders ||--|{ order_lines : "contiene"
    perfume_variants |o--o{ order_lines : "se vende en"
    decant_bottles |o--o{ order_lines : "se sirve de"
    order_lines |o--o{ decant_movements : "mueve"
    purchase_order_lines |o--o{ order_lines : "abastece"

    orders ||--o{ payments : "se paga con"
    decant_packs ||--o{ payments : "se paga con"
    payments ||--o{ refunds : "se reembolsa con"
    order_lines |o--o{ refunds : "origina"
    members |o--o{ payments : "registra"

    decant_pack_plans ||--o{ decant_packs : "origina"
    customers ||--o{ decant_packs : "compra"
    decant_packs ||--o{ decant_pack_redemptions : "se canjea en"
    order_lines ||--o{ decant_pack_redemptions : "canjea"
    decant_packs |o--o{ order_lines : "paga"

    suppliers ||--o{ supplier_prices : "cobra"
    perfume_variants ||--o{ supplier_prices : "cuesta"
    suppliers ||--o{ catalog_imports : "entrega"
    users |o--o{ catalog_imports : "sube"
    suppliers ||--o{ purchase_orders : "recibe"
    purchase_orders ||--|{ purchase_order_lines : "contiene"
    perfume_variants ||--o{ purchase_order_lines : "se compra en"

    businesses {
        uuid id PK
        varchar name
        varchar slug UK
        varchar logo_path
        varchar timezone
        varchar location_text
        jsonb settings
    }
    users {
        uuid id PK
        varchar name
        varchar email UK
        varchar password
        boolean is_platform_admin
    }
    members {
        uuid id PK
        uuid business_id FK
        uuid user_id FK
        varchar role
        boolean attends_appointments
        boolean is_active
    }
    customers {
        uuid id PK
        uuid business_id FK
        uuid user_id FK
        text phone
        timestamptz whatsapp_consent_at
    }
    waitlist_entries {
        uuid id PK
        uuid business_id FK
        uuid service_id FK
        uuid customer_id FK
        date date
        varchar time_window
        uuid member_id FK
        varchar status
        uuid offered_appointment_id FK
        timestamptz offer_expires_at
        timestamptz created_at
    }
    perfumes {
        uuid id PK
        uuid business_id FK
        varchar brand
        varchar name
        varchar concentration
        varchar gender
        varchar family
        varchar description
        varchar image_path
        boolean is_active
    }
    perfume_notes {
        uuid id PK
        uuid business_id FK
        uuid perfume_id FK
        varchar layer
        varchar note
    }
    perfume_tags {
        uuid id PK
        uuid business_id FK
        uuid perfume_id FK
        varchar kind
        varchar value
    }
    perfume_variants {
        uuid id PK
        uuid business_id FK
        uuid perfume_id FK
        smallint size_ml
        integer sale_price
        integer sale_price_override
        boolean is_active
    }
    personal_access_tokens {
        bigint id PK
        varchar tokenable_type
        uuid tokenable_id
        varchar token UK
    }
    suppliers {
        uuid id PK
        uuid business_id FK
        varchar name
        varchar contact_name
        varchar phone
        varchar email
        integer lead_time_days
        text notes
        boolean is_active
    }
    supplier_prices {
        uuid id PK
        uuid business_id FK
        uuid supplier_id FK
        uuid perfume_variant_id FK
        integer cost
        varchar supplier_sku
    }
    catalog_imports {
        uuid id PK
        uuid business_id FK
        uuid supplier_id FK
        varchar file_path
        varchar status
        jsonb column_mapping
        jsonb stats
        jsonb errors
        uuid created_by FK
    }
    purchase_orders {
        uuid id PK
        uuid business_id FK
        uuid supplier_id FK
        varchar status
        integer total_cost
        integer paid
        timestamptz sent_at
        timestamptz expected_at
        timestamptz received_at
        varchar invoice_reference
        text notes
    }
    purchase_order_lines {
        uuid id PK
        uuid business_id FK
        uuid purchase_order_id FK
        uuid perfume_variant_id FK
        integer quantity
        integer unit_cost
        integer received_quantity
    }
    decant_bottles {
        uuid id PK
        uuid business_id FK
        uuid perfume_variant_id FK
        integer total_ml
        integer remaining_ml
        integer reserved_ml
        varchar status
        timestamptz opened_at
        text notes
    }
    decant_movements {
        uuid id PK
        uuid business_id FK
        uuid decant_bottle_id FK
        varchar type
        integer ml
        uuid order_line_id FK
        uuid user_id FK
        text reason
        timestamptz created_at
    }
    decant_pack_plans {
        uuid id PK
        uuid business_id FK
        varchar name
        integer decants_count
        integer ml_per_decant
        integer price
        integer validity_days
        integer max_price_per_ml
        boolean is_active
    }
    decant_packs {
        uuid id PK
        uuid business_id FK
        uuid customer_id FK
        uuid decant_pack_plan_id FK
        integer total_decants
        integer remaining_decants
        integer ml_per_decant
        integer max_price_per_ml
        varchar status
        timestamptz expires_at
        varchar idempotency_key
    }
    decant_pack_redemptions {
        uuid id PK
        uuid business_id FK
        uuid decant_pack_id FK
        uuid order_line_id FK
    }
    orders {
        uuid id PK
        uuid business_id FK
        uuid customer_id FK
        varchar status
        integer subtotal
        integer due_now
        integer paid
        integer balance
        smallint deposit_percent
        varchar delivery_method
        timestamptz expires_at
        timestamptz cancelled_at
    }
    order_lines {
        uuid id PK
        uuid business_id FK
        uuid order_id FK
        varchar kind
        uuid perfume_variant_id FK
        uuid decant_bottle_id FK
        integer ml
        integer quantity
        integer unit_price
        varchar status
        uuid decant_pack_id FK
        uuid purchase_order_line_id FK
    }
    daily_exchange_rates {
        uuid id PK
        date date UK
        numeric sell
        numeric buy
        varchar source
        timestamptz fetched_at
    }
    payments {
        uuid id PK
        uuid business_id FK
        uuid order_id FK
        uuid decant_pack_id FK
        varchar purpose
        integer amount
        varchar gateway
        varchar method
        varchar status
        varchar charged_currency
        integer charged_amount
        numeric exchange_rate
        varchar provider_reference
        varchar checkout_reference
        text checkout_url
        varchar capture_reference
        integer refunded_amount
        uuid recorded_by FK
        varchar manual_method
        varchar manual_reference
    }
    refunds {
        uuid id PK
        uuid business_id FK
        uuid payment_id FK
        uuid order_line_id FK
        integer amount
        varchar status
        varchar provider_reference
        integer charged_amount
        timestamptz attempted_at
        text reason
    }
    customer_notice_attempts {
        uuid id PK
        uuid reference_id
        varchar notice_type
        timestamptz created_at
    }

    webhook_events {
        uuid id PK
        varchar gateway
        varchar event_id
        varchar event_type
        jsonb payload
        varchar status
        text error
        timestamptz processed_at
    }
```

Las tablas sin columnas en el diagrama están previstas y todavía no existen. `webhook_events` guarda los avisos verificados de las pasarelas desde [#94](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/94); aparece sin relaciones porque no pertenece a ninguna tienda (ver [excepciones](#excepciones-deliberadas)). Un pago pertenece a un pedido o a un paquete de decants, nunca a los dos: `payments.order_id` y `payments.decant_pack_id` tienen sus llaves foráneas compuestas con la tienda, sin una relación polimórfica sin llave. Además hay tablas del framework (caché y colas de Laravel) que no pertenecen al negocio y no se documentan aquí.

## Tablas creadas

Todas las llaves primarias son `id uuid DEFAULT uuidv7()`, salvo la de `personal_access_tokens`, que es un `bigint` autoincremental porque así la define Sanctum (ver [Excepciones deliberadas](#excepciones-deliberadas)). Las columnas `created_at` y `updated_at` son `timestamptz`; `decant_movements` tiene solo `created_at`, obligatorio y con valor por defecto de la base, porque el historial no se modifica. El nombre de las llaves que no se listan con nombre propio es el que da Laravel: `<tabla>_<columna>_foreign` y `<tabla>_<columna>_unique`.

### businesses

Cada fila es una tienda. Es la raíz del aislamiento: no lleva `business_id`.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `name` | `varchar(100)` | Obligatoria; `businesses_name_check`: no vacía |
| `slug` | `varchar(100)` | Única (`businesses_slug_unique`); `businesses_slug_check`: solo `a-z`, `0-9` y `-` |
| `logo_path` | `varchar(255)` | Opcional |
| `timezone` | `varchar(64)` | Por defecto `America/Costa_Rica` |
| `location_text` | `varchar(255)` | Opcional; el lugar de la cita (R18) |
| `settings` | `jsonb` | Por defecto `{}`; `businesses_settings_check`: debe ser un objeto |
| `created_at`, `updated_at` | `timestamptz` | |

Llaves candidatas: `id` y `slug`. Sin política de fila: las rutas públicas buscan la tienda por su slug antes de saber a cuál pertenecen.

### users

Cada fila es una cuenta de acceso: una persona del personal, un cliente o quien administra la plataforma. Una cuenta no pertenece a una tienda: el mismo cliente puede operar en varias, y la tienda de una persona del personal vive en `members`.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `name` | `varchar(120)` | Obligatoria; `users_name_check`: no vacía |
| `email` | `varchar(255)` | Única en todo el sistema (`users_email_unique`) |
| `password` | `varchar(255)` | Hash de la contraseña, nunca la contraseña |
| `is_platform_admin` | `boolean` | Obligatoria, falsa por defecto. Verdadera en la cuenta que crea y lista tiendas ([#347](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/347)); esa cuenta no tiene fila en `members` ni en `customers` |
| `created_at`, `updated_at` | `timestamptz` | |

Llaves candidatas: `id` y `email`. Sin política de fila: no tiene `business_id` y el ingreso busca la cuenta por su correo antes de saber la tienda.

### business_roles

Cada fila guarda un rol editable de una tienda. El rol Dueño se representa directamente en `members.role`.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria UUID v7, con `DEFAULT uuidv7()` |
| `business_id` | `uuid` | Llave foránea a `businesses`, borrado en cascada |
| `name` | `varchar(100)` | Índice único `business_roles_business_name_unique` sobre `(business_id, lower(name))` |
| `abilities` | `text[]` | `business_roles_abilities_check` exige al menos un permiso asignable |
| `created_at`, `updated_at` | `timestamptz` | Por defecto `now()` |

- La llave `(id, business_id)` permite que las asignaciones validen también la tienda. PostgreSQL rechaza borrar un rol ocupado.
- Los permisos asignables son `business:configure`, `catalog:manage`, `appointments:view-all`, `appointments:view-own`, `appointments:attendance`, `appointments:book-for-customer`, `orders:manage`, `payments:record`, `packs:manage` y `reports:view`.
- Cada tienda recibe Colaborador con `appointments:view-own` y `appointments:attendance`. La política forzada `business_roles_business_isolation` aplica tanto a lecturas como a escrituras.

### members

Cada fila es una persona del personal de una tienda, como dueño o colaborador (R54 y sección 3 de la especificación).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`members_business_id_foreign`), borrado en cascada |
| `user_id` | `uuid` | Llave foránea a `users` (`members_user_id_foreign`), borrado en cascada; única (`members_user_id_unique`) |
| `role` | `varchar(20)` | `members_role_check`: `owner` o `staff` |
| `business_role_id` | `uuid` | Llave foránea `(business_role_id, business_id)` a `business_roles`. Obligatoria para `staff` y nula para `owner` |
| `attends_appointments` | `boolean` | Por defecto `false`; quien atiende citas, sea dueño o colaborador |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id`, `user_id` y `(id, business_id)`. La última (`members_id_business_id_unique`) existe para que las tablas hijas, como `appointments`, referencien al miembro junto con su tienda.
- `members_user_id_unique` y `members_user_id_foreign` no incluyen `business_id` y están en la [lista blanca](#lista-blanca-de-businesskeystest).
- Política de fila: `members_business_isolation` (`USING` y `WITH CHECK` con `business_id` igual a la tienda de la transacción), más `members_definer_read` (solo lectura para `archivum_owner`, que usan las funciones `fn_member_business` y las demás de [database.md](database.md#funciones-que-leen-sin-tienda)). La seguridad está habilitada y forzada.

### customers

Cada fila es la ficha que una cuenta recibe en cada tienda donde opera.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`customers_business_id_foreign`), borrado en cascada |
| `user_id` | `uuid` | Llave foránea a `users` (`customers_user_id_foreign`), borrado en cascada |
| `phone` | `text` | Opcional; es `text` porque se guarda cifrado ([#110](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/110)) |
| `whatsapp_consent_at` | `timestamptz` | Opcional. Fecha en que el cliente aceptó recibir los avisos de esa tienda por WhatsApp en ese teléfono; nula, no se envía nada ([#352](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/352)). `customers_whatsapp_consent_at_check` exige un teléfono |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id`, `(business_id, user_id)` (`customers_business_id_user_id_unique`, una ficha por cuenta y tienda) y `(id, business_id)` (`customers_id_business_id_unique`, para las llaves foráneas compuestas de `appointments`, `orders` y las demás).
- `customers_user_id_foreign` no incluye `business_id` y está en la [lista blanca](#lista-blanca-de-businesskeystest).
- Política de fila: `customers_business_isolation` y `customers_definer_read`, igual que `members`.

### personal_access_tokens

La crea Laravel Sanctum. Cada fila es un token de acceso emitido para una cuenta, o para el asistente de IA de una tienda (#187).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `bigint` | Llave primaria autoincremental. Es la excepción a la llave `uuid` del proyecto: el token que recibe el cliente tiene la forma `<id>\|<secreto>` y Sanctum busca la fila por ese número |
| `tokenable_type`, `tokenable_id` | `varchar`, `uuid` | Dueño del token (relación polimórfica); `tokenable_id` es `uuid` porque las cuentas y las tiendas tienen llave `uuid`; índice sobre ambas |
| `name` | `text` | Nombre del dispositivo |
| `token` | `varchar(64)` | Único; hash del token, nunca el token |
| `abilities` | `text` | Opcional |
| `last_used_at` | `timestamptz` | Opcional |
| `expires_at` | `timestamptz` | Opcional, con índice |
| `created_at`, `updated_at` | `timestamptz` | |

Sin `business_id` ni política de fila: se lee antes de saber cuál es la tienda. Sin llave foránea hacia `users` ni `businesses`, por ser polimórfica.

### perfumes

Cada fila es un perfume del catálogo de una tienda: lo que el dueño carga y la vitrina muestra (R5). Las notas, las etiquetas y las presentaciones viven en sus propias tablas.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`perfumes_business_id_foreign`), borrado en cascada |
| `brand` | `varchar(120)` | Obligatoria |
| `name` | `varchar(120)` | Obligatoria |
| `concentration` | `varchar(60)` | Opcional |
| `gender` | `varchar(30)` | Opcional |
| `family` | `varchar(60)` | Opcional; la familia olfativa |
| `description` | `varchar(1000)` | Opcional |
| `image_path` | `varchar(255)` | Opcional |
| `is_active` | `boolean` | Por defecto `true`; la vitrina muestra solo los activos |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id` y `(id, business_id)` (`perfumes_id_business_id_unique`), que las notas, las etiquetas y las presentaciones usan en sus llaves foráneas compuestas.
- Índice `perfumes_business_id_is_active_index` sobre `(business_id, is_active)`: la vitrina lista los perfumes activos de una tienda.
- Sin `CHECK`. No hay una llave única por marca, nombre y concentración: es una decisión de negocio que sigue abierta en [#37](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/37).
- Política de fila: `perfumes_business_isolation`, igual que `members` (`USING` y `WITH CHECK` con `business_id` igual a la tienda de la transacción), habilitada y forzada por la migración `enable_row_level_security_on_catalog_tables`.

### perfume_notes

Cada fila es una nota olfativa de un perfume, en una de sus tres capas (R5).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`perfume_notes_business_id_foreign`), borrado en cascada |
| `perfume_id` | `uuid` | Llave foránea compuesta `(perfume_id, business_id)` a `perfumes(id, business_id)` (`perfume_notes_perfume_id_business_id_foreign`), borrado en cascada |
| `layer` | `varchar(10)` | `perfume_notes_layer_check`: `top`, `heart` o `base` |
| `note` | `varchar(80)` | Obligatoria |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id` y `(business_id, perfume_id, layer, note)` (`perfume_notes_business_id_perfume_id_layer_note_unique`): una misma nota no se repite en la misma capa de un perfume.
- Política de fila: `perfume_notes_business_isolation`.

### perfume_tags

Cada fila es una etiqueta de un perfume: el momento del día, el clima o la ocasión (R5). La vitrina y el recomendador las usan para filtrar.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`perfume_tags_business_id_foreign`), borrado en cascada |
| `perfume_id` | `uuid` | Llave foránea compuesta `(perfume_id, business_id)` a `perfumes(id, business_id)` (`perfume_tags_perfume_id_business_id_foreign`), borrado en cascada |
| `kind` | `varchar(20)` | `perfume_tags_kind_check`: `time_of_day`, `climate` u `occasion` |
| `value` | `varchar(60)` | `perfume_tags_value_check`: con `time_of_day`, solo `day`, `afternoon` o `night`; con `climate`, solo `warm`, `temperate` o `cold`; con `occasion`, texto libre |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id` y `(business_id, perfume_id, kind, value)` (`perfume_tags_business_id_perfume_id_kind_value_unique`): un perfume no repite la misma etiqueta.
- Los valores cerrados se guardan en inglés, como el resto de la base (ver [Idioma](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/blob/main/docs/ubiquitous-language.md#convención-de-idioma)).
- Política de fila: `perfume_tags_business_isolation`.

### perfume_variants

Cada fila es una presentación de un perfume: un tamaño en ml y su precio de venta (R1). Las botellas para decants y los costos de los proveedores se refieren a la presentación.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`perfume_variants_business_id_foreign`), borrado en cascada |
| `perfume_id` | `uuid` | Llave foránea compuesta `(perfume_id, business_id)` a `perfumes(id, business_id)` (`perfume_variants_perfume_id_business_id_foreign`), borrado en cascada |
| `size_ml` | `smallint` | `perfume_variants_size_ml_check`: mayor que 0 |
| `sale_price` | `integer` | Opcional; colones enteros; `perfume_variants_sale_price_check`: no negativo. Nulo mientras la presentación no tiene costo de proveedor ni precio manual ([#43](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/43)) |
| `sale_price_override` | `integer` | Opcional; el precio que el dueño fijó a mano y reemplaza al calculado (R1); `perfume_variants_sale_price_override_check`: no negativo |
| `is_active` | `boolean` | Por defecto `true` |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id` y `(business_id, perfume_id, size_ml)` (`perfume_variants_business_id_perfume_id_size_ml_unique`): un perfume no repite un tamaño. La llave única adicional `(id, business_id)` se incorpora con [#69](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/69) para las referencias compuestas de botellas y líneas de pedido.
- Índice `perfume_variants_business_id_is_active_index` sobre `(business_id, is_active)`.
- Los `CHECK` de precio solo prohíben los montos negativos: el rango del precio sigue abierto en [#36](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/36), y un valor nulo pasa un `CHECK`.
- `sale_price` guarda un valor calculable; la [excepción](#excepciones-deliberadas) está justificada abajo.
- Política de fila: `perfume_variants_business_isolation`.

### services

Cada fila es un servicio que la tienda ofrece agendar, con su duración, su precio, el margen entre citas y el máximo de perfumes (R11). Es la tabla que el panel del dueño administra ([#53](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/53)) y la que la vitrina pública lista ([#54](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/54)).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`services_business_id_foreign`), borrado en cascada |
| `name` | `varchar(120)` | Obligatoria; `services_name_check`: no vacía |
| `duration_minutes` | `integer` | `services_duration_minutes_check`: mayor que 0 |
| `price` | `integer` | Colones enteros; `services_price_check`: no negativo |
| `buffer_minutes` | `integer` | Margen entre citas; `services_buffer_minutes_check`: no negativo |
| `max_perfumes` | `integer` | `services_max_perfumes_check`: no negativo |
| `is_active` | `boolean` | Por defecto `true`; desactivar no borra el servicio ([#53](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/53)) |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves candidatas: `id` y `(id, business_id)` (`services_id_business_id_unique`), que es el destino de las llaves foráneas compuestas de `appointments` ([#59](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/59)).
- Índice `services_business_id_is_active_index` sobre `(business_id, is_active)`: el panel lista activos e inactivos de una tienda.
- Política de fila: `services_business_isolation`, igual que `members`; la habilita `enable_row_level_security_on_scheduling_tables`.
- El servicio inicial es «Prueba de olores»: 45 min, ₡0, 15 min de margen y hasta 5 perfumes (R11). Los sembradores lo crean en cada tienda de demostración a partir de [#53](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/53).

### business_hours

Cada fila es un tramo de atención de la tienda: un día de la semana y una hora local de apertura y de cierre (R13). Una tienda tiene varios tramos por día.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`business_hours_business_id_foreign`), borrado en cascada |
| `weekday` | `integer` | `business_hours_weekday_check`: de 1 (lunes) a 7 (domingo) |
| `opens_at` | `time` | Hora local de apertura |
| `closes_at` | `time` | Hora local de cierre; `business_hours_opens_at_check`: posterior a `opens_at` |
| `created_at`, `updated_at` | `timestamptz` | |

- Índice `business_hours_business_id_weekday_index` sobre `(business_id, weekday)`: la disponibilidad lee los tramos de un día.
- Restricción de exclusión `business_hours_no_overlap_excl`: `EXCLUDE USING gist (business_id WITH =, weekday WITH =, timerange(opens_at, closes_at) WITH &&)`. Dos tramos del mismo día no se traslapan y dos contiguos sí se aceptan, porque el rango `timerange` es `[)`. El detalle del tipo y de la extensión está en [database.md](database.md#restricciones-de-exclusión).
- Política de fila: `business_hours_business_isolation`.

### staff_schedules

Cada fila es un tramo de atención de una persona del personal: el día y la hora en que atiende citas (R13).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`staff_schedules_business_id_foreign`), borrado en cascada |
| `member_id` | `uuid` | Llave foránea compuesta `(member_id, business_id)` a `members(id, business_id)` (`staff_schedules_member_id_business_id_foreign`), borrado en cascada: una persona de otra tienda nunca se agenda aquí |
| `weekday` | `integer` | `staff_schedules_weekday_check`: de 1 a 7 |
| `starts_at` | `time` | Hora local de inicio |
| `ends_at` | `time` | Hora local de fin; `staff_schedules_starts_at_check`: posterior a `starts_at` |
| `created_at`, `updated_at` | `timestamptz` | |

- Índice `staff_schedules_business_id_member_id_weekday_index` sobre `(business_id, member_id, weekday)`.
- Restricción de exclusión `staff_schedules_no_overlap_excl`: `EXCLUDE USING gist (business_id WITH =, member_id WITH =, weekday WITH =, timerange(starts_at, ends_at) WITH &&)`. Una persona no tiene dos tramos traslapados del mismo día y sí puede tener tramos contiguos.
- Política de fila: `staff_schedules_business_isolation`.

### schedule_blocks

Cada fila bloquea un rango de horas de una persona o de toda la tienda, con su motivo (R13 y [#57](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/57)).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`schedule_blocks_business_id_foreign`), borrado en cascada |
| `member_id` | `uuid` | Opcional: nulo bloquea a toda la tienda. Llave foránea compuesta `(member_id, business_id)` a `members(id, business_id)` (`schedule_blocks_member_id_business_id_foreign`), borrado en cascada |
| `starts_at` | `timestamptz` | Inicio del bloqueo, en instantes |
| `ends_at` | `timestamptz` | Fin del bloqueo; `schedule_blocks_starts_at_check`: posterior a `starts_at` |
| `reason` | `varchar(255)` | Motivo del bloqueo |
| `source` | `varchar(10)` | Por defecto `manual`; `schedule_blocks_source_check`: `manual` o `google` ([#183](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/183)) |
| `external_id` | `varchar(255)` | Opcional; el identificador del evento de Google Calendar, nulo mientras el bloqueo se crea en el panel |
| `created_at`, `updated_at` | `timestamptz` | |

- Índice `schedule_blocks_business_id_starts_at_ends_at_index` sobre `(business_id, starts_at, ends_at)`: la disponibilidad pide los bloqueos que se cruzan con un rango.
- Los tramos de estas cuatro tablas guardan la hora local en `time` (`opens_at`, `closes_at`, `starts_at`, `ends_at`) y los bloqueos, que son instantes, en `timestamptz`.
- Los bloqueos `google` salen de las horas ocupadas del calendario conectado ([#183](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/183)). Cada lectura reemplaza todos los de esa persona y desconectar el calendario los borra. `external_id` guarda el calendario y el intervalo, porque Google no entrega un identificador.
- Solo los bloqueos con `source` `manual` se editan o se borran desde el panel; uno de `google` responde 409 `conflicto` ([#57](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/57)).
- Política de fila: `schedule_blocks_business_isolation`.


### calendar_connections

La conexión de cada persona que atiende citas con su propio Google Calendar ([#181](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/181)).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` (`calendar_connections_business_id_foreign`), borrado en cascada |
| `member_id` | `uuid` | Llave foránea compuesta `(member_id, business_id)` a `members(id, business_id)` (`calendar_connections_member_id_business_id_foreign`), borrado en cascada |
| `access_token` | `text` | Token de acceso, cifrado con `APP_KEY` |
| `refresh_token` | `text` | Token de refresco, cifrado con `APP_KEY` |
| `access_token_expires_at` | `timestamptz` | Cuándo vence el token de acceso |
| `connected_at` | `timestamptz` | Desde cuándo está conectado; cambia al conectar de nuevo |
| `reconnect_required_at` | `timestamptz` | Opcional: cuándo Google rechazó el token de refresco. Con valor, la persona debe conectar de nuevo |
| `created_at`, `updated_at` | `timestamptz` | |

- `calendar_connections_business_id_member_id_unique` sobre `(business_id, member_id)`: una conexión por persona.
- Política de fila: `calendar_connections_business_isolation`.
- `archivum_maintenance` solo lee `business_id`, `member_id` y `reconnect_required_at`, para encolar la lectura de cada calendario; nunca los tokens.

### decant_bottles

Cada fila es una botella abierta de una presentación. Los ml son enteros. La capacidad se toma de la presentación al abrirla y el saldo inicial puede ser menor, según la decisión del equipo para [#68](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/68) y [#71](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/71).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`; borrado restringido |
| `perfume_variant_id` | `uuid` | Llave foránea compuesta `(perfume_variant_id, business_id)` a `perfume_variants(id, business_id)`; borrado restringido |
| `total_ml` | `integer` | `decant_bottles_total_ml_check`: mayor que 0 |
| `remaining_ml` | `integer` | `decant_bottles_remaining_ml_check`: entre 0 y `total_ml` |
| `reserved_ml` | `integer` | Por defecto 0; `decant_bottles_reserved_ml_check`: entre 0 y `remaining_ml` |
| `status` | `varchar(10)` | Por defecto `open`; `decant_bottles_status_check`: `open` exige saldo positivo y `empty` exige saldo 0 |
| `opened_at` | `timestamptz` | Fecha de apertura obligatoria |
| `notes` | `text` | Opcional; único dato que modifica el `PATCH` ordinario |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id` y `(id, business_id)`.
- Índice `(business_id, perfume_variant_id, status)` para buscar las botellas de una presentación.
- Política `decant_bottles_business_isolation`, habilitada y forzada, con la expresión habitual de la tienda de la transacción.
- Reservar, liberar, consumir y ajustar usan un `UPDATE` condicional; su movimiento se inserta dentro de la misma transacción. Consumir o ajustar hasta 0 cambia `status` en esa misma sentencia. Una botella vacía no admite ajustes ni reservas.
- La vitrina ofrece los tamaños configurados que caben en `remaining_ml - reserved_ml`; excluye botellas vacías y presentaciones inactivas o sin precio. El cálculo proporcional y el redondeo usan enteros mediante `DecantPrice`.

### decant_movements

Cada fila registra un cambio de ml de una botella (R8). No se borra ni se modifica con el rol de la aplicación.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`; borrado restringido |
| `decant_bottle_id` | `uuid` | Llave foránea compuesta a `decant_bottles(id, business_id)`; borrado restringido |
| `type` | `varchar(20)` | `decant_movements_type_check`: `reservation`, `release`, `consumption` o `adjustment` |
| `ml` | `integer` | `decant_movements_ml_check`: positivo en reserva, liberación y consumo; distinto de 0 y con signo en ajustes |
| `order_line_id` | `uuid` | Opcional; llave foránea compuesta a `order_lines(id, business_id)`, incorporada con [#78](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/78) |
| `user_id` | `uuid` | Opcional para movimientos automáticos; llave foránea a la cuenta global `users(id)`; borrado restringido |
| `reason` | `text` | Opcional salvo en ajustes: `decant_movements_reason_check` exige texto no vacío |
| `created_at` | `timestamptz` | Obligatoria; por defecto `CURRENT_TIMESTAMP`; no hay `updated_at` |

Índice `(business_id, decant_bottle_id, created_at)` para el historial, que la API ordena por fecha e identificador descendentes. La API marca con `canjeado` los movimientos de una línea pagada con un paquete, leyendo `order_lines.decant_pack_id`; no hay una columna para eso ([#146](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/146)). La seguridad de fila está habilitada y forzada con dos políticas: `decant_movements_business_read` solo permite `SELECT` de la tienda actual y `decant_movements_business_insert` solo permite `INSERT` en ella. Se revocan `UPDATE`, `DELETE` y `TRUNCATE` al rol de la aplicación. La llave a `users` está justificada en la [lista blanca](#lista-blanca-de-businesskeystest).

### decant_pack_plans

Cada fila es una oferta de paquetes de decants de la tienda (R32). Se desactiva y no se borra, porque los paquetes comprados apuntan a ella.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`; borrado restringido |
| `name` | `varchar(120)` | `decant_pack_plans_name_check`: no vacío |
| `decants_count` | `integer` | `decant_pack_plans_decants_count_check`: mayor que 0; el dominio admite hasta 50 |
| `ml_per_decant` | `integer` | `decant_pack_plans_ml_per_decant_check`: mayor que 0 |
| `price` | `integer` | Colones del paquete completo; `decant_pack_plans_price_check`: mayor que 0 |
| `validity_days` | `integer` | `decant_pack_plans_validity_days_check`: mayor que 0; el dominio admite hasta 365 |
| `max_price_per_ml` | `integer` | Opcional; tope en colones por ml de la presentación; `decant_pack_plans_max_price_per_ml_check`: mayor que 0 |
| `is_active` | `boolean` | Por defecto `true`; una oferta inactiva no se vende |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id` y `(id, business_id)`.
- Índice `(business_id, is_active)` para la lista pública de ofertas.
- Política `decant_pack_plans_business_isolation`, habilitada y forzada.

### decant_packs

Cada fila es un paquete que compró un cliente (R33). Copia de la oferta lo que se vendió: los decants, sus ml y su tope.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`; borrado restringido |
| `customer_id` | `uuid` | Llave foránea compuesta a `customers(id, business_id)`; borrado restringido |
| `decant_pack_plan_id` | `uuid` | Llave foránea compuesta a `decant_pack_plans(id, business_id)`; borrado restringido |
| `total_decants` | `integer` | `decant_packs_total_decants_check`: mayor que 0 |
| `remaining_decants` | `integer` | `decant_packs_remaining_decants_check`: entre 0 y `total_decants` (R34) |
| `ml_per_decant` | `integer` | `decant_packs_ml_per_decant_check`: mayor que 0 |
| `max_price_per_ml` | `integer` | Opcional; el tope de la oferta al comprar; `decant_packs_max_price_per_ml_check`: mayor que 0 |
| `status` | `varchar(20)` | Por defecto `pending_payment`; `decant_packs_status_check`: `pending_payment` con todos sus decants, `active` con al menos uno, `exhausted` sin ninguno o `expired` |
| `expires_at` | `timestamptz` | El plazo de pago mientras espera su pago y el fin de su vigencia desde que se activa |
| `idempotency_key` | `varchar(100)` | Opcional; la clave que el cliente envió con la compra en el encabezado `Idempotency-Key` ([#145](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/145)) |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id`, `(id, business_id)` y `(business_id, customer_id, idempotency_key)`, que impide que una clave compre dos paquetes, también con dos compras simultáneas ([#145](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/145)). PostgreSQL no compara los `NULL`, así que las compras sin clave no chocan entre sí.
- Índices `(business_id, customer_id, status)` para los paquetes del cliente y `(business_id, status, expires_at)` para los vencimientos ([#159](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/159)).
- Política `decant_packs_business_isolation`, habilitada y forzada.
- El canje descuenta un decant con un `UPDATE` condicional sobre esta fila, que exige `active`, vigencia y decants restantes y pasa el paquete a `exhausted` al llegar a 0 en la misma sentencia ([#147](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/147)). Los `CHECK` impiden un saldo negativo aunque un camino se salte esa condición.

### decant_pack_redemptions

Cada fila es un decant de un paquete canjeado en una línea de un pedido (R34).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`; borrado restringido |
| `decant_pack_id` | `uuid` | Llave foránea compuesta a `decant_packs(id, business_id)`; borrado restringido |
| `order_line_id` | `uuid` | Llave foránea compuesta a `order_lines(id, business_id)`; borrado restringido |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id` y `(business_id, order_line_id)`: una línea del pedido canjea un solo decant.
- Índice `(business_id, decant_pack_id)` para los canjes de un paquete.
- Política `decant_pack_redemptions_business_isolation`, habilitada y forzada.
- La fila se crea en la transacción del pedido, después de guardar su línea, y se borra cuando el pedido se cancela y el decant vuelve a su paquete ([#146](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/146)). Así `remaining_decants` es siempre `total_decants` menos las filas del paquete; lo que pasó con esa línea queda en el historial de la botella, con su reserva y su liberación.

### orders

Cada fila es un pedido de un cliente de una tienda. Los precios, el porcentaje del depósito y el vencimiento se fijan al crear el pedido.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`, borrado en cascada |
| `customer_id` | `uuid` | Llave foránea compuesta a `customers(id, business_id)` |
| `status` | `varchar(30)` | `orders_status_check`: `pending_payment`, `confirmed`, `ordered`, `ready`, `delivered`, `cancelled` o `expired` |
| `subtotal`, `due_now`, `paid`, `balance` | `integer` | Colones enteros; un `CHECK` `<tabla>_<columna>_check` por columna impide negativos |
| `deposit_percent` | `smallint` | Por defecto 50; `orders_deposit_percent_check`: entre 0 y 100; queda congelado aunque cambien los ajustes de la tienda |
| `delivery_method` | `varchar(20)` | Opcional; `orders_delivery_method_check`: `in_person` o `pickup` |
| `expires_at` | `timestamptz` | Obligatoria; plazo fijado al crear, aplicable mientras esté pendiente de pago |
| `cancelled_at` | `timestamptz` | Opcional |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id` y `(id, business_id)`.
- Índices: `(business_id, customer_id, created_at)` para el historial del cliente, `(business_id, status, expires_at)` para el vencimiento de pedidos pendientes de pago y `(business_id, created_at DESC, id DESC)` para la lista paginada de pedidos del panel de la tienda ordenada del más reciente al más antiguo.
- Política `orders_business_isolation`, habilitada y forzada. `orders_definer_read` solo da lectura al dueño del esquema para que `fn_customer_resource_business` resuelva la tienda de un pedido cuando su cliente autenticado todavía no tiene contexto.
- `OrderAmounts` calcula los importes desde las líneas y el porcentaje congelado. El dinero confirmado sigue registrado como pagado mientras su reembolso esté pendiente: pedir un reembolso no equivale a ejecutarlo.

### order_lines

Cada fila es una botella bajo pedido o un decant. El precio unitario es un hecho histórico, no una lectura del catálogo cada vez que se consulta el pedido.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`, borrado en cascada |
| `order_id` | `uuid` | Llave foránea compuesta a `orders(id, business_id)`, borrado en cascada |
| `kind` | `varchar(20)` | `bottle` o `decant`, ligado a las demás columnas por `order_lines_kind_check` |
| `perfume_variant_id` | `uuid` | Opcional; llave foránea compuesta a `perfume_variants(id, business_id)`; obligatoria en una línea de botella |
| `decant_bottle_id` | `uuid` | Opcional; llave foránea compuesta a `decant_bottles(id, business_id)`; obligatoria en una línea de decant |
| `ml` | `integer` | Opcional para botellas; positivo y obligatorio para decants; `order_lines_ml_check` |
| `quantity` | `integer` | `order_lines_quantity_check`: mayor que 0; en decants debe ser 1 |
| `unit_price` | `integer` | Precio congelado en colones; `order_lines_unit_price_check`: no negativo |
| `status` | `varchar(20)` | Botellas: `pending`, `ordered`, `received` o `unavailable`; decants: `reserved`, `prepared` o `released` |
| `decant_pack_id` | `uuid` | Opcional; llave foránea compuesta a `decant_packs(id, business_id)`: el paquete con que se canjeó el decant ([#146](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/146)) |
| `purchase_order_line_id` | `uuid` | Opcional; junto con `business_id` referencia `purchase_order_lines (id, business_id)` |
| `created_at`, `updated_at` | `timestamptz` | |

Llaves únicas: `id` y `(id, business_id)`. Índice `(business_id, order_id)` para leer las líneas de un pedido y respaldar el borrado en cascada desde `orders`. `order_lines_kind_check` exige presentación y ausencia de botella de decants, ml y paquete en las líneas de botella; exige identificador de botella, ml positivos y cantidad 1 en las líneas de decant. La apertura y disponibilidad de la botella se validan al reservar con el adaptador, no con ese `CHECK`. Política `order_lines_business_isolation`, habilitada y forzada.

### daily_exchange_rates

Una cotización del BCCR publicada por Hacienda por día calendario de Costa Rica. La venta se usa para convertir cobros en PayPal.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria con `DEFAULT uuidv7()` |
| `date` | `date` | Fecha única de publicación |
| `sell`, `buy` | `numeric(15,6)` | Colones por dólar entre 0,000001 y 999 999 999,999999. Restricciones `daily_exchange_rates_sell_check` y `daily_exchange_rates_buy_check` |
| `source` | `varchar(32)` | Origen de la cotización. `daily_exchange_rates_source_check` exige un valor no vacío |
| `fetched_at` | `timestamptz` | Momento en que se guardó la cotización |

La fecha identifica la cotización para todas las tiendas. La tabla carece de `business_id` y de políticas de fila. `payments.exchange_rate` conserva el valor con el que se creó cada cobro, incluido un posible respaldo manual de la tienda.

### payments

Cada fila es un intento de cobro de un pedido o de un paquete de decants. La intención se confirma en una transacción antes del HTTP al proveedor; así un timeout no borra el intento ni habilita otro cobro del mismo propósito.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria y clave del intento usada por el adaptador |
| `business_id` | `uuid` | Llave foránea a `businesses` |
| `order_id` | `uuid` | Opcional; llave foránea compuesta a `orders(id, business_id)`; `payments_payable_check` exige exactamente uno entre `order_id` y `decant_pack_id` |
| `decant_pack_id` | `uuid` | Opcional; llave foránea compuesta a `decant_packs(id, business_id)`, incorporada con [#143](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/143); el pago de la compra de un paquete la usa desde [#145](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/145) |
| `purpose` | `varchar(16)` | `payments_purpose_check`: `deposit`, `balance` o `full` |
| `amount` | `integer` | Principal en colones; `payments_amount_check`: mayor que 0 |
| `gateway` | `varchar(16)` | `payments_gateway_check`: `onvo`, `paypal` o `manual`; `manual` es el pago del saldo que un dueño registra en la entrega ([#98](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/98)) |
| `method` | `varchar(24)` | Medio del cobro en línea. Por defecto `card`; `payments_method_check`: `card` o `sinpe_mobile` con una pasarela y nulo con `manual`, cuyo medio está en `manual_method` |
| `status` | `varchar(24)` | Por defecto `pending`; `payments_status_check`: `pending`, `succeeded`, `failed`, `expired`, `refunded` o `partially_refunded` |
| `charged_currency` | `varchar(3)` | Por defecto `CRC`; `payments_charged_currency_check`: `CRC` o `USD` |
| `charged_amount` | `integer` | Por defecto 0 mientras no haya respuesta; `payments_charged_amount_check`: no negativo. En CRC guarda colones enteros; en USD guarda centavos |
| `exchange_rate` | `numeric(18,6)` | Opcional en CRC; `payments_exchange_rate_check` exige valor positivo cuando `charged_currency = 'USD'`; el agregado lo conserva como texto decimal |
| `provider_reference`, `checkout_reference`, `capture_reference` | `varchar(255)` | Opcionales; identidad principal del proveedor, sesión u orden de checkout, e intención de pago de ONVO o captura de PayPal |
| `checkout_url` | `text` | Opcional; dirección de aprobación entregada por el proveedor |
| `refunded_amount` | `integer` | Colones; por defecto 0; `payments_refunded_amount_check`: entre 0 y `amount` |
| `recorded_by` | `uuid` | Opcional; llave foránea compuesta al miembro `members(id, business_id)`: el dueño que registró el pago en la entrega |
| `manual_method`, `manual_reference` | `varchar(16)`, `varchar(255)` | Opcionales; `payments_manual_reference_check` exige actor, referencia y medio `sinpe` o `cash` cuando la pasarela es `manual`. En ese pago, `created_at` es el momento en que el dueño lo registró |
| `created_at`, `updated_at` | `timestamptz` | |

- Llaves únicas: `id`, `(id, business_id)` y `(business_id, gateway, provider_reference)`; las referencias nulas no impiden guardar una intención todavía sin respuesta.
- Índice único parcial `payments_one_pending_purpose` sobre `(business_id, order_id, purpose)` cuando `status = 'pending'`: no puede haber dos intentos pendientes del mismo propósito. `payments_one_pending_pack_purpose` hace lo mismo sobre `(business_id, decant_pack_id, purpose)` para los paquetes. Índice adicional `(business_id, status)`.
- Política `payments_business_isolation`, habilitada y forzada, más `payments_definer_read` de solo lectura para el dueño del esquema al resolver recursos del cliente.
- La consulta autenticada al proveedor es la autoridad. La piden un aviso verificado de la pasarela ([#94](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/94)) o la conciliación de los pagos pendientes ([#96](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/96)); la consulta del cliente solo lee el pago guardado. El pago y el efecto sobre el pedido se guardan en la misma transacción. El registro único de cada aviso y su cola corresponden a [#95](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/95).
- `fn_payment_business(gateway, referencia)` responde la tienda de una referencia del proveedor (`provider_reference`, `checkout_reference` o `capture_reference`) antes de fijar una tienda, para el aviso que no trae la que Archivum envió con el cobro. Es `SECURITY DEFINER`, lee por `payments_definer_read` y solo devuelve el identificador de la tienda.
- ONVO recibe el principal multiplicado por 100 en su API; ese formato de transporte no cambia que `charged_amount` en CRC guarde colones enteros. PayPal recibe texto decimal USD y la base conserva centavos y el tipo de cambio aplicado. Las conversiones viven en los adaptadores.

- `confirmed_at` (`timestamptz`, opcional) guarda cuándo se confirmó el cobro. Lo llena una sola vez el trigger `trg_payments_confirmed_at`, porque `updated_at` vuelve a cambiar con un reembolso posterior ([#139](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/139)).

### refunds

Cada fila asigna parte de un pago confirmado a una devolución del pedido o de una línea no disponible. La solicitud es durable y no mueve dinero hasta que el proveedor confirma el resultado.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses` |
| `payment_id` | `uuid` | Llave foránea compuesta a `payments(id, business_id)` |
| `order_line_id` | `uuid` | Opcional; llave foránea compuesta a `order_lines(id, business_id)` |
| `amount` | `integer` | Colones; `refunds_amount_check`: mayor que 0 |
| `status` | `varchar(16)` | Por defecto `pending`; `refunds_status_check`: `pending`, `succeeded` o `failed` |
| `provider_reference` | `varchar(255)` | Opcional; se confirma antes de aplicar el efecto final sobre pago y pedido. Queda vacía si la pasarela rechazó la devolución sin crearla |
| `charged_amount` | `integer` | Opcional; la devolución en la unidad que cobró la pasarela: colones enteros con ONVO y centavos de dólar con PayPal. Se fija junto con `attempted_at`; `refunds_charged_amount_check`: mayor que 0 |
| `attempted_at` | `timestamptz` | Opcional; marca durable de que se intentó enviar la devolución, confirmada antes del HTTP. `refunds_attempted_at_check`: una devolución intentada tiene `charged_amount` |
| `reason` | `text` | Opcional |
| `created_at`, `updated_at` | `timestamptz` | |

Llaves únicas: `id` y `(id, business_id)`. Índice `(business_id, status)`. Política `refunds_business_isolation`, habilitada y forzada. `PaymentRefundRequests` asigna pagos bajo bloqueo para que devoluciones pendientes o confirmadas no superen el principal, y `RefundPayment` bloquea el pago antes de contar sus devoluciones pendientes ([#97](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/97)). `RequestRefundJob` persiste `attempted_at` y `charged_amount` antes del HTTP, fuera de la transacción de la operación que registró la devolución, conserva la referencia en una transacción propia y aplica la devolución al pago y al pedido en una última transacción, con un `UPDATE` condicionado a `status = 'pending'`. Con ONVO, una respuesta perdida sin referencia queda pendiente para que una persona la revise y ningún trabajo repite ese POST; con PayPal, los reintentos del trabajo lo repiten con el mismo `PayPal-Request-Id`, y PayPal responde la devolución que ya creó. Una devolución con referencia que sigue pendiente se confirma con el aviso de PayPal o con la conciliación.

En PayPal, `charged_amount` sale de convertir el total acumulado de las devoluciones del pago con el tipo de cambio del pago original y restar lo que ya salió, así la suma de las devoluciones nunca pasa de `payments.charged_amount`. Por eso se guarda al intentar y no se recalcula después. La migración de [#97](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/97) llenó la columna de las devoluciones en CRC ya intentadas con su `amount`.

`confirmed_at` (`timestamptz`, opcional) guarda cuándo se confirmó la devolución y lo llena el trigger `trg_refunds_confirmed_at` ([#139](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/139)).

### webhook_events

Tabla global con cada aviso verificado de una pasarela y su resultado ([#94](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/94)). Un aviso de origen no verificado no se guarda, y uno verificado se guarda antes de procesarse ([#95](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/95)).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `gateway` | `varchar(16)` | `webhook_events_gateway_check`: `onvo` o `paypal` |
| `event_id` | `varchar(255)` | Identificador del evento en la pasarela; ONVO no envía uno y se usa `tipo:id del objeto` |
| `event_type` | `varchar(255)` | Tipo recibido del proveedor |
| `payload` | `jsonb` | Cuerpo del evento |
| `status` | `varchar(16)` | Por defecto `pending`; `webhook_events_status_check`: `pending`, `processed` o `failed` |
| `error` | `text` | Clave de traducción del error; `webhook_events_error_check`: presente solo si `status` es `failed` |
| `processed_at` | `timestamptz` | `webhook_events_processed_at_check`: presente solo si `status` es `processed` |
| `created_at`, `updated_at` | `timestamptz` | |

Llaves únicas: `id` y `(gateway, event_id)`. Sin `business_id`, llave al pago ni política de fila: al recibir un evento todavía hay que resolver su pago y tienda desde una referencia verificada. `INSERT ... ON CONFLICT DO NOTHING` guarda solo la primera llegada de cada evento, como `pending`, junto con su trabajo en la cola; un aviso que la pasarela reenvía no cambia nada. El trabajo lo bloquea, lo aplica y lo marca `processed` en una transacción, o lo deja `failed` con la clave de su error ([#95](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/95)).

### password_reset_tokens

Recuperación de contraseña pendiente de cada correo ([#193](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/193), `docs/password-recovery.md`). Una cuenta no pertenece a una tienda: no lleva `business_id` ni política de fila.

| Columna | Tipo | Notas |
| --- | --- | --- |
| `email` | `varchar(255)` | Llave primaria |
| `token` | `varchar(255)` | Solo el hash del token |
| `created_at` | `timestamptz` | Marca el vencimiento del enlace |

### audit_logs

Bitácora inalterable de cambios sensibles ([#113](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/113), `docs/audit-log.md`). El rol de la aplicación solo inserta y lee, y `trg_audit_logs_immutable` rechaza `UPDATE`, `DELETE` y `TRUNCATE` desde cualquier rol. Política: `audit_logs_business_isolation`.

| Columna | Tipo | Notas |
| --- | --- | --- |
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Tienda; sin llave foránea |
| `actor_user_id` | `uuid` | Cuenta autora; nulo es el sistema; sin llave foránea |
| `action` | `varchar(60)` | Acción, por ejemplo `member.added` |
| `resource_type` | `varchar(40)` | Tipo de recurso |
| `resource_id` | `uuid` | Recurso |
| `before`, `after` | `jsonb` | Valores antes y después, sin datos sensibles |
| `request_id` | `uuid` | `X-Request-Id` de la solicitud |
| `created_at` | `timestamptz` | Momento de la entrada |

### customer_notice_attempts

Registro de intentos de aviso por WhatsApp ([#166](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/166)) y por correo ([#161](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/161)). El trabajo de WhatsApp inserta una fila antes de contactar al proveedor; el de correo, en la misma transacción del envío, así un envío que falla se puede repetir. La llave única hace que repetir el trabajo conserve un solo intento (R46), incluso si se perdió la respuesta del proveedor.

| Columna | Tipo | Notas |
| --- | --- | --- |
| `id` | `uuid` | Llave primaria con `uuidv7()` |
| `business_id` | `uuid` | Referencia a `businesses.id` con borrado en cascada |
| `notice_type` | `varchar(40)` | `order_placed`, `appointment_booked`, `appointment_reminder_first`, `appointment_reminder_second`, `order_ready`, `waitlist_offer` o `payment_succeeded` (`customer_notice_attempts_notice_type_check`) |
| `reference_id` | `uuid` | Identificador del pedido o la cita que originó el aviso |
| `channel` | `varchar(16)` | `whatsapp` (por defecto) o `mail` (`customer_notice_attempts_channel_check`) |
| `created_at` | `timestamptz` | Momento en que se registró el intento |

Llave única por `(business_id, notice_type, reference_id, channel)`. La política `customer_notice_attempts_business_isolation` aplica seguridad a nivel de fila forzada. La referencia identifica el aviso a efectos de idempotencia y el registro no guarda teléfonos ni mensajes.

### customer_notifications

Avisos que el cliente lee en la app ([#161](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/161)). La llave única `(business_id, notice_type, reference_id)` deja un solo aviso aunque su trabajo se repita (R46).

| Columna | Tipo | Notas |
| --- | --- | --- |
| `id` | `uuid` | Llave primaria con `uuidv7()` |
| `business_id` | `uuid` | Referencia a `businesses.id` con borrado en cascada |
| `customer_id` | `uuid` | Llave foránea compuesta a `customers(id, business_id)` con borrado en cascada |
| `notice_type` | `varchar(40)` | Los mismos tipos de `customer_notice_attempts` (`customer_notifications_notice_type_check`) |
| `reference_id` | `uuid` | Pedido, cita o entrada que originó el aviso |
| `title`, `body` | `varchar(150)`, `text` | El texto en español, como salió |
| `read_at` | `timestamptz` | Cuándo lo leyó el cliente; nulo si no lo ha leído |
| `created_at` | `timestamptz` | Cuándo se dejó el aviso |

Llave única además por `(id, business_id)` e índice `(business_id, customer_id, created_at)`. La política `customer_notifications_business_isolation` aplica seguridad a nivel de fila forzada.

La política `customer_notifications_definer_read` permite al dueño del esquema leer la tabla al resolver la tienda de un aviso propio con `fn_customer_resource_business` (#164).

### reviews

Cada fila es la reseña de un cliente sobre un perfume que probó en una cita atendida o recibió en un pedido entregado ([#184](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/184)).

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`, borrado en cascada |
| `customer_id` | `uuid` | Llave foránea compuesta a `customers(id, business_id)`, borrado en cascada |
| `perfume_id` | `uuid` | Llave foránea compuesta a `perfumes(id, business_id)`; borrado restringido |
| `appointment_id` | `uuid` | Opcional; llave foránea compuesta a `appointments(id, business_id)`, borrado en cascada |
| `order_id` | `uuid` | Opcional; llave foránea compuesta a `orders(id, business_id)`, borrado en cascada |
| `rating` | `smallint` | `reviews_rating_check`: entre 1 y 5 |
| `text` | `text` | `reviews_text_check`: con contenido y hasta 1000 caracteres. Es texto plano: quien lo muestre debe escaparlo |
| `created_at` | `timestamptz` | |

- `reviews_source_check` exige exactamente un origen: una cita o un pedido.
- Llaves únicas `(business_id, appointment_id, perfume_id)` y `(business_id, order_id, perfume_id)`: una reseña por perfume en cada cita o pedido.
- Índices `(business_id, perfume_id, created_at)` para las reseñas de un perfume y `(business_id, customer_id)` para la descarga de datos del cliente.
- La aplicación comprueba que la cita esté `completed` o el pedido `delivered`, y que el perfume estuviera en él.
- Política de fila: `reviews_business_isolation`.

### review_summaries

Cada fila es el último resumen de las reseñas de un perfume ([#185](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/185)). Un trabajo en cola la reemplaza cuando sus reseñas cambian y la borra si ya no quedan.

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `uuid` | Llave primaria |
| `business_id` | `uuid` | Llave foránea a `businesses`, borrado en cascada |
| `perfume_id` | `uuid` | Llave foránea compuesta a `perfumes(id, business_id)`, borrado en cascada |
| `origin` | `varchar(10)` | `review_summaries_origin_check`: `ai` o `rules` |
| `pros`, `cons` | `jsonb` | Listas de hasta 5 frases de 160 caracteres, validadas por la aplicación; vacías con `rules` |
| `tone` | `varchar(10)` | `review_summaries_tone_check`: `positive`, `mixed` o `negative` con `ai`; nulo con `rules` |
| `reviews_count` | `integer` | `review_summaries_reviews_count_check`: mayor que 0 |
| `average_rating` | `numeric(3,2)` | `review_summaries_average_rating_check`: entre 1 y 5 |
| `distribution` | `jsonb` | Cuántas reseñas tiene cada calificación de 1 a 5 |
| `generated_at` | `timestamptz` | Momento en que se leyeron las reseñas |

- Llave única `(business_id, perfume_id)`: un resumen por perfume.
- Política de fila: `review_summaries_business_isolation`.

### Tablas de Laravel Pulse

Las tablas de observabilidad de [#180](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/180) conservan la estructura e índices del paquete para PostgreSQL. Cada tabla tiene `id bigint` autoincremental como llave primaria, `type varchar(255)`, `key text` y `key_hash uuid` generado a partir de `md5(key)`. No tienen llaves foráneas ni restricciones `CHECK`.

| Tabla | Otras columnas | Llaves únicas e índices |
|---|---|---|
| `pulse_values` | `timestamp integer`, `value text` | Única por `(type, key_hash)`. Índices por `timestamp` y `type`. |
| `pulse_entries` | `timestamp integer`, `value bigint` opcional | Índices por `timestamp`, `type`, `key_hash` y `(timestamp, type, key_hash, value)`. |
| `pulse_aggregates` | `bucket integer`, `period integer`, `aggregate varchar(255)`, `value numeric(20,2)`, `count integer` opcional | Única por `(bucket, period, type, aggregate, key_hash)`. Índices por `(period, bucket)`, `type` y `(period, type, aggregate, bucket)`. |

Son tablas globales sin `business_id` ni políticas de fila. Los privilegios predeterminados del esquema permiten a `archivum_app` acceder a sus filas y secuencias. Las métricas se consultan desde el panel protegido de operación.
### waitlist_entries

Inscripciones a la lista de espera de un servicio, con la fecha local de la tienda y el registro de la cita ofrecida.

| Columna | Tipo | Notas |
| --- | --- | --- |
| `id` | `uuid` | Llave primaria con `uuidv7()` |
| `business_id` | `uuid` | Referencia a `businesses.id` con borrado en cascada |
| `service_id` | `uuid` | Servicio solicitado |
| `customer_id` | `uuid` | Cliente inscrito |
| `date` | `date` | Fecha local solicitada |
| `time_window` | `varchar(20)` | Nulo, `morning`, `afternoon` o `night` |
| `member_id` | `uuid` | Persona preferida, opcional |
| `status` | `varchar(20)` | `waiting` por defecto, `offered`, `accepted`, `expired` o `cancelled` |
| `offered_appointment_id` | `uuid` | Cita ofrecida, cuando corresponde al estado |
| `offer_expires_at` | `timestamptz` | Vencimiento de la oferta, cuando corresponde al estado |
| `created_at` | `timestamptz` | Momento de inscripción, con la fecha y hora actuales por defecto |

- Las llaves foráneas de servicio, cliente, persona y cita incluyen `business_id` y apuntan a `(id, business_id)` de `services`, `customers`, `members` y `appointments`, respectivamente. La llave única `(business_id, offered_appointment_id)` permite que cada cita se ofrezca a una sola entrada.
- `appointments.waitlist_entry_id` es un UUID opcional que referencia la entrada de origen mediante `(waitlist_entry_id, business_id)` hacia `waitlist_entries (id, business_id)`. Al registrar una oferta, la aplicación inserta la cita con esa referencia y guarda su identidad en `offered_appointment_id` en la misma transacción.
- `waitlist_entries_time_window_check` y `waitlist_entries_status_check` limitan los valores de ambas columnas. `waitlist_entries_offered_appointment_id_check` exige ambas columnas de la oferta en `offered` y `accepted`, y ambas nulas en `waiting` y `cancelled`. En `expired` ambas admiten cualquier nulabilidad.
- El índice único parcial `waitlist_entries_active_customer_service_date_unique` abarca `(business_id, customer_id, service_id, date)` en `waiting` y `offered`. El índice `waitlist_entries_queue_index` abarca `(business_id, service_id, date, status, created_at)`. Se lee la fila en orden de `created_at`, con `id` como desempate.
- `waitlist_entries_business_isolation` aplica RLS habilitada y forzada. Tanto `USING` como `WITH CHECK` comparan `business_id` con `NULLIF(current_setting('app.business_id', true), '')::uuid`. El rol de aplicación recibe los privilegios predeterminados del esquema.
- `waitlist_entries_definer_read` solo da lectura al dueño del esquema para que `fn_customer_resource_business` resuelva la tienda de una entrada de `/api/v1/cuenta`.

Las cinco tablas de compras usan `id` UUID v7, `business_id` con borrado en cascada al eliminar la tienda, la llave única `(id, business_id)`, y `created_at` y `updated_at` en `timestamptz`. Cada política `<tabla>_business_isolation` usa RLS habilitada y forzada con `business_id = NULLIF(current_setting('app.business_id', true), '')::uuid` en `USING` y `WITH CHECK`.

### suppliers

| Columna | Tipo | Notas |
| --- | --- | --- |
| `name` | `varchar(150)` | Único junto con `business_id` |
| `contact_name` | `varchar(150)` | Opcional |
| `phone` | `varchar(32)` | Opcional |
| `email` | `varchar(254)` | Opcional |
| `lead_time_days` | `integer` | Valor fijo por defecto de 21 días. `suppliers_lead_time_days_check` impide valores negativos |
| `notes` | `text` | Opcional |
| `is_active` | `boolean` | Activo por defecto. La desactivación conserva la fila y sus referencias |

### supplier_prices

| Columna | Tipo | Notas |
| --- | --- | --- |
| `supplier_id` | `uuid` | Referencia compuesta a `suppliers` |
| `perfume_variant_id` | `uuid` | Referencia compuesta a `perfume_variants` |
| `cost` | `integer` | Colones enteros. `supplier_prices_cost_check` exige un valor no negativo |
| `supplier_sku` | `varchar(255)` | Código opcional del proveedor |

La llave única `(business_id, supplier_id, perfume_variant_id)` permite un costo por presentación de cada proveedor. El índice `(business_id, perfume_variant_id, cost)` permite buscar el menor costo de una presentación en la tienda.

### catalog_imports

| Columna | Tipo | Notas |
| --- | --- | --- |
| `supplier_id` | `uuid` | Referencia compuesta a `suppliers` |
| `file_path` | `varchar(255)` | Ruta del archivo importado |
| `status` | `varchar(20)` | `catalog_imports_status_check` admite `previewed` (por defecto) y `confirmed` |
| `column_mapping` | `jsonb` | Relación entre columnas del archivo y campos del catálogo |
| `preview_rows` | `jsonb` | Filas normalizadas y operaciones previstas al revisar el archivo. Se conserva tras confirmar. Las importaciones anteriores a la migración quedan con una lista vacía |
| `stats` | `jsonb` | Resumen de la importación |
| `errors` | `jsonb` | Errores por fila |
| `created_by` | `uuid` | Cuenta de `users` que subió el archivo. Queda nula si se elimina la cuenta |

Los documentos JSON guardan la vista previa y su resultado, cuya estructura depende de las columnas y filas de cada archivo.

### purchase_orders

| Columna | Tipo | Notas |
| --- | --- | --- |
| `supplier_id` | `uuid` | Referencia compuesta a `suppliers` |
| `status` | `varchar(20)` | `purchase_orders_status_check` admite `draft` (por defecto), `sent`, `paid`, `received` y `cancelled` |
| `total_cost` | `integer` | Suma de cantidad por costo unitario de las líneas, en colones. `purchase_orders_total_cost_check` impide valores negativos |
| `paid` | `integer` | Monto registrado en colones, 0 por defecto. `purchase_orders_paid_check` impide valores negativos |
| `sent_at`, `expected_at`, `received_at` | `timestamptz` | Opcionales. La fecha esperada se fija con la fecha de envío y el plazo del proveedor en la zona horaria de la tienda |
| `invoice_reference` | `varchar(255)` | Referencia opcional del pago registrado |
| `notes` | `text` | Opcional |

El total se guarda como resumen de los costos congelados de las líneas para consultar los saldos. El índice `(business_id, supplier_id, status)` permite agrupar las órdenes por proveedor y estado.

### purchase_order_lines

| Columna | Tipo | Notas |
| --- | --- | --- |
| `purchase_order_id` | `uuid` | Referencia compuesta a `purchase_orders`, con borrado en cascada |
| `perfume_variant_id` | `uuid` | Referencia compuesta a `perfume_variants` |
| `quantity` | `integer` | `purchase_order_lines_quantity_check` exige una cantidad positiva |
| `unit_cost` | `integer` | Costo congelado en colones. `purchase_order_lines_unit_cost_check` impide valores negativos |
| `received_quantity` | `integer` | 0 por defecto. `purchase_order_lines_received_quantity_check` exige un valor entre 0 y la cantidad pedida |

Todas las referencias compuestas usan la identidad del recurso junto con `business_id`. La migración agrega también `order_lines (purchase_order_line_id, business_id)` hacia `purchase_order_lines (id, business_id)`, y retira esa llave antes de eliminar las tablas al revertirse.

## Tablas previstas

Existen en el diagrama, pero su detalle llega en el pull request de la migración que las crea (sección 7 de la especificación).

| Grupo | Tablas | Llega con |
|---|---|---|
| Citas | `appointments`, `appointment_perfumes`, `appointment_reminders` | [#59](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/59) (M09) |

## Verificación de las formas normales

Se revisa tabla por tabla. Una dependencia funcional `A → B` significa que A determina a B.

| Tabla | 1FN: valores atómicos, sin grupos repetidos | 2FN: nada depende de parte de la llave | 3FN: nada depende de un atributo que no es llave |
|---|---|---|---|
| `businesses` | Una columna por dato. `settings` es la excepción justificada abajo | Llave de una sola columna (`id`) | Todo describe a la tienda; la zona horaria y el lugar son atributos de la tienda, no de otra entidad |
| `users` | Una cuenta por fila; sin listas | Llave de una sola columna | Nombre, correo y hash dependen de la cuenta. El rol y la tienda no están aquí: viven en `members` y `customers` |
| `members` | Un rol por fila; no hay lista de tiendas | Llave de una sola columna. La llave candidata `(id, business_id)` no introduce dependencias parciales: `id` ya determina `business_id` | `role` y `attends_appointments` dependen del miembro. Nada del usuario ni de la tienda se copia aquí |
| `customers` | Un teléfono por ficha | Llave de una sola columna; `(business_id, user_id)` es una llave candidata y `phone` depende de ambos, no de uno solo | `phone` es un dato de la relación cuenta-tienda: `users` no lo tiene, por lo que no hay un dato que dependa de otro que no sea llave |
| `personal_access_tokens` | Un token por fila; `abilities` es el texto de Sanctum | Llave de una sola columna | Todo describe al token |
| `perfumes` | Una columna por dato. Las notas, las etiquetas y las presentaciones no son listas dentro del perfume: tienen sus tablas | Llave de una sola columna; `(id, business_id)` es una llave candidata y `id` ya determina `business_id` | Marca, nombre, concentración, género, familia y descripción describen al perfume. La tienda y los precios no se copian aquí |
| `perfume_notes` | Una nota por fila, no una lista de notas | Llave de una sola columna; `(business_id, perfume_id, layer, note)` es una llave candidata y ninguna columna depende de una parte de ella | La capa y la nota describen la fila. Nada del perfume se copia aquí |
| `perfume_tags` | Una etiqueta por fila, no una lista | Llave de una sola columna; `(business_id, perfume_id, kind, value)` es una llave candidata y ninguna columna depende de una parte de ella | El tipo y el valor describen la etiqueta. Nada del perfume se copia aquí |
| `perfume_variants` | Un tamaño por fila | Llave de una sola columna; `(business_id, perfume_id, size_ml)` es una llave candidata y los precios dependen de los tres, no de uno solo | `size_ml` y los dos precios describen la presentación. El nombre y la marca no se copian aquí. `sale_price` es la excepción justificada abajo |
| `services` | Un servicio por fila; sin listas | Llave de una sola columna; `(id, business_id)` es una llave candidata y `id` ya determina `business_id` | Nombre, duración, precio, margen, máximo de perfumes y estado describen al servicio. Nada de la tienda se copia aquí |
| `business_hours` | Un tramo por fila: un día con varios tramos tiene varias filas, no una lista de horas | Llave de una sola columna | El día, la apertura y el cierre describen el tramo. Nada de la tienda se copia aquí |
| `staff_schedules` | Un tramo de una persona por fila | Llave de una sola columna | El día, el inicio y el fin describen el tramo de esa persona. Nada del miembro se copia aquí; `business_id` se repite por la llave foránea compuesta, como se justifica abajo |
| `schedule_blocks` | Un bloqueo con un solo rango por fila | Llave de una sola columna | El rango, el motivo, el origen y el identificador externo describen el bloqueo. Un `member_id` nulo significa toda la tienda y no copia ningún dato de ella |
| `waitlist_entries` | Una inscripción por fila | Llave de una sola columna, con `(id, business_id)` para la referencia compuesta de citas | La fecha, las preferencias, el estado y el vencimiento describen la inscripción y su oferta. Servicio, cliente, persona y cita se guardan por referencia |
| `decant_bottles` | Una botella física y sus ml enteros por fila | Llave de una sola columna; `(id, business_id)` permite referencias de la misma tienda | Capacidad, fecha y notas describen la botella; `remaining_ml` y `reserved_ml` son la excepción de concurrencia justificada abajo |
| `decant_movements` | Un movimiento por fila, sin una lista de movimientos en la botella | Llave de una sola columna | Tipo, ml, fecha, motivo y referencias describen ese movimiento; no se copia el nombre del autor |
| `decant_pack_plans` | Una oferta por fila | Llave de una sola columna | Nombre, cantidades, precio, vigencia, tope y estado describen la oferta |
| `decant_packs` | Un paquete comprado por fila; sus canjes viven aparte | Llave de una sola columna | Cliente, oferta, estado y vencimiento describen el paquete; lo que copia de la oferta y `remaining_decants` son las excepciones justificadas abajo |
| `decant_pack_redemptions` | Un decant canjeado por fila | Llave de una sola columna; `(business_id, order_line_id)` es una llave candidata | El paquete y la línea describen el canje; nada del pedido ni del paquete se copia aquí |
| `orders` | Un pedido por fila; sus líneas viven aparte | Llave de una sola columna | Estado, fechas y porcentaje congelado pertenecen al pedido; los resúmenes monetarios se justifican abajo |
| `order_lines` | Una línea de botella o decant por fila | Llave de una sola columna | Cantidad, tamaño solicitado, estado y precio congelado describen la venta de esa línea; el precio no depende del catálogo actual |
| `payments` | Un intento de cobro por fila | Llave de una sola columna; el índice parcial limita intentos pendientes del mismo propósito | Proveedor, referencias, principal y conversión describen el intento; `refunded_amount` es un resumen justificado abajo |
| `refunds` | Una asignación de devolución por fila | Llave de una sola columna | Importe, intento, referencia y resultado pertenecen a la devolución; pago y línea se referencian con su tienda |
| `webhook_events` | Un evento por fila; `payload` conserva el documento externo como una unidad | Llave de una sola columna y candidata `(gateway, event_id)` | Tipo, cuerpo, resultado, error y fecha de procesamiento describen el evento; su alcance global se justifica abajo |
| `customer_notice_attempts` | Un intento por fila | `id` identifica la fila y `(business_id, notice_type, reference_id)` identifica el aviso | La fecha registra el intento; la fila no copia datos del cliente ni del recurso |
| `pulse_values`, `pulse_entries`, `pulse_aggregates` | Un valor, una observación o un agregado por fila | `id` identifica la fila y las llaves del paquete identifican los valores y agregados actualizables | Pulse materializa agregados y guarda el hash derivado de `key` para indexarlo |
| `suppliers` | Un proveedor por fila | `id` y `(business_id, name)` identifican al proveedor | Contacto, plazo, notas y actividad describen al proveedor |
| `supplier_prices` | Un costo y un SKU por fila | `id` y `(business_id, supplier_id, perfume_variant_id)` identifican el costo | Costo y SKU describen la oferta del proveedor para esa presentación |
| `catalog_imports` | Una importación por fila, con el mapeo y sus resultados como documentos | Llave de una sola columna | Archivo, estado, documentos y autor describen la importación |
| `purchase_orders` | Una orden por fila y sus líneas en otra tabla | Llave de una sola columna | Estado, fechas, monto registrado y referencia describen la orden. El total se justifica abajo |
| `purchase_order_lines` | Una presentación pedida por línea | Llave de una sola columna | Cantidades y costo congelado describen la línea de compra |

Las tablas previstas se revisan contra esta misma tabla cuando se crean.

## Excepciones deliberadas

Cada una se aparta de la 3FN o de la regla de llaves con una razón. Las cuatro primeras son las que pide el issue [#35](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/35).

| Excepción | Por qué es correcta |
|---|---|
| `perfume_variants.sale_price` se guarda y se recalcula | Es calculable (costo del proveedor más el margen, o el precio manual; R1 a R3), pero la vitrina y los pedidos lo leen en cada petición y no deben recalcularlo con los costos de todos los proveedores. Lo recalculan [#43](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/43) al fijar o cambiar el precio y la importación del catálogo ([#174](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/174)). `sale_price_override` guarda la decisión del dueño, que no se puede derivar |
| `order_lines.unit_price` congela el precio | No es un dato derivado: es el hecho histórico de a cuánto se vendió. Cambiar el precio de la presentación no debe alterar pedidos pasados (sección 7: «precio congelado al crear») |
| `orders.deposit_percent` congela la condición del pedido | Es el porcentaje aceptado al crear el pedido, no el ajuste vigente de la tienda. Cambiar el ajuste después no recalcula un pedido existente |
| `orders.subtotal`, `due_now`, `paid`, `balance` | Son resúmenes guardados para lectura y bloqueo del pedido. `OrderAmounts` los calcula desde las líneas y el porcentaje congelado; la aplicación actualiza el pago confirmado y su efecto sobre el pedido en una sola transacción |
| `decant_bottles.remaining_ml`, `reserved_ml` | La reserva concurrente de R9 exige decidir con un `UPDATE` condicional y un `CHECK` en la misma fila. La fila conserva el saldo inicial registrado y las operaciones posteriores guardan el cambio y su movimiento de forma atómica |
| `decant_packs.total_decants`, `ml_per_decant`, `max_price_per_ml` copian la oferta | No dependen de `decant_pack_plans`: son lo que el cliente compró. Editar la oferta después no cambia los paquetes ya comprados ([#144](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/144)), igual que `order_lines.unit_price` congela el precio |
| `decant_packs.remaining_decants` | Se puede derivar de `total_decants` menos los canjes, pero el canje concurrente de R34 exige decidir con un `UPDATE` condicional y un `CHECK` en la misma fila ([#147](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/147)), como los ml de las botellas |
| `payments.charged_amount`, `exchange_rate` | Conservan el importe real de aquel cobro y su conversión, aunque cambie después el tipo de cambio de la tienda. CRC se guarda en colones enteros y USD en centavos; los montos enviados por HTTP son responsabilidad del adaptador |
| `payments.refunded_amount` | Resume el principal devuelto para impedir un exceso al bloquear el pago. Solo crece con un reembolso confirmado y se actualiza junto con el reembolso y su efecto sobre el pedido |
| `refunds.charged_amount` | Congela lo que se pidió a la pasarela en su unidad. Con PayPal depende del tipo de cambio del pago y de las devoluciones que salieron antes, así que recalcularlo después podría dar otro centavo; también es lo que se compara con la respuesta y el aviso de la pasarela ([#97](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/97)) |
| `webhook_events` no tiene `business_id` | El evento de la pasarela llega antes de saber a qué tienda pertenece, y se identifica por `(gateway, event_id)` para procesarse una sola vez (R38). La tienda se obtiene después, por el pago que el evento menciona. No tiene política de fila porque no tiene `business_id` |
| `business_id` se repite en las tablas hijas | Una tabla hija como `appointments` lleva `business_id` aunque su padre ya lo implique. Es lo que permite las llaves foráneas compuestas `(parent_id, business_id)` hacia la llave `(id, business_id)` del padre, que impiden que una fila apunte al recurso de otra tienda (R56), y la política de fila directa. Los dos valores no pueden discrepar: lo garantiza la llave compuesta |
| `businesses.settings` es un `jsonb` | Guarda los ajustes por tienda (sección 10 de la especificación). Cada ajuste se lee y se escribe entero y ninguno se consulta ni se une con otras tablas; un `CHECK` exige que sea un objeto. Si un ajuste necesitara consultarse o validarse por columna, se promueve a columna |
| `personal_access_tokens.id` es `bigint` y no `uuid` | La tabla es de Sanctum: el token que recibe el cliente tiene la forma `<id>\|<secreto>` y Sanctum busca la fila por ese número. No es un identificador del negocio. Su dueño sí se identifica con un `uuid` (`tokenable_id`) |
| `personal_access_tokens` no tiene llave foránea a `users` | Sanctum define la relación polimórfica `tokenable_type`/`tokenable_id`. Un token cuya cuenta ya no existe no autentica a nadie |
| `catalog_imports.column_mapping`, `preview_rows`, `stats`, `errors` | Los documentos guardan la configuración, la vista previa y el resultado de la importación como unidades de lectura |
| `purchase_orders.total_cost` se calcula a partir de las líneas | Conserva el total de los costos congelados y facilita consultar el saldo por proveedor |
| `review_summaries.reviews_count`, `average_rating` y `distribution` se calculan de `reviews` | Son una foto del momento del resumen: el texto y los números describen siempre las mismas reseñas |

### Excepciones previstas por la especificación

Las columnas de la sección 7 que guardan un valor calculable se justifican, o se rechazan, en el pull request que crea su tabla:

| Columna | Por qué se prevé guardarla |
|---|---|
| `appointments.blocked_until` | Fin de la cita más su margen; la restricción de exclusión (R14) la necesita como columna |

`Payable` es el concepto del dominio para lo que se cobra. La persistencia lo guarda con una columna por tipo, `payments.order_id` o `payments.decant_pack_id` desde [#143](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/143), cada una con su llave foránea compuesta, y `payments_payable_check` exige exactamente una: no hay un identificador polimórfico sin validar.

## Lista blanca de `BusinessKeysTest`

`BusinessKeysTest` lee `pg_constraint` y `pg_index` y falla si una llave única, de exclusión o foránea de una tabla con `business_id` no incluye `business_id`, salvo las de `KEYS_WITHOUT_BUSINESS`. PostgreSQL revisa esas llaves sin aplicar las políticas de fila, por lo que cada excepción es deliberada.

| Llave | Tabla | Por qué no incluye `business_id` |
|---|---|---|
| `members_user_id_unique` | `members` | Cada persona del personal pertenece a una sola tienda: la llave debe ser global, porque una por tienda permitiría que la misma cuenta fuera personal de dos |
| `members_user_id_foreign` | `members` | `users` no pertenece a ninguna tienda: una llave compuesta con `business_id` no tendría a qué apuntar |
| `customers_user_id_foreign` | `customers` | Igual: la cuenta no pertenece a una tienda; el mismo cliente tiene una ficha en cada tienda donde opera |
| `decant_movements_user_id_foreign` | `decant_movements` | El autor es una cuenta global `users`; la botella y la línea referenciadas sí se protegen por llaves compuestas con `business_id` |
| `catalog_imports_created_by_foreign` | `catalog_imports` | La cuenta que sube el archivo pertenece a `users`. El proveedor referenciado queda ligado a la tienda con una llave compuesta |

`payments.recorded_by` referencia al miembro de la tienda mediante `(recorded_by, business_id)` y no necesita una excepción a esta regla.

## Excepciones de la seguridad a nivel de fila

Cuatro tablas del modelo de negocio no tienen política porque no tienen `business_id`: `businesses` (cada fila es una tienda), `users` (una cuenta puede ser cliente de varias tiendas), `personal_access_tokens` (el token pertenece a la cuenta) y `webhook_events` (recepción global de eventos todavía sin tienda resuelta). La razón y el mecanismo completos están en [database.md](database.md#excepciones).

Las tres tablas de Pulse registran métricas de toda la plataforma. El acceso al panel se protege por HTTPS con credenciales de operación. [Tablas de Laravel Pulse](#tablas-de-laravel-pulse).

`decant_movements` sí tiene `business_id` y RLS forzado. Su excepción es de permisos: usa políticas separadas de lectura e inserción para conservar el historial, en lugar de una política `ALL`. `orders` y `payments` agregan una política de lectura para el dueño del esquema; la aplicación sigue sin poder usarla, y las funciones `SECURITY DEFINER` comprueban la propiedad del recurso por la cuenta autenticada antes de devolver su tienda.

## Regla para cada migración nueva

Un pull request que agrega una migración con una tabla:

1. Agrega en este documento el detalle de la tabla: columnas, tipos, llaves primarias, únicas y foráneas, `CHECK` y política de fila.
2. Verifica su 1FN, 2FN y 3FN en la tabla de [verificación](#verificación-de-las-formas-normales).
3. Si se aparta de la 3FN (un valor calculable guardado, una columna repetida), justifica la excepción en [Excepciones deliberadas](#excepciones-deliberadas).
4. Si una llave única o foránea de una tabla con `business_id` no incluye `business_id`, la agrega a `KEYS_WITHOUT_BUSINESS` y su justificación a la [lista blanca](#lista-blanca-de-businesskeystest).
5. Si la tabla lleva `business_id`, cumple los pasos de [Cómo agregar una tabla de una tienda](database.md#cómo-agregar-una-tabla-de-una-tienda).
6. Si la tabla era una de las previstas, quita su fila de [Tablas previstas](#tablas-previstas) y le da su detalle.
7. Un término o un estado nuevo se agrega a [ubiquitous-language.md](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/blob/main/docs/ubiquitous-language.md).

## Citas de prueba ([#59](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/59))

`appointments` guarda cada cita de una tienda con su servicio, su cliente y la persona que atiende, el inicio, el fin y
`blocked_until` (el fin más el margen del servicio). El estado es uno de `held`, `confirmed`, `cancelled`, `completed`,
`no_show` o `expired`, y una cita `held` exige `hold_expires_at`; `cancelled_at` y `cancel_reason` llegan con [#66](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/66).
`appointment_perfumes` guarda los perfumes que se van a probar, uno por perfume y cita, con el `business_id` de la cita.
Una cita originada en la lista de espera guarda `waitlist_entry_id` con la referencia compuesta que se describe en [waitlist_entries](#waitlist_entries).

`google_event_id` (`varchar(64)`, opcional) guarda el evento de la cita en el Google Calendar de quien atiende ([#182](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/182)). Se deriva del `id` de la cita y queda nulo mientras no haya evento.

La restricción `appointments_member_slot_exclusion` impide que una persona tenga dos citas activas (`held` o `confirmed`)
cuyos rangos `[starts_at, blocked_until)` se crucen. Al ser un rango semiabierto, una cita puede empezar justo cuando
termina el margen de la anterior. `blocked_until` se guarda en lugar de calcularse para que la restricción no dependa de
la duración ni del margen vigentes del servicio.

`appointment_reminders` guarda los recordatorios de cada cita ([#162](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/162)): `type` es `first` o `second` (`appointment_reminders_type_check`), `send_at` es la hora a la que sale, `send_until` es hasta cuándo puede salir tarde y `sent_at` queda nulo hasta que se entrega a los avisos. Hay uno por cita y tipo, y `(appointment_id, business_id)` apunta a la cita de la misma tienda. El índice parcial `appointment_reminders_due_idx` cubre los que faltan por enviar. Tiene su política `appointment_reminders_business_isolation`, habilitada y forzada.

Las otras dos tablas tienen su política `<tabla>_business_isolation`, habilitada y forzada. Desde [#64](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/64), `appointments_definer_read`
da solo lectura al dueño del esquema, igual que `orders_definer_read`, para que la rama `appointment` de
`fn_customer_resource_business` resuelva la tienda de una cita cuando su cliente autenticado todavía no tiene contexto
(`GET /api/v1/cuenta/citas/{cita}`): la función une la cita con su ficha de `customers` por `customer_id` y
`business_id`, y responde la tienda solo si esa ficha es del usuario de la sesión; si no, responde `NULL` y la API, 404.
