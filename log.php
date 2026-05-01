<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
session_start_secure();
require_login();

$per_page = 30;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$filter_user   = trim($_GET['user'] ?? '');
$filter_action = trim($_GET['action'] ?? '');

$where = []; $params = [];
if ($filter_user)   { $where[] = 'u.fullname LIKE ?'; $params[] = "%$filter_user%"; }
if ($filter_action) { $where[] = 'a.action = ?';      $params[] = $filter_action; }
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_stmt = db()->prepare(
    "SELECT COUNT(*)
     FROM activity_log a
     LEFT JOIN users u ON a.user_id = u.id
     $where_sql"
     );
$total_stmt->execute($params);
$total = (int)$total_stmt->fetchColumn();

$logs_stmt = db()->prepare(
    "SELECT a.*, u.fullname as nomusuari
     FROM activity_log a
     LEFT JOIN users u ON a.user_id = u.id
     $where_sql
     ORDER BY a.created_at DESC LIMIT $per_page OFFSET $offset"
     );
$logs_stmt->execute($params);
$logs = $logs_stmt->fetchAll();

$total_pages = max(1, ceil($total / $per_page));
$actions = db()->query('SELECT DISTINCT action FROM activity_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

render_header('Activitat', 'log');
?>

<div class="tit-pagina">Log d'activitat <span>Registre de totes les accions realitzades</span></div>

<!-- Filtres -->
<div class="cuadro">
    <div class="cuadro-titulo">Filtres</div>
    <div class="cuadro-cuerpo">
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
            <div class="fila" style="margin:0;flex:1;min-width:140px;">
                <label class="etiqueta">Usuari</label>
                <input type="text" name="user" value="<?= h($filter_user) ?>" placeholder="Filtrar per usuari">
            </div>
            <div class="fila" style="margin:0;flex:1;min-width:140px;">
                <label class="etiqueta">Acci&oacute;</label>
                <select name="action">
                    <option value="">Totes</option>
                    <?php foreach ($actions as $a): ?>
                        <option value="<?= h($a) ?>" <?= $filter_action===$a?'selected':'' ?>><?= h($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="padding-bottom:0;">
                <button type="submit" class="boton boton-ppal boton-peq">Filtrar</button>
                <a href="log.php" class="boton boton-peq" style="margin-left:4px;">Netejar</a>
            </div>
        </form>
    </div>
</div>

<div class="cuadro">
    <div class="cuadro-titulo" style="display:flex;justify-content:space-between;">
        <span>Registres</span>
        <span class="mono" style="font-size:11px;"><?= $total ?> entrades</span>
    </div>
    <div class="cuadro-cuerpo">
    <?php if (empty($logs)): ?>
        <p style="font-family:arial;font-size:13px;">Sense registres d'activitat.</p>
    <?php else: ?>
        <table class="tabla-datos">
            <thead>
                <tr><th>Data</th><th>Usuari</th><th>Acci&oacute;</th><th>Detalls</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $r):
                switch($r['action']) {
                    case 'upload':     $color ='#226600';break;
                    case 'delete':     $color ='#cc2200';break;
                    case 'login':      $color ='#003366';break;
                    case 'edit':       $color ='#cc6600';break;
                    case 'create_user':$color ='#336699';break;
                    default:           $color ='#555555';
                }
            ?>
            <tr>
                <td class="mono" style="font-size:11px;white-space:nowrap;"><?= h(substr($r['created_at'],0,16)) ?></td>
                <td class="mono" style="font-size:11px;"><?= h($r['nomusuari'] ?? '—') ?></td>
                <td style="font-size:12px;font-family:arial;font-weight:bold;color:<?= $color ?>;"><?= h($r['action']) ?></td>
                <td style="font-size:12px;font-family:arial;"><?= h($r['details']) ?></td>
                <td class="mono" style="font-size:11px;"><?= h($r['ip'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Paginació -->
        <?php if ($total_pages > 1): ?>
        <div style="margin-top:10px;display:flex;gap:4px;flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?>&user=<?= urlencode($filter_user) ?>&action=<?= urlencode($filter_action) ?>"
                   class="boton boton-peq <?= $i===$page?'boton-ppal':'' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div>

<?php render_footer(); ?>
