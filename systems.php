<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
session_start_secure();
require_login();

$me = current_user();

// ─── Helpers de permisos ──────────────────────────────────────────────────
function can_edit(array $system, array $user): bool {
    return $user['is_admin'] || (int)$system['created_by'] === (int)$user['id'];
}

// ─── Eliminar sistema ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id  = (int)$_POST['delete'];
    $stmt = db()->prepare('SELECT * FROM pxe_systems WHERE id = ?');
    $stmt->execute([$id]);
    $system = $stmt->fetch();

    if ($system && can_edit($system, $me)) {
        $sys_dir = PXE_BASE_DIR . '/lives/' . $system['name'];
        if (is_dir($sys_dir)) {
            array_map('unlink', glob($sys_dir . '/*'));
            rmdir($sys_dir);
        }
        db()->prepare('DELETE FROM pxe_systems WHERE id = ?')->execute([$id]);
        regenerate_pxe_menu();
        log_activity('delete', "Sistema '{$system['name']}' eliminat");
        flash('ok', "Sistema '{$system['name']}' eliminat correctament.");
    } else {
        flash('error', 'No tens permisos per eliminar aquest sistema.');
    }
    header('Location: systems.php'); exit;
}

// ─── Editar sistema ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id    = (int)$_POST['edit_id'];
    $stmt = db()->prepare('SELECT * FROM pxe_systems WHERE id = ?');
    $stmt->execute([$id]);
    $system = $stmt->fetch();
    $label = trim($_POST['label'] ?? '');
    $params = trim($_POST['boot_params'] ?? default_boot_params($system['distro'], $system['name'], $system['boot_type']));


    if ($system && can_edit($system, $me) && $label) {
        db()->prepare('UPDATE pxe_systems SET label = ?, boot_params = ? WHERE id = ?')
           ->execute([$label, $params, $id]);
        regenerate_pxe_menu();
        log_activity('edit', "Sistema #$id actualitzat");
        flash('ok', 'Sistema actualitzat i menú PXE regenerat.');
    } else {
        flash('error', 'No tens permisos per editar aquest sistema.');
    }
    header('Location: systems.php'); exit;
}

$systems = db()->query(
    'SELECT s.*, u.fullname as owner
     FROM pxe_systems s
     LEFT JOIN users u ON s.created_by = u.id
     ORDER BY s.name'
)->fetchAll();

$edit_id  = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$edit_sys = null;
if ($edit_id) {
    $stmt = db()->prepare('SELECT * FROM pxe_systems WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_sys = $stmt->fetch();
    // Verificar permisos de edición
    if ($edit_sys && !can_edit($edit_sys, $me)) {
        flash('error', 'No tens permisos per editar aquest sistema.');
        header('Location: systems.php'); exit;
    }
}

render_header('Sistemes', 'systems');
?>

<div class="tit-pagina">Sistemes PXE <span>Gesti&oacute; de sistemes live registrats</span></div>

<?php if ($edit_sys): ?>
<div class="cuadro" style="border-color:#336699;">
    <div class="cuadro-titulo" style="background:#336699;color:#fff;">&#9998; Editant: <?= h($edit_sys['name']) ?></div>
    <div class="cuadro-cuerpo">
        <form method="POST">
            <input type="hidden" name="edit_id" value="<?= $edit_sys['id'] ?>">
            <div class="rejilla-2">
                <div class="fila">
                    <label class="etiqueta">Descripci&oacute;</label>
                    <input type="text" name="label" value="<?= h($edit_sys['label']) ?>" required>
                </div>
                <div class="fila">
                    <label class="etiqueta">Par&agrave;metres d'arrencada</label>
                    <input type="text" name="boot_params" value="<?= h($edit_sys['boot_params'] ?? default_boot_params($edit_sys['distro'], $edit_sys['name'], $edit_sys['boot_type'])) ?>">
                </div>
            </div>
            <button type="submit" class="boton boton-ppal boton-peq">Desar</button>
            <a href="systems.php" class="boton boton-peq" style="margin-left:4px;">Cancel&middot;lar</a>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="cuadro">
    <div class="cuadro-titulo" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Sistemes registrats</span>
        <a href="upload.php" class="boton boton-ppal boton-peq">+ Nou sistema</a>
    </div>
    <div class="cuadro-cuerpo">
    <?php if (empty($systems)): ?>
        <p style="font-family:arial;font-size:13px;">
            Encara no hi ha sistemes. <a href="upload.php" style="color:#336699;">Puja el primer</a>.
        </p>
    <?php else: ?>
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Descripci&oacute;</th>
                    <th>Distro</th>
                    <th>Fitxers</th>
                    <th>Propietari</th>
                    <th>Actualitzat</th>
                    <th>Accions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($systems as $s):
                $sys_dir  = PXE_BASE_DIR . '/lives/' . $s['name'];
                $files_ok = is_dir($sys_dir);
                $size = 0;
                if ($files_ok) {
                    $out = shell_exec('du -sb ' . escapeshellarg($sys_dir) . ' 2>/dev/null');
                    if ($out) $size = (int)explode("\t", $out)[0];
                }
                $editable = can_edit($s, $me);
            ?>
            <tr>
                <td class="mono"><?= h($s['name']) ?></td>
                <td><?= h($s['label']) ?></td>
                <td><span class="etiq etiq-<?= h($s['distro']) ?>"><?= h($s['distro']) ?></span></td>
                <td>
                    <?php if ($files_ok): ?>
                        <span class="etiq etiq-ok">&#10003; <?= format_bytes($size) ?></span>
                    <?php else: ?>
                        <span class="etiq etiq-error">&#10007; Sense fitxers</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:11px;">
                    <?= h($s['owner'] ?? '—') ?>
                    <?php if ((int)$s['created_by'] === (int)$me['id']): ?>
                        <span class="etiq" style="background:#e8f0f8;border-color:#6699cc;color:#003366;font-size:10px;">tu</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:11px;"><?= h(substr($s['updated_at'],0,16)) ?></td>
                <td>
                    <?php if ($editable): ?>
                    <a href="systems.php?edit=<?= $s['id'] ?>" class="boton boton-peq">Editar</a>
                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('Eliminar el sistema \'<?= h(addslashes($s['name'])) ?>\'?\nS\'esborraran tots els seus fitxers.')">
                        <input type="hidden" name="delete" value="<?= $s['id'] ?>">
                        <button type="submit" class="boton boton-peligro boton-peq">Eliminar</button>
                    </form>
                    <?php else: ?>
                        <span style="font-family:arial;font-size:11px;color:#aaa;">Sense permisos</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<!-- Menú PXE actual -->
<div class="cuadro">
    <div class="cuadro-titulo">Men&uacute; PXE actual — <?= h(PXELINUX_CFG) ?></div>
    <div class="cuadro-cuerpo">
    <?php if (file_exists(PXELINUX_CFG)): ?>
        <pre class="mono" style="background:#f4f8fc;border:1px solid #aabbcc;padding:10px;overflow-x:auto;white-space:pre-wrap;font-size:12px;"><?= h(file_get_contents(PXELINUX_CFG)) ?></pre>
    <?php else: ?>
        <p class="alerta alerta-aviso">El fitxer <?= h(PXELINUX_CFG) ?> encara no existeix. Es crear&agrave; en afegir el primer sistema.</p>
    <?php endif; ?>
    </div>
</div>

<?php render_footer(); ?>
