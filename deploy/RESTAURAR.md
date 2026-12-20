# Restaurar un backup (F1-22)

Cada noche (01:30) `backup:run` crea un `.zip` con la base de datos y los archivos
subidos (logos, fotos). Se guarda en el VPS (`storage/app/private/crm-delivery/`)
y en Cloudflare R2 (bucket `crm-delivery-backups`, carpeta `crm-delivery/`).
El zip va cifrado con `BACKUP_ARCHIVE_PASSWORD`: **sin esa contraseña no se abre**.

Todos los comandos, en la carpeta del proyecto y como el usuario web:

    cd /home/xatrix/web/delibistro.xatrix.co/private/crm-delivery

## 1. Ver qué backups hay

    sudo -u xatrix -H php8.3 artisan crm:probar-r2      # los de R2
    sudo -u xatrix -H php8.3 artisan backup:list        # resumen local y R2

## 2. Restaurar la base de datos

Esto **reemplaza todos los datos actuales**. Antes, saca un backup del estado
actual por si hay que volver atrás: `sudo -u xatrix -H php8.3 artisan backup:run --only-db`.

    sudo -u xatrix -H php8.3 artisan down
    # Desde R2 (la ruta tal como la lista crm:probar-r2):
    sudo -u xatrix -H php8.3 artisan crm:restaurar-backup crm-delivery/2026-12-20-01-30-00.zip --disco=r2
    # O desde el disco del VPS:
    sudo -u xatrix -H php8.3 artisan crm:restaurar-backup crm-delivery/2026-12-20-01-30-00.zip --disco=local
    sudo -u xatrix -H php8.3 artisan up

El comando descarga el zip, lo abre con `BACKUP_ARCHIVE_PASSWORD`, saca
`db-dumps/*.sql.gz` y lo carga con `mysql`. Después todos deben volver a entrar.

## 3. Restaurar los archivos subidos (si se perdieron)

    sudo -u xatrix -H php8.3 artisan tinker --execute="file_put_contents('/tmp/b.zip', Storage::disk('r2')->get('crm-delivery/ARCHIVO.zip'));"
    7z x /tmp/b.zip -o/tmp/backup       # pide la contraseña (unzip no abre AES-256)
    cp -r /tmp/backup/public/.  storage/app/public/
    cp -r /tmp/backup/private/. storage/app/private/
    chown -R xatrix:xatrix storage/app
    rm -rf /tmp/b.zip /tmp/backup

## 4. Servidor nuevo (se perdió el VPS)

1. Instalar el proyecto como en una instalación nueva (`deploy/`), con el **mismo
   `APP_KEY`** del `.env` anterior: los teléfonos y direcciones de los clientes van
   cifrados con esa llave y sin ella no se pueden leer.
2. Poner en el `.env` las llaves de R2 y `BACKUP_ARCHIVE_PASSWORD`; `php artisan optimize`.
3. `php artisan migrate --force` (crea las tablas) y luego los pasos 2 y 3.

Guarda fuera del servidor (gestor de contraseñas): `APP_KEY`, `BACKUP_ARCHIVE_PASSWORD`
y las llaves de R2.

## Prueba de restauración

Hacerla al menos una vez al configurar R2 y luego cada pocos meses, en local o en
una base de prueba (nunca sobre producción sin necesidad):

1. Descargar el último backup de R2.
2. Restaurarlo en una base vacía (`DB_DATABASE` de prueba) con `crm:restaurar-backup`.
3. Entrar y revisar que estén las empresas, pedidos y clientes (con teléfonos legibles).

Registro de pruebas:

| Fecha | Backup | Dónde | Resultado |
|---|---|---|---|
| 2026-12-20 | backup local cifrado (AES-256), solo base | Local (Windows), base aparte `delivery_crm_prueba_restauracion` | Correcto: 36 tablas, 89 pedidos y 12 clientes, igual que la original |
|  | primer backup de R2 | VPS |  |
