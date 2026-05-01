<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
session_start_secure();
require_login();

if (!is_admin()) {
    flash('error', 'Acc&eacute;s denegat. Nom&eacute;s els administradors poden gestionar usuaris.');
    header('Location: dashboard.php'); exit;
}

$errors = [];

// ─── Crear usuario ────────────────────────────────────────────────────────
// Solo se registra el NIF y el rol. La contraseña la gestiona el sistema externo.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $username = strtoupper(trim($_POST['username'] ?? ''));
    $email    = trim($_POST['email'] ?? '');
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;

    if (!$username) {
        $errors[] = 'El NIF és obligatori.';
    } else {
        $exists = db()->prepare('SELECT id FROM users WHERE username = ?');
        $exists->execute([$username]);
        if ($exists->fetch()) {
            $errors[] = "L'usuari '$username' ja existeix.";
        } else {
            db()->prepare('INSERT INTO users (username, email, is_admin) VALUES (?,?,?)')
               ->execute([$username, $email, $is_admin]);
            log_activity('create_user', "Usuari '$username' creat" . ($is_admin ? ' (admin)' : ''));
            flash('ok', "Usuari '$username' creat correctament.");
            header('Location: users.php'); exit;
        }
    }
}

// ─── Cambiar rol admin ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_admin'])) {
    $id  = (int)$_POST['toggle_admin'];
    $me  = current_user();
    if ($id === (int)$me['id']) {
        flash('error', 'No pots canviar el teu propi rol.');
    } else {
        $stmt = db()->prepare('SELECT fullname, is_admin FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if ($u) {
            $nou_rol = $u['is_admin'] ? 0 : 1;
            db()->prepare('UPDATE users SET is_admin = ? WHERE id = ?')->execute([$nou_rol, $id]);
            $rol_txt = $nou_rol ? 'admin' : 'user';
            log_activity('change_role', "Usuari '{$u['fullname']}' → rol $rol_txt");
            flash('ok', "Rol de '{$u['fullname']}' actualitzat a $rol_txt.");
        }
    }
    header('Location: users.php'); exit;
}

// ─── Eliminar usuario ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    $me = current_user();
    if ($id === (int)$me['id']) {
        flash('error', 'No et pots eliminar a tu mateix.');
    } else {
        $stmt = db()->prepare('SELECT fullname FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if ($u) {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            log_activity('delete_user', "Usuari '{$u['fullname']}' eliminat");
            flash('ok', "Usuari '{$u['fullname']}' eliminat.");
        }
    }
    header('Location: users.php'); exit;
}

$users = db()->query(
    'SELECT u.*, COUNT(s.id) as systems_count
     FROM users u
     LEFT JOIN pxe_systems s ON s.created_by = u.id
     GROUP BY u.id ORDER BY u.is_admin DESC, u.username'
)->fetchAll();

render_header('Usuaris', 'users');
?>

<div class="tit-pagina">Gesti&oacute; d'usuaris
    <span>Nom&eacute;s els administradors poden accedir a aquesta secci&oacute;</span>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alerta alerta-error"><?= h($e) ?></div>
<?php endforeach; ?>

<div class="alerta alerta-info">
    La contrasenya dels usuaris es gestiona des del sistema d'autenticaci&oacute; extern.
    Aqu&iacute; nom&eacute;s es registra el NIF i el rol dins del PXE Manager.<br>
    Qualsevol usuari v&agrave;lid del sistema extern podr&agrave; accedir autom&agrave;ticament com a usuari normal
    en el seu primer acc&eacute;s.
</div>

<div class="rejilla-2">

    <!-- Registrar usuario como admin -->
    <div class="cuadro">
        <div class="cuadro-titulo">Registrar usuari / donar permisos admin</div>
        <div class="cuadro-cuerpo">
            <form method="POST">
                <input type="hidden" name="create" value="1">
                <div class="fila">
                    <label class="etiqueta">NIF de l'usuari</label>
                    <input type="text" name="username"
                           value="<?= h($_POST['username'] ?? '') ?>"
                           required placeholder="12345678A"
                           style="text-transform:uppercase;"
                           oninput="this.value=this.value.toUpperCase()">
                    <small style="font-family:arial;font-size:11px;color:#666;">
                        Ha de coincidir amb el NIF del sistema d'autenticaci&oacute; extern.
                    </small>
                </div>
                <div class="fila">
                    <label class="etiqueta">Email <small style="font-weight:normal;">(opcional)</small></label>
                    <input type="email" name="email"
                           value="<?= h($_POST['email'] ?? '') ?>"
                           placeholder="usuari@exemple.com">
                </div>
                <div class="fila" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="is_admin" id="is_admin" style="width:auto;">
                    <label for="is_admin" style="margin:0;font-weight:bold;font-size:12px;color:#003366;text-transform:none;">
                        Administrador del PXE Manager
                    </label>
                </div>
                <button type="submit" class="boton boton-ppal boton-peq">+ Registrar usuari</button>
            </form>
        </div>
    </div>

    <!-- Lista de usuarios -->
    <div class="cuadro">
        <div class="cuadro-titulo">Usuaris registrats al PXE Manager</div>
        <div class="cuadro-cuerpo">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Usuari</th>
                        <th>Rol</th>
                        <th>Sistemes</th>
                        <th>&Uacute;ltim acc&eacute;s</th>
                        <th>Accions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u):
                    $me = current_user();
                    $es_jo = (int)$u['id'] === (int)$me['id'];
                ?>
                <tr>
                    <td class="mono" style="font-size:12px;">
                        <?= h($u['fullname'] ?? '—') ?>
                        <?php if ($es_jo): ?>
                            <span class="etiq" style="background:#e8f0f8;border-color:#6699cc;color:#003366;font-size:10px;">tu</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($u['is_admin']): ?>
                            <span class="etiq etiq-admin">admin</span>
                        <?php else: ?>
                            <span class="etiq etiq-generic">user</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;font-family:arial;font-size:12px;"><?= $u['systems_count'] ?></td>
                    <td style="font-size:11px;font-family:arial;">
                        <?= $u['last_login'] ? h(substr($u['last_login'], 0, 16)) : 'Mai' ?>
                    </td>
                    <td>
                        <?php if (!$es_jo): ?>
                        <!-- Cambiar rol -->
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="toggle_admin" value="<?= $u['id'] ?>">
                            <button type="submit" class="boton boton-peq"
                                    title="<?= $u['is_admin'] ? 'Treure admin' : 'Fer admin' ?>">
                                <?= $u['is_admin'] ? '&#9660; User' : '&#9650; Admin' ?>
                            </button>
                        </form>
                        <!-- Eliminar -->
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Eliminar l\'usuari \'<?= h(addslashes($u['fullname'] ?? '—')) ?>\'?')">
                            <input type="hidden" name="delete" value="<?= $u['id'] ?>">
                            <button type="submit" class="boton boton-peligro boton-peq">&times;</button>
                        </form>
                        <?php else: ?>
                            <span style="font-family:arial;font-size:11px;color:#aaa;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php render_footer(); ?>
