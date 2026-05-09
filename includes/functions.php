<?php
require_once __DIR__ . '/../config/config.php';

// ─── Base de datos ─────────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            db_error_page($e->getMessage());
        }
    }
    return $pdo;
}

function connecta(string $base): mysqli {
    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli(AUTH_HOST, AUTH_USER, AUTH_PASS, $base);
    if ($mysqli->connect_errno) {
        db_error_page(
            "mysqli: " . $mysqli->connect_error .
            " (codi " . $mysqli->connect_errno . ")" .
            " — Host: " . AUTH_HOST . ", Base: " . htmlspecialchars($base, ENT_QUOTES, 'UTF-8')
        );
    }
    mysqli_set_charset($mysqli, "utf8");
    return $mysqli;
}

function tanca_bd(mysqli $dbd): void {
    mysqli_close($dbd);
}

function verify_login_mysql(string $usernif, string $pas): array {
    $ok     = false;
    $usuari = '';

    $dbd = connecta(AUTH_DB);

    // Desactivar excepcions automàtiques de mysqli per controlar-les nosaltres
    mysqli_report(MYSQLI_REPORT_OFF);

    $nif = mysqli_real_escape_string($dbd, $usernif);
    $sql = "SELECT Nombre, Apellido1, Activo, Grupo, Password
            FROM usuarios WHERE Nif = '$nif'";

    $res = mysqli_query($dbd, $sql);
    if ($res === false) {
        $err = mysqli_error($dbd);
        tanca_bd($dbd);
        db_error_page("Error en la consulta d'autenticació: " . $err);
    }

    if (mysqli_num_rows($res) === 1) {
        $registre = mysqli_fetch_array($res, MYSQLI_ASSOC);
        if ($registre && sha1($pas) === $registre['Password']) {
            if ($registre['Activo'] &&
                in_array($registre['Grupo'], ['Profe', 'Root', 'Admi'])) {
                $ok     = true;
                $usuari = $registre['Nombre'] . ' ' . $registre['Apellido1'];
            }
        }
    }

    tanca_bd($dbd);
    return [$ok, $usuari];
}

function db_error_page(string $detail = ''): void {
    // Limpiar cualquier salida anterior
    if (ob_get_level()) ob_end_clean();
    http_response_code(503);
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PXE Manager — Error de connexió</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #e8f0f8; font-family: arial, helvetica, sans-serif;
            font-size: 14px; min-height: 100vh; display: flex; flex-direction: column;
        }
        #cabecera {
            background: #336699; border-bottom: 3px solid #003366;
            padding: 10px; text-align: center;
        }
        #cabecera h1 {
            font-family: georgia, serif; font-size: 20px; color: #ffffff;
            letter-spacing: 1px; text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }
        #cabecera p { font-size: 11px; color: #cce0f5; margin-top: 2px; }
        #marco {
            flex: 1; display: flex; align-items: center;
            justify-content: center; padding: 30px 20px;
        }
        .caja { width: 100%; max-width: 500px; }
        .cuadro { background: #ffffff; border: 1px solid #aabbcc; }
        .cuadro-titulo {
            background: #faeaea; border-bottom: 1px solid #cc8888;
            padding: 6px 10px; font-size: 13px; font-weight: bold;
            color: #cc2200; text-transform: uppercase;
        }
        .cuadro-cuerpo { padding: 16px; }
        .cuadro-cuerpo p { margin-bottom: 10px; line-height: 1.5; }
        .detall {
            background: #f4f8fc; border: 1px solid #aabbcc;
            padding: 8px; font-family: 'Courier New', monospace;
            font-size: 11px; color: #555; margin-top: 8px;
            word-break: break-all;
        }
        .accions { margin-top: 14px; }
        .boton {
            display: inline-block; padding: 4px 12px; font-size: 12px;
            font-weight: bold; cursor: pointer; border: 1px solid #aabbcc;
            text-decoration: none; background: #cce0f5;
            border-color: #336699; color: #003366;
        }
        .boton:hover { background: #336699; color: #ffffff; }
        #pie {
            background: #cce0f5; border-top: 2px solid #336699;
            padding: 5px; text-align: center; font-size: 11px; color: #003366;
        }
    </style>
</head>
<body>
<div id="cabecera">
    <h1>Inform&agrave;thica &mdash; PXE Manager</h1>
    <p>Gesti&oacute; de sistemes live per boot per xarxa</p>
</div>
<div id="marco">
    <div class="caja">
        <div class="cuadro">
            <div class="cuadro-titulo">&#9888; Error de connexi&oacute; a la base de dades</div>
            <div class="cuadro-cuerpo">
                <p>No s'ha pogut connectar a la base de dades.<br>
                   Comprova que el servidor MySQL est&agrave; en funcionament
                   i que les credencials de <strong>config/config.php</strong> s&oacute;n correctes.</p>
                <p>Par&agrave;metres actuals:</p>
                <div class="detall">
                    Host: <?= htmlspecialchars(DB_HOST, ENT_QUOTES, 'UTF-8') ?><br>
                    Base de dades: <?= htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') ?><br>
                    Usuari: <?= htmlspecialchars(DB_USER, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php if ($detail): ?>
                <div class="detall" style="margin-top:6px;color:#cc2200;">
                    <?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php endif; ?>
                <div class="accions">
                    <a href="javascript:location.reload()" class="boton">&#8635; Tornar a intentar</a>
                </div>
            </div>
        </div>
    </div>
</div>
<div id="pie">PXE Manager &copy; <?= date('Y') ?></div>
</body>
</html>
    <?php
    exit;
}

// ─── Sesión ────────────────────────────────────────────────────────────────
function session_start_secure(): void {
    session_name('PXE_MANAGER_SID');
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();

    // Expirar sesión inactiva
    if (isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_destroy();
        header('Location: index.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function is_admin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
}

function current_user(): array {
    return [
        'id'       => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'fullname' => $_SESSION['fullname'] ?? '',
        'is_admin' => $_SESSION['is_admin'] ?? false,
    ];
}

// ─── Log de actividad ──────────────────────────────────────────────────────
function log_activity(string $action, string $details = ''): void {
    $user = current_user();
    db()->prepare('INSERT INTO activity_log (user_id, action, details, ip)
                   VALUES (?, ?, ?, ?)')
       ->execute([$user['id'], $action, $details,
                  $_SERVER['REMOTE_ADDR'] ?? '']);
}

// ─── Gestión del menú PXE ──────────────────────────────────────────────────
// ─── Paràmetres d'arrencada per defecte ───────────────────────────────────
function default_boot_params(string $distro, string $name, string $boot_type = 'squashfs'): string {

    if ($boot_type === 'nfs' and $distro === 'ubuntu') {
        // Paràmetres NFS — basats en la configuració Ubuntu/casper
        return "root=/dev/nfs boot=casper netboot=nfs " .
        	   "nfsroot=\${server_ip}:\${manager_path}/$name/rootfs " .
        	   "ip=dhcp locale=ca_ES keyboard-configuration/layoutcode=es " .
        	   "quiet splash";
    }

    if ($boot_type === 'nfs' and $distro === 'fedora') {
        // Paràmetres NFS — basats en la configuració Fedora
        return "root=nfs:\${server_ip}:\${manager_path}/$name/rootfs " .
        	   "ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es " .
        	   "quiet";
    }

    // Paràmetres squashfs estàndard
    if ($distro === 'ubuntu') {
        return "boot=casper netboot=url " .
        	   "url=http://\${server_ip}/lives/$name/squashfs.img " .
        	   "quiet splash";
    }
    return "root=live:http://\${server_ip}/lives/$name/squashfs.img " .
    	   "rd.live.image rd.live.overlay.overlayfs quiet";
}

// ─── Item de menú PXE ──────────────────────────────────────────────────
function build_pxe_item(array $sys): string {
    $name   = $sys['name'];
    $label  = $sys['label'];

    return "item $name $label\n";
}

// ─── Entrada de menú PXE ──────────────────────────────────────────────────
function build_pxe_entry(array $sys): string {
    $name   = $sys['name'];
    $label  = $sys['label'];
    $distro = $sys['distro'];
    $btype  = $sys['boot_type'] ?? 'squashfs';
    $params = $sys['boot_params'] ?? default_boot_params($distro, $name, $btype);
    $path = ($btype === 'nfs') ? '/boot' : '';

    return ":$name\n" .
           "kernel http://\${server_ip}/lives/$name$path/vmlinuz initrd=initrd.img $params\n" .
           "initrd http://\${server_ip}/lives/$name$path/initrd.img\n" .
           "boot\n\n";
}

// ─── Regenerar menú PXE ───────────────────────────────────────────────────
function regenerate_pxe_menu(): bool {
    $systems = db()->query('SELECT * FROM pxe_systems ORDER BY label')->fetchAll();

    $content  = "#!ipxe\n";
    $content .= "set server_ip ".PXE_HTTP."\n";
    $content .= "set manager_path ".PXE_BASE_DIR."/lives \n";
    $content .= "console --picture ../imgs/fondo.png\n\n";
    $content .= "menu Selecciona sistema live\n";
    
    foreach ($systems as $sys) {
        $content .= build_pxe_item($sys);
    }
    
    $content .= "\nitem volver Menu Principal\n";
    $content .= "choose target && goto \${target}\n\n";
    $content .= ":volver\n";
    $content .= "chain ../default.ipxe\n";
    $content .= "boot\n\n";
    
    foreach ($systems as $sys) {
        $content .= build_pxe_entry($sys);
    }
    
    $cfg_dir = dirname(PXELINUX_CFG);
    if (!is_dir($cfg_dir)) mkdir($cfg_dir, 0755, true);

    return file_put_contents(PXELINUX_CFG, $content) !== false;
}

// ─── Utilitats ────────────────────────────────────────────────────────────
function format_bytes(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) { $bytes /= 1024; $i++; }
    return round($bytes, 2) . ' ' . $units[$i];
}

function sanitize_name(string $name): string {
    return preg_replace('/[^a-z0-9_\-]/', '', strtolower(trim($name)));
}

function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// ─── Permisos correctes després de l'upload ───────────────────────────────
function fix_permissions(string $dir): void {
    if (!is_dir($dir)) return;

    // Directoris: 755 (rwxr-xr-x)
    // Fitxers:    644 (rw-r--r--)
    $rii = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
        RecursiveIteratorIterator::CATCH_GET_CHILD
    );

    chmod($dir, 0755);

    foreach ($rii as $item) {
        try {
            if ($item->isDir()) {
                chmod($item->getPathname(), 0755);
            } else {
                chmod($item->getPathname(), 0644);
            }
        } catch (Exception $e) {
            // Ignorar fitxers inaccessibles
        }
    }
}


/**
 * Analitza l'estructura d'un tar sense extreure'l.
 *
 * Retorna un array amb:
 *   'ok'              => bool   — estructura vàlida
 *   'strip'           => int    — valor per a --strip-components (0 o 1)
 *   'has_vmlinuz'     => bool
 *   'has_initrd'      => bool
 *   'has_rootfs'      => bool
 *   'initrd_name'     => string — nom real del fitxer initrd trobat
 *   'errors'          => array  — missatges d'error si !ok
 */
function analyze_nfs_tar(string $tar_path): array {
    $result = [
        'ok'          => false,
        'strip'       => 0,
        'has_vmlinuz' => false,
        'has_initrd'  => false,
        'has_rootfs'  => false,
        'initrd_name' => '',
        'errors'      => [],
    ];

    // Verificació bàsica que és un tar.gz llegible (comprova capçalera)
    $ret = 0;
    exec('tar -tzf ' . escapeshellarg($tar_path) .
         ' 2>/dev/null | head -1', $first, $ret);

    if ($ret !== 0 || empty($first)) {
        $result['errors'][] = 'El fitxer no és un tar.gz vàlid o està buit.';
        return $result;
    }

    // Detectar strip: si la primera entrada no comença per boot/ ni rootfs/
    $top = rtrim($first[0], '/');
    $result['strip'] = (!in_array(explode('/', $top)[0], ['boot', 'rootfs'])) ? 1 : 0;
    $prefix = $result['strip'] ? (explode('/', $top)[0] . '/') : '';

    // Buscar cada fitxer per separat, parant en trobar-lo
    // --occurrence=1 atura tar en la primera coincidència
    $search = [
        'vmlinuz' => $prefix . 'boot/vmlinuz',
        'rootfs'  => $prefix . 'rootfs',
    ];

    foreach ($search as $key => $path) {
        $found = [];
        exec('tar -tzf ' . escapeshellarg($tar_path) .
             ' --occurrence=1 ' . escapeshellarg($path) .
             ' 2>/dev/null', $found);
        $result['has_' . $key] = !empty($found);
    }

    // initrd admet qualsevol sufix: buscar amb wildcard via grep
    $initrd_out = [];
    exec('tar -tzf ' . escapeshellarg($tar_path) .
         ' 2>/dev/null | grep -m1 ' .
         escapeshellarg('^' . preg_quote($prefix) . 'boot/initr'),
         $initrd_out);

    if (!empty($initrd_out)) {
        $result['has_initrd']  = true;
        $result['initrd_name'] = basename(trim($initrd_out[0]));
    }

    // Errors
    if (!$result['has_vmlinuz'])
        $result['errors'][] = 'No s\'hi troba boot/vmlinuz.';
    if (!$result['has_initrd'])
        $result['errors'][] = 'No s\'hi troba boot/initr*.';
    if (!$result['has_rootfs'])
        $result['errors'][] = 'No s\'hi troba la carpeta rootfs/.';

    $result['ok'] = empty($result['errors']);
    return $result;
}

/**
 * Crida l'script extern d'extracció via sudo.
 *
 * Retorna un array amb:
 *   'ok'     => bool
 *   'output' => string  — missatge de l'script
 *   TODO  variable per al path de l'script
 */
function extract_nfs_tar(string $tar_path, string $dest_dir, int $strip): array {
    $cmd = 'sudo /home/antonio/Documentos/pxe-manager/extract-tar.sh '
         . escapeshellarg($tar_path)  . ' '
         . escapeshellarg($dest_dir)  . ' '
         . escapeshellarg((string)$strip)
         . ' 2>&1';

    $output = [];
    $ret    = 0;
    exec($cmd, $output, $ret);

    return [
        'ok'     => ($ret === 0),
        'output' => implode("\n", $output),
    ];
}

