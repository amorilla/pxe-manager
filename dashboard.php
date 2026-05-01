<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
session_start_secure();
require_login();

$systems_count = db()->query('SELECT COUNT(*) FROM pxe_systems')->fetchColumn();
$users_count   = db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$log_count     = db()->query('SELECT COUNT(*) FROM activity_log')->fetchColumn();

$pxe_size = 0;
if (is_dir(PXE_BASE_DIR)) {
    $out = shell_exec('du -sb ' . escapeshellarg(PXE_BASE_DIR) . ' 2>/dev/null');
    if ($out) $pxe_size = (int)explode("\t", $out)[0];
}

$recent  = db()->query(
    'SELECT a.*, u.fullname as nomusuari
     FROM activity_log a
     LEFT JOIN users u ON a.user_id = u.id
     ORDER BY a.created_at DESC LIMIT 8'
     )->fetchAll();
$systems = db()->query('SELECT * FROM pxe_systems ORDER BY updated_at DESC LIMIT 5')->fetchAll();

render_header('Inici', 'dashboard');
?>

<div class="tit-pagina">Inici <span>Resum de l'estat del servidor PXE</span></div>

<div class="rejilla-3" style="margin-bottom:12px;">
    <div class="stat-cuadro">
        <div class="stat-valor"><?= $systems_count ?></div>
        <div class="stat-etiq">Sistemes registrats</div>
    </div>
    <div class="stat-cuadro">
        <div class="stat-valor"><?= format_bytes($pxe_size) ?></div>
        <div class="stat-etiq">Espai PXE usat</div>
    </div>
    <div class="stat-cuadro">
        <div class="stat-valor"><?= $log_count ?></div>
        <div class="stat-etiq">Accions registrades</div>
    </div>
</div>

<div class="rejilla-2">
    <div class="cuadro">
        <div class="cuadro-titulo">Sistemes recents</div>
        <div class="cuadro-cuerpo">
        <?php if (empty($systems)): ?>
            <p style="font-family:arial;font-size:13px;">Encara no hi ha sistemes. <a href="upload.php" style="color:#336699;">Puja el primer</a>.</p>
        <?php else: ?>
            <table class="tabla-datos">
                <thead><tr><th>Nom</th><th>Distro</th><th>Actualitzat</th></tr></thead>
                <tbody>
                <?php foreach ($systems as $s): ?>
                <tr>
                    <td class="mono"><?= h($s['name']) ?></td>
                    <td><span class="etiq etiq-<?= h($s['distro']) ?>"><?= h($s['distro']) ?></span></td>
                    <td style="font-size:11px;"><?= h(substr($s['updated_at'],0,16)) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <div style="margin-top:8px;">
            <a href="systems.php" class="boton boton-peq">Veure tots</a>
            <a href="upload.php"  class="boton boton-ppal boton-peq" style="margin-left:4px;">+ Nou sistema</a>
        </div>
        </div>
    </div>

    <div class="cuadro">
        <div class="cuadro-titulo">Activitat recent</div>
        <div class="cuadro-cuerpo">
        <?php if (empty($recent)): ?>
            <p style="font-family:arial;font-size:13px;">Sense activitat registrada.</p>
        <?php else: ?>
            <table class="tabla-datos">
                <thead><tr><th>Usuari</th><th>Acci&oacute;</th><th>Data</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                <tr>
                    <td class="mono" style="font-size:11px;"><?= h($r['nomusuari'] ?? '—') ?></td>
                    <td style="font-size:12px;"><?= h($r['action']) ?></td>
                    <td style="font-size:11px;"><?= h(substr($r['created_at'],0,16)) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <div style="margin-top:8px;">
            <a href="log.php" class="boton boton-peq">Veure tot el log</a>
        </div>
        </div>
    </div>
</div>

<div class="alerta alerta-info">
    <h2>Per crear el teu propi sistema live pots fer servir aquest script: <a href="generate_live.sh" download="">generate_live.sh</a> 
    <br />Genera els fitxers necessaris per a l'arrencada live a partir d'un sistema existent en un disc o d'un sistema creat a una 
    m&agrave;quina virtual. Es pot escollir entre live squashfs o nfs. <br />
    &Uacute;s: <span style="color: #008000;">bash generate_live.sh [--nfs] &lt;disc|vdi&gt; [dest&iacute;_live]</span></h2>
    </h2>
    <h3><span style="text-decoration: underline;"><strong>Exemples:</strong></span><br />
    <strong>bash generate_live.sh /dev/sda /home/user/live</strong><br />
    <strong>bash generate_live.sh --nfs fedora43.vdi ~/live/fedora</strong>
    </h3>
<p>&nbsp;</p>
</div>

<?php render_footer(); ?>
