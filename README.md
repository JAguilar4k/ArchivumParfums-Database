# ArchivumParfums · Base de datos

Esquema y aprovisionamiento de PostgreSQL 18 para [ArchivumParfums](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal). Este repositorio versiona las migraciones de Laravel, los roles de PostgreSQL y el modelo de datos.

| Archivo | Responsabilidad |
|---|---|
| `*_*.php` | Migraciones reversibles con tablas, restricciones, extensiones, funciones y políticas de seguridad a nivel de fila. |
| [`roles.sql`](roles.sql) | Creación inicial de `archivum_owner`, `archivum_app`, `archivum_maintenance` y las bases de desarrollo y pruebas. |
| [`docs/database.md`](docs/database.md) | Convenciones del esquema, roles y aislamiento entre tiendas. |
| [`docs/data-model.md`](docs/data-model.md) | Diagrama, tablas y justificación de la normalización. |
| [`docs/respaldos.md`](docs/respaldos.md) | Respaldo diario y restauración de la base. |

## Instalación

El backend fija un commit de este repositorio como submódulo en `archivum-api-hexagonal/database/migrations`. Cloná el backend con el submódulo o inicializalo desde un checkout existente.

```bash
git clone --recurse-submodules https://github.com/JAguilar4k/ArchivumParfums-Hexagonal.git
cd ArchivumParfums-Hexagonal
git submodule update --init --recursive
```

Seguí la instalación del [backend](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/tree/main/archivum-api-hexagonal) para configurar `.env`, Composer y las conexiones. Si aprovisionás un servidor nuevo manualmente, ejecutá `roles.sql` una sola vez como superusuario, desde la raíz de este repositorio.

```bash
psql -U postgres -v ON_ERROR_STOP=1 -v owner_password='…' -v app_password='…' -v maintenance_password='…' -f roles.sql
```

Desde `archivum-api-hexagonal`, ejecutá las migraciones con el rol dueño.

```bash
php artisan migrate --database=pgsql_admin
```

PostgreSQL garantiza la integridad, el aislamiento por tienda y las restricciones de concurrencia. El backend aplica su filtro por `business_id`, implementa los casos de uso y mantiene las fábricas y los datos ficticios de prueba. La [especificación](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/blob/main/docs/especificacion.md) define las reglas del negocio.

## Cambios del esquema

Trabajá cada cambio en una rama de este repositorio, asociado a un issue y a un PR revisado. Conservá el nombre de cada migración aplicada. Después de integrar el cambio de esquema, actualizá el commit del submódulo en un PR del [backend](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal) con cualquier cambio de aplicación que lo use.

El job `Database` comprueba la sintaxis PHP y los roles, la propiedad de las bases y los permisos en PostgreSQL 18. El CI del backend aplica las migraciones fijadas y ejecuta Pest con el rol de la aplicación, incluidas las pruebas de seguridad por fila, concurrencia y reversibilidad. Para validar un cambio de esquema antes de integrar, usá su commit en el submódulo de una copia local del backend y ejecutá `composer test` con una base de pruebas.

## Uso de IA

Claude Code escribió la migración de `customers.whatsapp_consent_at` para el consentimiento de los avisos por WhatsApp ([#352](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/352)) y su documentación. Se probó con Pest en el backend contra PostgreSQL 18, con su aplicación y su reversión. Revisión del equipo pendiente.

Codex escribió la migración de `business_roles` para los roles de la tienda ([#28](https://github.com/JAguilar4k/ArchivumParfums-Database/issues/28)) y su documentación, y Claude Code la revisó. Sus pruebas corren en el backend. Revisión del equipo pendiente.

Codex escribió la migración de `daily_exchange_rates` y documentó su vigencia global y sus permisos ([backend #395](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/395)). Revisión del equipo pendiente.

Codex escribió el rol de mantenimiento ([#16](https://github.com/JAguilar4k/ArchivumParfums-Database/issues/16)) y la migración de `appointment_reminders` ([JAguilar4k/ArchivumParfums-Hexagonal#162](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/162)), y Claude Code los completó y documentó. Revisión del equipo pendiente.

Codex escribió la guía de respaldo y restauración ([#4](https://github.com/JAguilar4k/ArchivumParfums-Database/issues/4)), y Claude Code probó la restauración en un PostgreSQL 18 local. Revisión del equipo pendiente.

Codex escribió la migración de `waitlist_entries` para la lista de espera ([#15](https://github.com/JAguilar4k/ArchivumParfums-Database/issues/15)) y su documentación. Revisión del equipo pendiente.

Codex preparó la extracción del historial y la configuración inicial de este repositorio, conservó los archivos de migración y adaptó la documentación. Verificó que las 40 migraciones coinciden con el backend de origen y que pasan el análisis de sintaxis. También ejecutó el aprovisionamiento y las consultas de permisos en una instancia aislada de PostgreSQL 18.6. El equipo revisa el cambio en el [issue de coordinación](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/338).

Codex escribió la migración de `customer_notice_attempts` para las confirmaciones por WhatsApp ([#166](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/166)), y Claude Code la trasladó desde el backend con su documentación. Sus pruebas de esquema corren en el backend.

Claude Code escribió la migración de `users.is_platform_admin` para quien administra la plataforma ([#347](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/347)) y su documentación. Se probó con Pest en el backend contra PostgreSQL 18, con su aplicación y su reversión.

Codex escribió la migración de las tablas de Laravel Pulse a partir de la del paquete ([#180](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/180)) y su documentación. Claude Code la revisó y corrió la suite de Pest del backend contra PostgreSQL 18. La revisión del equipo está pendiente.

Claude Code escribió las vistas de los reportes `v_daily_revenue` y `v_perfume_sales` ([#139](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/139), [#140](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/140)) y su documentación. Las comprobó con las pruebas del backend en PostgreSQL 18. Queda pendiente la revisión del equipo.

Claude Code escribió la migración de `customer_notifications` y del canal de `customer_notice_attempts` para los avisos al cliente ([#161](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/161)) y su documentación. Se probó con Pest en el backend contra PostgreSQL 18, con su aplicación y su reversión.
