<?php
require_once __DIR__ . '/includes/functions.php';
//require_once __DIR__ . '/includes/login.php';
session_start_secure();

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nif      = strtoupper(addslashes($_POST['username'] ?? ''));
    $password = addslashes($_POST['password'] ?? '');
    if ($nif && $password) {
        // Verificar contra el sistema d'autenticació extern
	[$existe, $fullname] = verify_login_mysql($nif, $password);

	if ($existe) {
		// Buscar el usuari a la taula local
		$stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
		$stmt->execute([$nif]);
		$user = $stmt->fetch();

		// Si mai ha accedit al PXE Manager, es crea automàticament com a usuari normal
		if (!$user) {
		    db()->prepare('INSERT INTO users (username, fullname) VALUES (?, ?)')
		       ->execute([$nif, $fullname]);
		    $stmt->execute([$nif]);
		    $user = $stmt->fetch();
		}
		else {
		    db()->prepare('UPDATE users SET fullname=? WHERE username=?')
		       ->execute([$fullname, $nif]);
		    $stmt->execute([$nif]);
		    $user = $stmt->fetch();
		}

		session_regenerate_id(true);
		$_SESSION['user_id']  = $user['id'];
		$_SESSION['username'] = $user['username'];
		$_SESSION['fullname'] = $user['fullname'];
		$_SESSION['is_admin'] = (bool)$user['is_admin'];

		db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')
		   ->execute([$user['id']]);

		log_activity('login', 'Inici de sessió correcte');
		header('Location: dashboard.php');
		exit;
	} else {
		$error = 'NIF o contrasenya incorrectes.';
	}
    } else {
        $error = 'Introdueix el NIF i la contrasenya.';
    }
}

$expired = isset($_GET['expired']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PXE Manager — Accés</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --azul-oscuro: #003366; --azul-medio: #336699; --azul-claro: #6699cc;
            --azul-tenue: #cce0f5; --azul-fondo: #e8f0f8; --blanco: #ffffff;
            --gris-borde: #aabbcc; --rojo: #cc2200; --naranja: #cc6600;
            --font-main: georgia,'Times New Roman',serif;
            --font-ui: arial,helvetica,sans-serif;
        }
        body {
            background: var(--azul-fondo); font-family: var(--font-main);
            font-size: 14px; min-height: 100vh; display: flex; flex-direction: column;
        }
        #cabecera { background: var(--azul-medio); border-bottom: 3px solid var(--azul-oscuro); }
        #cab-tabla { width: 100%; border-collapse: collapse; }
        #cab-tabla td { padding: 5px 10px; }
        .cab-logo { text-align: center; padding: 10px; }
        .cab-logo h1 {
            font-family: var(--font-main); font-size: 22px; font-weight: bold;
            color: var(--blanco); letter-spacing: 1px; text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }
        .cab-subtitulo { font-family: var(--font-ui); font-size: 11px; color: var(--azul-tenue); text-align: center; padding-bottom: 4px; }
        #menu-nav { background: var(--azul-oscuro); border-bottom: 2px solid var(--azul-claro); height: 30px; }
        #marco { flex: 1; display: flex; align-items: center; justify-content: center; padding: 30px 20px; }
        .login-caja { width: 100%; max-width: 380px; }
        .cuadro { background: var(--blanco); border: 1px solid var(--gris-borde); }
        .cuadro-titulo {
            background: var(--azul-tenue); border-bottom: 1px solid var(--gris-borde);
            padding: 5px 10px; font-family: var(--font-ui); font-size: 12px;
            font-weight: bold; color: var(--azul-oscuro); text-transform: uppercase;
        }
        .cuadro-cuerpo { padding: 16px; }
        .fila { margin-bottom: 10px; }
        .etiqueta { font-family: var(--font-ui); font-size: 12px; font-weight: bold; color: var(--azul-oscuro); margin-bottom: 3px; display: block; }
        input[type="text"], input[type="password"] {
            width: 100%; border: 1px solid var(--gris-borde); padding: 5px 7px;
            font-family: var(--font-ui); font-size: 13px; outline: none;
        }
        input:focus { border-color: var(--azul-medio); background: #f0f7ff; }
        .boton-ppal {
            width: 100%; padding: 6px; font-family: var(--font-ui); font-size: 13px;
            font-weight: bold; cursor: pointer; border: 1px solid var(--azul-oscuro);
            background: var(--azul-medio); color: var(--blanco); margin-top: 4px;
        }
        .boton-ppal:hover { background: var(--azul-oscuro); }
        .alerta { padding: 7px 10px; margin-bottom: 10px; font-family: var(--font-ui); font-size: 13px; border: 1px solid; }
        .alerta-error  { background: #faeaea; border-color: #cc8888; color: var(--rojo); }
        .alerta-aviso  { background: #fdf6e3; border-color: #ccaa66; color: var(--naranja); }
        #pie { background: var(--azul-tenue); border-top: 2px solid var(--azul-medio); padding: 5px; text-align: center; font-family: var(--font-ui); font-size: 11px; color: var(--azul-oscuro); }
    </style>
</head>
<body>
<div id="cabecera">
    <table id="cab-tabla">
        <tr><td class="cab-logo"><h1>Inform&agrave;thica &mdash; PXE Manager</h1></td></tr>
        <tr><td class="cab-subtitulo">Gesti&oacute; de sistemes live per boot per xarxa</td></tr>
    </table>
</div>
<div id="menu-nav"></div>
<div id="marco">
    <div class="login-caja">
        <div class="cuadro">
            <div class="cuadro-titulo">&#128274; Acc&eacute;s d'usuaris</div>
            <div class="cuadro-cuerpo">
                <?php if ($expired): ?>
                    <div class="alerta alerta-aviso">Sessi&oacute; expirada. Torna a identificar-te.</div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alerta alerta-error"><?= h($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="fila">
                        <label class="etiqueta" for="username">NIF</label>
                        <input type="text" id="username" name="username"
                               value="<?= h(strtoupper($_POST['username'] ?? '')) ?>"
                               autocomplete="username" autofocus required
                               placeholder="12345678A"
                               style="text-transform:uppercase;">
                    </div>
                    <div class="fila">
                        <label class="etiqueta" for="password">Contrasenya</label>
                        <input type="password" id="password" name="password"
                               autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="boton-ppal">Entrar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<div id="pie">PXE Manager &copy; <?= date('Y') ?></div>
</body>
</html>
