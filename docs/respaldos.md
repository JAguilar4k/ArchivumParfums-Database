# Respaldos de PostgreSQL (#4)

El respaldo diario corre a las 03:30 de Costa Rica como `postgres` por el socket local. El superusuario puede leer todas las filas protegidas por `FORCE ROW LEVEL SECURITY`. El archivo contiene datos de todas las tiendas y se guarda en formato custom de PostgreSQL 18 con permisos 600.

## 1. Instalar y ejecutar el respaldo

Julián coordina la instalación del cron en el VPS y la elección del destino externo privado. En un VPS nuevo, `deploy/provision.sh` de Backend instala el programa y el cron. Para un VPS ya aprovisionado, usar la versión publicada de Backend y ejecutar como operador con `sudo`:

```bash
repo=/srv/archivum/ArchivumParfums-Hexagonal
sudo apt-get install -y cron rclone
sudo install -d -o postgres -g postgres -m 700 /var/backups/archivum
sudo install -d -o root -g postgres -m 750 /etc/archivum
sudo install -m 755 "$repo/deploy/backup.sh" /usr/local/sbin/archivum-backup
sudo install -m 644 "$repo/deploy/archivum-backup.cron" /etc/cron.d/archivum-backup
sudo systemctl enable --now cron
```

Para guardar una copia fuera del VPS, configurar el remoto con `sudo -H -u postgres rclone config` y conservar las credenciales en la configuración de `rclone` del servidor. Crear `/etc/archivum/backup.env` con propietario `root:postgres`, permisos `640` y una línea como `BACKUP_REMOTE='destino-privado:archivum'`. El respaldo local funciona sin ese archivo. Si se configura el destino, un fallo de `rclone copy` hace fallar la ejecución y el respaldo local sigue disponible para reintentar.

Ejecutar el primer respaldo y comprobar los archivos generados:

```bash
sudo -H -u postgres /usr/local/sbin/archivum-backup
sudo -H -u postgres ls -l /var/backups/archivum
```

El script verifica el índice con `pg_restore --list` y publica el archivo como `archivum-AAAAMMDD.dump`. Conserva 14 días de respaldos locales y elimina solo archivos `archivum-*.dump` más antiguos. Si hay copia externa, confirmar que contiene el archivo del día.

## Retención

| Dónde | Días | Quién borra |
| --- | ---: | --- |
| VPS, `/var/backups/archivum` | 14 | `archivum-backup`, cada ejecución |
| Destino externo privado | 30 | `archivum-backup`, con `rclone delete --min-age 30d` después de copiar el del día |

La retención externa se puede cambiar con `BACKUP_REMOTE_RETENTION_DAYS` en `/etc/archivum/backup.env`; debe ser un entero mayor que cero. Si la copia falla, no se borra nada en el destino, así que nunca se queda sin el respaldo más reciente. Solo se borran archivos `archivum-*.dump`: no guardar otra cosa con ese nombre en el destino.

Los 30 días son una decisión provisional del 19/12/2026, pendiente de revisión en el pull request. Definen cuánto tarda en desaparecer de los respaldos una cuenta eliminada con [Eliminar mi cuenta](https://github.com/JAguilar4k/ArchivumParfums-Hexagonal/issues/112): a lo sumo 30 días después de la eliminación. El aviso de privacidad debe decir ese plazo (Ley 8968).

## 2. Restaurar en una base nueva

Usar PostgreSQL 18 y el código de Backend correspondiente al respaldo. Si el archivo viene del destino externo, descargarlo primero a una ruta local privada. El ejemplo usa el archivo del día y una base nueva llamada `archivum_restauracion`:

```bash
repo=/srv/archivum/ArchivumParfums-Hexagonal
archivo="/var/backups/archivum/archivum-$(TZ=America/Costa_Rica date +%Y%m%d).dump"
time sudo bash "$repo/deploy/restore.sh" "$archivo" archivum_restauracion
```

El script rechaza `archivum_hexagonal` y cualquier base que ya exista. Si faltan `archivum_owner` o `archivum_app`, crea solo los roles que falten con sus definiciones en `roles.sql` y pide sus contraseñas en la terminal. Usar las contraseñas que espera la configuración de Laravel. La restauración aplica el dump en una transacción con `--no-owner --role=archivum_owner`.

Revisar `migrate:status` para confirmar que aparecen las migraciones del respaldo. Comparar el conteo de perfumes por tienda que muestra el script con el del origen al momento del respaldo, si se registró. El comando usa `DB_DATABASE` solo para la verificación. Si falla después de crear la base, revisar el error y usar otro nombre para el siguiente intento.

## 3. Verificar el aislamiento por tienda

Conectarse a la base restaurada con `archivum_app`. En una sesión nueva, ejecutar:

```bash
psql -X -h 127.0.0.1 -U archivum_app -d archivum_restauracion -W
```

```sql
SELECT nullif(current_setting('app.business_id', true), '') IS NULL AS sin_tienda;

SELECT relrowsecurity AS rls, relforcerowsecurity AS rls_forzada
FROM pg_class WHERE oid = 'public.perfumes'::regclass;

SELECT policyname FROM pg_policies WHERE schemaname = 'public' AND tablename = 'perfumes';
SELECT count(*) AS filas_visibles FROM public.perfumes;
```

Esperar `sin_tienda`, `rls` y `rls_forzada` verdaderos, la política `perfumes_business_isolation` y cero filas visibles. Para comprobar la otra dirección, tomar un `business_id` con perfumes del conteo de restauración y usarlo en la misma sesión:

```sql
BEGIN;
SET LOCAL app.business_id = '<uuid-de-la-tienda>';
SELECT business_id, count(*) FROM public.perfumes GROUP BY business_id;
ROLLBACK;
```

Debe aparecer solo esa tienda, con su conteo restaurado. Registrar la fecha y el tiempo de `time` en minutos después de verificar ambos casos.

## Prueba de restauración

| Fecha | Dónde | Resultado | Minutos |
| --- | --- | --- | ---: |
| 2026-12-07 | Equipo local, PostgreSQL 18, datos de demostración | Mismas filas, dueños, privilegios y políticas que el origen. Sin tienda, `archivum_app` ve 0 filas. | 0,03 |
| | VPS | | |
