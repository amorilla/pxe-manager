# PXE Manager
TODO:
Probar a quitar configuración de www.conf i reiniciar php-fpm i httpd.

Separar manage.pxe2.iesthosicodina.cat


Interfaz web en PHP para gestionar sistemas live en un servidor PXE.

## Requisitos

- PHP 7.4+ (8.0+)
- MySQL/MariaDB
- Apache con mod_rewrite
- Extensiones PHP: pdo_mysql, fileinfo, zip

## Instalación

### 1. Base de datos

```bash
mysql -u root -p < config/schema.sql
```

### 2. Configuración

Edita `config/config.php.demo` y ajusta:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'pxe_manager');
define('DB_USER', 'pxe_user');
define('DB_PASS', 'tu_contraseña');

define('PXE_BASE_DIR', '/srv/pxe');
define('TFTP_DIR',     '/tftpboot');
define('PXELINUX_CFG',    TFTP_DIR . '/ipxe/lives.ipxe');
define('PXE_HTTP',        'http://192.168.1.1');
define('NFS_SERVER_IP',   '192.168.1.1');

define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024 * 1024); // 10 GB
define('UPLOAD_TMP_DIR',  TFTP_DIR . '/uploads_tmp');

define('SESSION_LIFETIME', 3600); // 1 hora

define('REQUIRED_FILES', ['squashfs.img', 'vmlinuz', 'initrd.img']);

define('AUTH_HOST', 'users.local.net');
define('AUTH_USER', 'pxe_user');
define('AUTH_PASS', 'tu_contraseña');
define('AUTH_DB',   'ip');
```

### 3. Usuario MySQL

```sql
CREATE USER 'pxe_user'@'%' IDENTIFIED BY 'tu_contraseña';
GRANT ALL PRIVILEGES ON pxe_manager.* TO 'pxe_user'@'%';
GRANT SELECT ON ip.usuarios TO 'pxe_user'@'%';
FLUSH PRIVILEGES;
```

### 4. Permisos en el servidor

El usuario del servidor web (www-data / apache) necesita escribir
en los directorios PXE y TFTP:

```bash
# Directorio PXE (ficheros squashfs, vmlinuz, initrd)
chown -R www-data:www-data /srv/pxe
chmod -R 755 /srv/pxe

# Fichero de configuración PXE
chown www-data:www-data /tftpboot/pxelinux.cfg/default
chmod 644 /tftpboot/pxelinux.cfg/default

# Directorio temporal de subidas
chown www-data:www-data uploads_tmp/
chmod 750 uploads_tmp/
```

### 5. PHP.ini para ficheros grandes

Edita `/etc/php.ini`:
```ini
upload_max_filesize = 10G
post_max_size       = 10G
max_execution_time  = 3600
max_input_time      = 3600
memory_limit        = 256M
```
systemctl restart httpd

Edita `/etc/php-fpm.d/www.conf`:
```
php_admin_value[upload_max_filesize] = 10G
php_admin_value[post_max_size]       = 10G
php_admin_value[max_execution_time]  = 3600
php_admin_value[max_input_time]      = 3600
php_admin_value[memory_limit]        = 256M
```
systemctl restart php-fpm

### 6. Apache VirtualHost

```apache
# Apache /etc/httpd/conf.d/010-pxe-manager.conf
<VirtualHost *:443>
    ServerName pxe2.iesthosicodina.cat
    DocumentRoot /var/www/html

    SSLEngine on
    SSLCertificateFile /etc/pki/tls/certs/iesthosicodina.cat.crt
    SSLCertificateKeyFile /etc/pki/tls/private/iesthosicodina.cat.key

    <Directory /var/www/html>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# Redirigir HTTP a HTTPS
<VirtualHost *:80>
    ServerName pxe2.iesthosicodina.cat
    Redirect permanent / https://pxe2.iesthosicodina.cat/
</VirtualHost>


<VirtualHost *:80>
    ServerName pxe2.iesthosicodina.cat
    DocumentRoot /var/www/html

    <Directory /var/www/html>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### 7. Canvis al servidor pxe2:
### firewall

```
sudo firewall-cmd --add-service=https --permanent
sudo firewall-cmd --reload
firewall-cmd --list-all
```

### permissos:
Owner: www-data per a l'upload web
Permisos: llegibles per tothom (NFS clients)

```
chown -R www-data:www-data /srv/pxe
find /srv/pxe -type d -exec chmod 755 {} \;
find /srv/pxe -type f -exec chmod 644 {} \;
```

### export NFS
/etc/exports:

```
/images/nfs_ssoo *(ro,sync,no_subtree_check,no_root_squash)
/srv/pxe         *(ro,sync,no_subtree_check,no_root_squash)
```

### Aplica canvis:

```
exportfs -ra
exportfs -v   # verificar
```

### Comprovació des d'un client de la xarxa, muntar i comprovar

```
mount -t nfs pxe2.iesthosicodina.cat:/srv/pxe /mnt/test
ls /mnt/test
umount /mnt/test
```

## Autenticación externa

La autenticación la realiza el sistema externo mediante `verify_login_mysql($nif, $password)`.
El fichero de login externo se configura en `config/config.php`:

```php
define('EXTERNAL_LOGIN_FILE', '/var/www/ip/includes/login.php');
```

- Cualquier usuario válido del sistema externo puede acceder automáticamente (se crea como usuario normal en el primer acceso).
- Los permisos de administrador del PXE Manager se gestionan localmente desde la sección "Usuaris".

## Primer acceso

1. Accede con tu NIF y contraseña del sistema externo.
2. Si es el primer usuario, será creado como usuario normal.
3. Para dar permisos de admin al primer usuario, ejecuta directamente en MySQL:

```sql
UPDATE users SET is_admin = 1 WHERE username = 'TU_NIF';
```

## Estructura de ficheros

```
/var/www/pxe-manager/
├── config/
│   ├── config.php       ← Configuración principal
│   └── schema.sql       ← Esquema de base de datos
├── includes/
│   ├── functions.php    ← Funciones auxiliares
│   └── layout.php       ← Cabecera/pie HTML
├── uploads_tmp/         ← Directorio temporal (vacío)
├── index.php            ← Login
├── dashboard.php        ← Panel principal
├── systems.php          ← Gestión de sistemas
├── check_field.php      ← Comprobación de identificadores
├── upload.php           ← Subida de ficheros
├── log.php              ← Log de actividad
├── users.php            ← Gestión de usuarios (admin)
├── logout.php           ← Cierre de sesión
└── .htaccess            ← Seguridad Apache
```

## Estructura PXE generada

```
/srv/pxe/
├── fedora/
│   ├── squashfs.img
│   ├── vmlinuz
│   └── initrd.img
└── ubuntu/
    ├── squashfs.img
    ├── vmlinuz
    └── initrd.img

/tftpboot/pxelinux.cfg/default   ← Menú PXE (generado automáticamente)
```
