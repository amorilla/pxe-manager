<?php
function render_header(string $title, string $active = ''): void {
    $user  = current_user();
    $flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> — PXE Manager</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --azul-oscuro:  #003366;
            --azul-medio:   #336699;
            --azul-claro:   #6699cc;
            --azul-tenue:   #cce0f5;
            --azul-fondo:   #e8f0f8;
            --blanco:       #ffffff;
            --gris-borde:   #aabbcc;
            --gris-texto:   #333333;
            --gris-claro:   #f4f8fc;
            --rojo:         #cc2200;
            --verde:        #226600;
            --naranja:      #cc6600;
            --font-main:    georgia, 'Times New Roman', serif;
            --font-ui:      arial, helvetica, sans-serif;
            --font-mono:    'Courier New', courier, monospace;
        }

        body {
            background: var(--azul-fondo);
            color: var(--gris-texto);
            font-family: var(--font-main);
            font-size: 14px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ─── Cabecera ─────────────────────────────────────────────────── */
        #cabecera { background: var(--azul-medio); border-bottom: 3px solid var(--azul-oscuro); }
        #cab-tabla { width: 100%; border-collapse: collapse; }
        #cab-tabla td { padding: 5px 10px; }
        .cab-hostname { font-family: var(--font-ui); font-size: 12px; color: var(--azul-tenue); font-weight: bold; }
        .cab-logo { text-align: center; padding: 8px; }
        .cab-logo a {
            font-family: var(--font-main); font-size: 20px; font-weight: bold;
            color: var(--blanco); text-decoration: none; letter-spacing: 1px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }
        .cab-logo a:hover { color: var(--azul-tenue); }
        .cab-subtitulo { font-family: var(--font-ui); font-size: 11px; color: var(--azul-tenue); text-align: center; }
        .cab-usuario { font-family: var(--font-ui); font-size: 12px; color: var(--azul-tenue); text-align: right; }

        /* ─── Menú ─────────────────────────────────────────────────────── */
        #menu-nav { background: var(--azul-oscuro); border-bottom: 2px solid var(--azul-claro); }
        #menu-nav ul { list-style: none; display: flex; flex-wrap: wrap; }
        #menu-nav ul li a {
            display: block; padding: 7px 16px;
            color: var(--azul-tenue); text-decoration: none;
            font-family: var(--font-ui); font-size: 13px; font-weight: bold;
            border-right: 1px solid var(--azul-medio);
        }
        #menu-nav ul li a:hover { background: var(--azul-medio); color: var(--blanco); }
        #menu-nav ul li a.activo { background: var(--azul-claro); color: var(--blanco); }

        /* ─── Marco central ────────────────────────────────────────────── */
        #marco { flex: 1; padding: 14px 18px; max-width: 1100px; width: 100%; margin: 0 auto; }

        /* ─── Título página ─────────────────────────────────────────────── */
        .tit-pagina {
            background: var(--azul-medio); color: var(--blanco);
            font-family: var(--font-ui); font-size: 14px; font-weight: bold;
            padding: 5px 10px; margin-bottom: 12px;
            border-left: 5px solid var(--azul-oscuro);
        }
        .tit-pagina span { font-size: 11px; font-weight: normal; color: var(--azul-tenue); margin-left: 8px; }

        /* ─── Cuadro ────────────────────────────────────────────────────── */
        .cuadro { background: var(--blanco); border: 1px solid var(--gris-borde); margin-bottom: 12px; }
        .cuadro-titulo {
            background: var(--azul-tenue); border-bottom: 1px solid var(--gris-borde);
            padding: 4px 10px; font-family: var(--font-ui); font-size: 12px;
            font-weight: bold; color: var(--azul-oscuro); text-transform: uppercase; letter-spacing: 0.4px;
        }
        .cuadro-cuerpo { padding: 12px; }

        /* ─── Alertas ───────────────────────────────────────────────────── */
        .alerta { padding: 7px 10px; margin-bottom: 10px; font-family: var(--font-ui); font-size: 13px; border: 1px solid; }
        .alerta-ok      { background: #eefaee; border-color: #88bb88; color: var(--verde); }
        .alerta-error   { background: #faeaea; border-color: #cc8888; color: var(--rojo); }
        .alerta-aviso   { background: #fdf6e3; border-color: #ccaa66; color: var(--naranja); }
        .alerta-info    { background: var(--azul-tenue); border-color: var(--azul-claro); color: var(--azul-oscuro); }

        /* ─── Formularios ───────────────────────────────────────────────── */
        .fila { margin-bottom: 9px; }
        .etiqueta { font-family: var(--font-ui); font-size: 12px; font-weight: bold; color: var(--azul-oscuro); margin-bottom: 2px; display: block; }
        input[type="text"], input[type="password"], input[type="email"], select, textarea {
            width: 100%; border: 1px solid var(--gris-borde); background: var(--blanco);
            color: var(--gris-texto); padding: 4px 6px; font-family: var(--font-ui); font-size: 13px; outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--azul-medio); background: #f0f7ff; }

        /* ─── Botones ───────────────────────────────────────────────────── */
        .boton {
            display: inline-block; padding: 4px 12px; font-family: var(--font-ui);
            font-size: 12px; font-weight: bold; cursor: pointer; border: 1px solid;
            text-decoration: none; background: var(--azul-tenue);
            border-color: var(--azul-medio); color: var(--azul-oscuro);
        }
        .boton:hover { background: var(--azul-medio); color: var(--blanco); }
        .boton-ppal { background: var(--azul-medio); border-color: var(--azul-oscuro); color: var(--blanco); }
        .boton-ppal:hover { background: var(--azul-oscuro); }
        .boton-peligro { background: #faeaea; border-color: #cc8888; color: var(--rojo); }
        .boton-peligro:hover { background: var(--rojo); color: var(--blanco); border-color: var(--rojo); }
        .boton-peq { padding: 2px 8px; font-size: 11px; }

        /* ─── Tablas ────────────────────────────────────────────────────── */
        .tabla-datos { width: 100%; border-collapse: collapse; font-family: var(--font-ui); font-size: 13px; }
        .tabla-datos th {
            background: var(--azul-oscuro); color: var(--blanco); padding: 5px 8px;
            text-align: left; font-size: 12px; border: 1px solid var(--azul-claro);
        }
        .tabla-datos td { padding: 5px 8px; border: 1px solid var(--gris-borde); vertical-align: middle; }
        .tabla-datos tr:nth-child(even) td { background: var(--gris-claro); }
        .tabla-datos tr:hover td { background: var(--azul-tenue); }
        .mono { font-family: var(--font-mono); font-size: 12px; color: var(--azul-oscuro); }

        /* ─── Etiquetas ─────────────────────────────────────────────────── */
        .etiq {
            display: inline-block; padding: 1px 6px; font-family: var(--font-ui);
            font-size: 11px; font-weight: bold; border: 1px solid;
        }
        .etiq-fedora  { background: #ddeeff; border-color: var(--azul-claro); color: var(--azul-oscuro); }
        .etiq-ubuntu  { background: #fff3e0; border-color: #cc8800; color: #884400; }
        .etiq-generic { background: #f0f0f0; border-color: #aaaaaa; color: #555; }
        .etiq-admin   { background: #faeaea; border-color: #cc8888; color: var(--rojo); }
        .etiq-ok      { background: #eefaee; border-color: #88bb88; color: var(--verde); }
        .etiq-error   { background: #faeaea; border-color: #cc8888; color: var(--rojo); }

        /* ─── Grid ──────────────────────────────────────────────────────── */
        .rejilla-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .rejilla-3 { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; }

        /* ─── Stat ──────────────────────────────────────────────────────── */
        .stat-cuadro { background: var(--blanco); border: 1px solid var(--gris-borde); padding: 10px; text-align: center; }
        .stat-valor  { font-size: 26px; font-weight: bold; color: var(--azul-oscuro); font-family: var(--font-ui); }
        .stat-etiq   { font-family: var(--font-ui); font-size: 11px; color: var(--azul-medio); font-weight: bold; text-transform: uppercase; margin-top: 3px; }

        /* ─── Zona drag & drop ──────────────────────────────────────────── */
        .drop-zona {
            border: 2px dashed var(--azul-claro); background: var(--azul-fondo);
            padding: 16px; text-align: center; cursor: pointer;
            font-family: var(--font-ui); font-size: 13px; color: var(--azul-medio);
            transition: background 0.1s, border-color 0.1s;
        }
        .drop-zona:hover, .drop-zona.drag-sobre {
            background: var(--azul-tenue); border-color: var(--azul-oscuro); color: var(--azul-oscuro);
        }
        .drop-zona.fichero-ok { background: #eefaee; border-color: #88bb88; color: var(--verde); border-style: solid; }
        .drop-nombre { font-family: var(--font-mono); font-size: 11px; margin-top: 3px; color: var(--verde); }

        /* ─── Barra progreso ────────────────────────────────────────────── */
        .prog-wrap { background: var(--gris-claro); border: 1px solid var(--gris-borde); height: 14px; margin-top: 3px; }
        .prog-barra {
            height: 100%; background: var(--azul-medio); transition: width 0.3s;
            font-size: 10px; color: white; text-align: center; line-height: 14px; font-family: var(--font-ui);
        }

        /* ─── Pie ───────────────────────────────────────────────────────── */
        #pie {
            background: var(--azul-tenue); border-top: 2px solid var(--azul-medio);
            padding: 5px; text-align: center; font-family: var(--font-ui); font-size: 11px; color: var(--azul-oscuro);
        }
        #pie a { color: var(--azul-oscuro); font-weight: bold; margin: 0 8px; text-decoration: none; }
        #pie a:hover { text-decoration: underline; }

        @media (max-width: 700px) {
            .rejilla-2, .rejilla-3 { grid-template-columns: 1fr; }
            #marco { padding: 8px; }
        }
    </style>
</head>
<body>

<div id="cabecera">
    <table id="cab-tabla">
        <tr>
            <td width="25%" class="cab-hostname">&nbsp;<?= h($_SERVER['HTTP_HOST'] ?? 'pxe.local') ?></td>
            <td class="cab-logo"><a href="dashboard.php">Inform&agrave;thica &mdash; PXE Manager</a></td>
            <td width="25%" class="cab-usuario">
                Usuari: <strong><?= h($user['fullname']) ?></strong>
                <?php if ($user['is_admin']): ?> <span class="etiq etiq-admin">admin</span><?php endif; ?>
                &nbsp;
            </td>
        </tr>
        <tr>
            <td class="cab-hostname">&nbsp;Gestió de sistemes live PXE</td>
            <td class="cab-subtitulo">Servidor de boot per xarxa</td>
            <td align="right" style="padding-right:8px;">
                <a href="logout.php" class="boton boton-peq">Tancar sessi&oacute;</a>
            </td>
        </tr>
    </table>
</div>

<div id="menu-nav">
    <ul>
        <li><a href="dashboard.php" <?= $active==='dashboard'?'class="activo"':'' ?>>Inici</a></li>
        <li><a href="systems.php"   <?= $active==='systems'  ?'class="activo"':'' ?>>Sistemes</a></li>
        <li><a href="upload.php"    <?= $active==='upload'   ?'class="activo"':'' ?>>Pujar fitxers</a></li>
        <li><a href="log.php"       <?= $active==='log'      ?'class="activo"':'' ?>>Activitat</a></li>
        <?php if (is_admin()): ?>
        <li><a href="users.php"     <?= $active==='users'    ?'class="activo"':'' ?>>Usuaris</a></li>
        <?php endif; ?>
    </ul>
</div>

<div id="marco">
<?php
    if ($flash): ?>
    <div class="alerta alerta-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    <?php endif;
}

function render_footer(): void { ?>
</div>
<div id="pie">
    <a href="dashboard.php">Inici</a>
    <a href="systems.php">Sistemes</a>
    <a href="upload.php">Pujar</a>
    <a href="log.php">Activitat</a>
    &mdash; PXE Manager &copy; 2026
    <a href="https://github.com/">Codi font</a>
</div>
</body>
</html>
<?php }
