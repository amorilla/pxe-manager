<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
session_start_secure();
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sys_name    = sanitize_name($_POST['sys_name'] ?? '');
    $sys_label   = trim($_POST['sys_label'] ?? '');
    $distro      = $_POST['distro'] ?? 'ubuntu';
    $boot_type   = $_POST['boot_type'] ?? 'squashfs';
    $boot_params = trim($_POST['boot_params'] ?? '');

    // ─── Validacions comunes ───────────────────────────────────────────────
    if (!$sys_name)  $errors[] = 'El nom del sistema és obligatori (només lletres, números, guions).';
    if (!$sys_label) $errors[] = "L'etiqueta del menú és obligatòria.";

    if (empty($errors)) {
        $exists = db()->prepare('SELECT id FROM pxe_systems WHERE name = ?');
        $exists->execute([$sys_name]);
        if ($exists->fetch()) $errors[] = "Ja existeix un sistema amb el nom '$sys_name'.";
    }

    if (empty($errors)) {
        $sys_dir = PXE_BASE_DIR . '/lives/' . $sys_name;

        if ($boot_type === 'nfs') {

			if (empty($_FILES['nfs_tar']['tmp_name']) ||
			    $_FILES['nfs_tar']['error'] !== UPLOAD_ERR_OK) {
			    $errors[] = 'Cal pujar el fitxer tar.gz amb el sistema NFS.';
			} else {
			    $tar_tmp = $_FILES['nfs_tar']['tmp_name'];
			
			    // ── Anàlisi prèvia sense extreure ────────────────────────────────
			    $tar_info = analyze_nfs_tar($tar_tmp);
			
			    if (!$tar_info['ok']) {
			        // Afegir tots els errors de validació d'estructura
			        foreach ($tar_info['errors'] as $e) $errors[] = $e;
			    }
			}
			
			if (empty($errors)) {
			    if (!is_dir($sys_dir)) mkdir($sys_dir, 0755, true);
			
			    // ── Extracció amb el strip detectat automàticament ────────────────
			    $extract_out = [];
			    $extract_ret = 0;
				if (empty($errors)) {
				    $extraction = extract_nfs_tar($tar_tmp, $sys_dir, $tar_info['strip']);
				
				    if (!$extraction['ok']) {
				        $errors[] = 'Error en l\'extracció: ' . $extraction['output'];
				        // Netejar directori parcial si s'ha creat
				        if (is_dir($sys_dir)) {
				            rmdir($sys_dir);
				        }
				    }
				}
			}

        } else {
            // ─── Pujada squashfs: tres fitxers individuals ─────────────────
            $required = ['squashfs' => 'squashfs.img', 'vmlinuz' => 'vmlinuz', 'initrd' => 'initrd.img'];
            $files = [];
            foreach ($required as $key => $dest) {
                if (empty($_FILES[$key]['tmp_name']) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = "El fitxer '$dest' és obligatori.";
                } else {
                    $files[$key] = $_FILES[$key];
                }
            }

            if (empty($errors)) {
                if (!is_dir($sys_dir)) mkdir($sys_dir, 0755, true);
                foreach ($required as $key => $dest) {
                    if (!move_uploaded_file($files[$key]['tmp_name'], $sys_dir . '/' . $dest)) {
                        $errors[] = "Error en desar el fitxer '$dest'.";
                    }
                }
            }
        }
    }

    // ─── Desar a BD i regenerar menú ──────────────────────────────────────
    if (empty($errors)) {

        $params = $boot_params ?: default_boot_params($distro, $sys_name, $boot_type);
        $user   = current_user();

        db()->prepare('INSERT INTO pxe_systems (name, label, distro, boot_type, boot_params, created_by)
                       VALUES (?,?,?,?,?,?)')
           ->execute([$sys_name, $sys_label, $distro, $boot_type, $params, $user['id']]);

        if (!regenerate_pxe_menu()) {
            $errors[] = 'Sistema desat però no s\'ha pogut actualitzar el menú PXE. Comprova els permisos de ' . PXELINUX_CFG;
        } else {
            $tipus = $boot_type === 'nfs' ? 'NFS' : 'squashfs';
            log_activity('upload', "Sistema '$sys_name' ($distro, $tipus) pujat correctament");
            flash('ok', "Sistema '$sys_name' creat ($tipus) i menú PXE actualitzat.");
            header('Location: systems.php');
            exit;
        }
    }
}

render_header('Pujar fitxers', 'upload');
?>

<div class="tit-pagina">Pujar fitxers <span>Afegeix un nou sistema live al servidor PXE</span></div>

<?php foreach ($errors as $e): ?>
    <div class="alerta alerta-error"><?= h($e) ?></div>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data" id="form-upload">
<div class="rejilla-2">

    <!-- ─── Columna esquerra: informació del sistema ─────────────────────── -->
    <div class="cuadro">
        <div class="cuadro-titulo">Informació del sistema</div>
        <div class="cuadro-cuerpo">

            <div class="fila">
                <label class="etiqueta" for="sys_name">Nom intern <small style="font-weight:normal;">(sense espais)</small></label>
                <input type="text" id="sys_name" name="sys_name"
                       value="<?= h($_POST['sys_name'] ?? '') ?>"
                       placeholder="ubuntu-live" required
                       pattern="[a-z0-9_\-]+"
                       autocomplete="off">
                <div id="check-name" style="font-family:arial;font-size:11px;margin-top:2px;"></div>
            </div>

            <div class="fila">
                <label class="etiqueta" for="sys_label">Descripci&oacute; al menú PXE</label>
                <input type="text" id="sys_label" name="sys_label"
                       value="<?= h($_POST['sys_label'] ?? '') ?>"
                       placeholder="Ubuntu Live 22.04" required
                       autocomplete="off">
                <div id="check-label" style="font-family:arial;font-size:11px;margin-top:2px;"></div>
            </div>

            <div class="fila">
                <label class="etiqueta" for="distro">Distribució</label>
                <select id="distro" name="distro">
                    <option value="ubuntu"  <?= ($_POST['distro'] ?? 'ubuntu') === 'ubuntu'  ? 'selected' : '' ?>>Ubuntu</option>
                    <option value="fedora"  <?= ($_POST['distro'] ?? '') === 'fedora'  ? 'selected' : '' ?>>Fedora</option>
                    <option value="generic" <?= ($_POST['distro'] ?? '') === 'generic' ? 'selected' : '' ?>>Gen&egrave;ric</option>
                </select>
            </div>

            <!-- Selector de tipus d'arrencada -->
            <div class="fila">
                <label class="etiqueta">Tipus d'arrencada</label>
                <div style="display:flex;gap:16px;margin-top:4px;">
                    <label style="font-family:arial;font-size:13px;display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="boot_type" value="squashfs"
                               id="bt-squashfs"
                               <?= ($_POST['boot_type'] ?? 'squashfs') === 'squashfs' ? 'checked' : '' ?>
                               style="width:auto;">
                        <strong>SquashFS</strong> <span style="color:#666;">(fitxers individuals)</span>
                    </label>
                    <label style="font-family:arial;font-size:13px;display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="boot_type" value="nfs"
                               id="bt-nfs"
                               <?= ($_POST['boot_type'] ?? '') === 'nfs' ? 'checked' : '' ?>
                               style="width:auto;">
                        <strong>NFS</strong> <span style="color:#666;">(fitxer tar.gz)</span>
                    </label>
                </div>
            </div>

            <div class="fila">
                <label class="etiqueta" for="boot_params">
                    Par&agrave;metres d'arrencada
                    <small style="font-weight:normal;">(opcional)</small>
                </label>
                <textarea id="boot_params" name="boot_params" rows="3"
                          style="resize:vertical;"><?= h($_POST['boot_params'] ?? '') ?></textarea>
                <div id="params-hint" style="font-family:arial;font-size:11px;color:#336699;margin-top:2px;"></div>
            </div>

            <div class="alerta alerta-info">
                Els fitxers es desaran a
                <span class="mono"><?= h(PXE_BASE_DIR."/lives") ?>/<span id="info-nom">{nom}</span>/</span>
            </div>

        </div>
    </div>

    <!-- ─── Columna dreta: fitxers ───────────────────────────────────────── -->
    <div class="cuadro">
        <div class="cuadro-titulo" id="fitxers-titol">Fitxers del sistema</div>
        <div class="cuadro-cuerpo">

            <!-- Zona squashfs (3 fitxers) -->
            <div id="zona-squashfs">
                <?php
                $file_fields = [
                    ['key'=>'squashfs','label'=>'squashfs.img','desc'=>'Imatge SquashFS amb el sistema de fitxers'],
                    ['key'=>'vmlinuz', 'label'=>'vmlinuz',     'desc'=>'Kernel del sistema'],
                    ['key'=>'initrd',  'label'=>'initrd.img',  'desc'=>'Initial RAM disk'],
                ];
                foreach ($file_fields as $f): ?>
                <div class="fila">
                    <label class="etiqueta"><?= $f['label'] ?></label>
                    <div class="drop-zona" id="drop-<?= $f['key'] ?>"
                         onclick="document.getElementById('file-<?= $f['key'] ?>').click()">
                        <div id="drop-text-<?= $f['key'] ?>">
                            &#8681; Arrossega aqu&iacute; o fes clic per seleccionar<br>
                            <small style="color:#6699cc;"><?= $f['desc'] ?></small>
                        </div>
                        <div class="drop-nombre" id="drop-name-<?= $f['key'] ?>"></div>
                    </div>
                    <input type="file" id="file-<?= $f['key'] ?>" name="<?= $f['key'] ?>"
                           style="display:none;">
                </div>
                <?php endforeach; ?>
            </div>

			<!-- Zona NFS -->
			<div id="zona-nfs" style="display:none;">
			    <div class="alerta alerta-info" style="margin-bottom:10px;">
			        El servidor descomprimir&agrave; el tar.gz a
			        <span class="mono"><?= h(PXE_BASE_DIR."/lives") ?>/<span id="info-nom-nfs">{nom}</span>/</span><br>
			        <strong>Estructura esperada dins el tar.gz:</strong><br>
			        <span class="mono" style="font-size:11px;">
			            boot/vmlinuz &nbsp;&nbsp; boot/initrd.img &nbsp;&nbsp; rootfs/&hellip;
			        </span>
			    </div>
			
			    <div class="fila">
			        <label class="etiqueta">Fitxer tar.gz del sistema live</label>
			        <div class="drop-zona" id="drop-nfs-tar"
			             onclick="document.getElementById('tar-direct-input').click()">
			            <div id="drop-nfs-tar-text">
			                &#8681; Arrossega el fitxer .tar.gz aqu&iacute; o fes clic per seleccionar-lo<br>
			                <small style="color:#6699cc;">Estructura: boot/ i rootfs/</small>
			            </div>
			            <div class="drop-nombre" id="drop-nfs-tar-name"></div>
			        </div>
			        <input type="file" id="tar-direct-input" accept=".gz,.tar.gz" style="display:none;">
			    </div>
			
			    <!-- Input que rep el fitxer i s'envia amb el formulari -->
			    <input type="file" id="nfs_tar_input" name="nfs_tar" style="display:none;">
			</div>

            <hr style="border:none;border-top:1px solid #aabbcc;margin:12px 0;">

            <div id="upload-progress-area" style="display:none;">
                <div class="etiqueta">Pujant fitxers...</div>
                <div class="prog-wrap">
                    <div class="prog-barra" id="prog-barra" style="width:0%">0%</div>
                </div>
            </div>

            <div style="margin-top:10px;display:flex;gap:6px;">
                <button type="submit" class="boton boton-ppal" id="btn-submit">&#8679; Pujar sistema</button>
                <a href="systems.php" class="boton">Cancel&middot;lar</a>
            </div>

        </div>
    </div>

</div>
</form>

<script>
// ─── Drag & Drop per squashfs ───────────────────────────────────────────────
<?php foreach (['squashfs','vmlinuz','initrd'] as $key): ?>
(function() {
    const zona  = document.getElementById('drop-<?= $key ?>');
    const input = document.getElementById('file-<?= $key ?>');
    const nom   = document.getElementById('drop-name-<?= $key ?>');
    const txt   = document.getElementById('drop-text-<?= $key ?>');

    zona.addEventListener('dragover',  e => { e.preventDefault(); zona.classList.add('drag-sobre'); });
    zona.addEventListener('dragleave', () => zona.classList.remove('drag-sobre'));
    zona.addEventListener('drop', e => {
        e.preventDefault(); zona.classList.remove('drag-sobre');
        const f = e.dataTransfer.files[0];
        if (f) setFile(f);
    });
    input.addEventListener('change', () => { if (input.files[0]) setFile(input.files[0]); });

    function setFile(f) {
        const dt = new DataTransfer(); dt.items.add(f); input.files = dt.files;
        zona.classList.add('fichero-ok');
        txt.style.display = 'none';
        nom.textContent = '✓ ' + f.name + ' (' + fmtBytes(f.size) + ')';
    }
})();
<?php endforeach; ?>

// ─── Canvi de tipus d'arrencada ─────────────────────────────────────────────
function updateBootType() {
    const isNfs = document.getElementById('bt-nfs').checked;
    document.getElementById('zona-squashfs').style.display = isNfs ? 'none' : 'block';
    document.getElementById('zona-nfs').style.display      = isNfs ? 'block' : 'none';
    document.getElementById('fitxers-titol').textContent   = isNfs
        ? 'Fitxer tar del sistema NFS'
        : 'Fitxers del sistema SquashFS';

    // Gestionar required dels inputs
    ['squashfs','vmlinuz','initrd'].forEach(k => {
        const el = document.getElementById('file-' + k);
        if (el) el.required = !isNfs;
    });
    const tarEl = document.getElementById('nfs_tar_input');
    if (tarEl) tarEl.required = isNfs;

    updateBootParamsHint();
}

// ─── Inicialitzar nom si ve d'un POST amb errors ─────────────────────────
(function() {
    const nom = document.getElementById('sys_name').value.trim();
    if (nom) {
        document.getElementById('info-nom').textContent = nom;
        const nfsNom = document.getElementById('info-nom-nfs');
        if (nfsNom) nfsNom.textContent = nom;
    }
})();

document.getElementById('bt-squashfs').addEventListener('change', updateBootType);
document.getElementById('bt-nfs').addEventListener('change', updateBootType);

// Inicialitzar estat
updateBootType();

// ─── Actualitzar hint de paràmetres d'arrencada ─────────────────────────────
async function updateBootParamsHint() {
    const isNfs   = document.getElementById('bt-nfs').checked;
    const distro  = document.getElementById('distro').value;
    const name    = document.getElementById('sys_name').value || '{nom}';
    const hint    = document.getElementById('params-hint');
    const params  = document.getElementById('boot_params');

    hint.textContent = 'Carregant paràmetres...';

    // Construir l'URL amb els valors JS com a query params
    const url = new URL('boot_params_hint.php', window.location.href);
    url.searchParams.set('distro', distro);
    url.searchParams.set('name',   name);
    url.searchParams.set('type',   isNfs ? 'nfs' : 'squashfs');

    try {
        const response = await fetch(url);
        if (!response.ok) throw new Error('Error HTTP: ' + response.status);

        const data = await response.json();
        params.placeholder = data.params;
        hint.textContent   = 'Paràmetres generats automàticament si es deixa buit.';

    } catch (err) {
        hint.textContent   = 'Error al carregar els paràmetres.';
        console.error(err);
    }
}

document.getElementById('distro').addEventListener('change', updateBootParamsHint);
document.getElementById('sys_name').addEventListener('input', function() {
    const nom = this.value || '{nom}';
    document.getElementById('info-nom').textContent = nom;
    const nfsNom = document.getElementById('info-nom-nfs');
    if (nfsNom) nfsNom.textContent = nom;
    updateBootParamsHint();
    // Reset validació
    this.style.borderColor = '';
    document.getElementById('check-name').innerHTML = '';
    document.getElementById('btn-submit').disabled = false;
    clearTimeout(timerName);
    if (this.value.trim().length >= 1)
        timerName = setTimeout(() => checkField('name', this.value.trim(), 'check-name'), 400);
});

// ─── Drag & Drop zona NFS tar ──────────────────────────────────────────
const dropNfsTar   = document.getElementById('drop-nfs-tar');
const tarDirectInput = document.getElementById('tar-direct-input');

dropNfsTar.addEventListener('dragover', e => {
    e.preventDefault();
    dropNfsTar.classList.add('drag-sobre');
});
dropNfsTar.addEventListener('dragleave', () => dropNfsTar.classList.remove('drag-sobre'));
dropNfsTar.addEventListener('drop', e => {
    e.preventDefault();
    dropNfsTar.classList.remove('drag-sobre');
    const f = e.dataTransfer.files[0];
    if (f && (f.name.endsWith('.tar.gz') || f.name.endsWith('.tgz'))) {
        setTarDirect(f);
    } else {
        alert('Cal seleccionar un fitxer .tar.gz');
    }
});

tarDirectInput.addEventListener('change', function() {
    if (this.files[0]) setTarDirect(this.files[0]);
});

function setTarDirect(f) {
    const dt = new DataTransfer();
    dt.items.add(f);
    document.getElementById('nfs_tar_input').files = dt.files;

    dropNfsTar.classList.add('fichero-ok');
    document.getElementById('drop-nfs-tar-text').style.display = 'none';
    document.getElementById('drop-nfs-tar-name').textContent =
        '✓ ' + f.name + ' (' + fmtBytes(f.size) + ')';
}

// ─── Validació en submit ────────────────────────────────────────────────────
document.getElementById('form-upload').addEventListener('submit', function(e) {
    // ── Netejar errors anteriors ──────────────────────────────────────
    document.querySelectorAll('.alerta-error').forEach(el => el.remove());

    const isNfs = document.getElementById('bt-nfs').checked;
    if (isNfs) {
        const tarInput = document.getElementById('nfs_tar_input');
        if (!tarInput.files || tarInput.files.length === 0) {
            e.preventDefault();
            alert('Cal seleccionar un fitxer tar.gz abans de pujar.');
            return;
        }
    }
    document.getElementById('upload-progress-area').style.display = 'block';
    document.getElementById('btn-submit').disabled = true;
    let pct = 0;
    const bar = document.getElementById('prog-barra');
    setInterval(() => {
        if (pct < 90) {
            pct += Math.random() * 2;
            bar.style.width = pct + '%';
            bar.textContent = Math.round(pct) + '%';
        }
    }, 500);
});

// ─── Validació AJAX de nom i etiqueta ───────────────────────────────────────
let timerName = null, timerLabel = null;

function checkField(field, value, feedbackId) {
    const el = document.getElementById(feedbackId);
    if (!value) { el.innerHTML = ''; return; }
    el.innerHTML = '<span style="color:#336699;">&#8635; Comprovant...</span>';
    fetch('check_field.php?field=' + field + '&value=' + encodeURIComponent(value))
        .then(r => r.json())
        .then(data => {
            if (data.exists) {
                el.innerHTML = '<span style="color:#cc2200;">&#10007; Aquest ' +
                    (field === 'name' ? 'nom' : 'etiqueta') + ' ja existeix.</span>';
                document.getElementById(field === 'name' ? 'sys_name' : 'sys_label')
                    .style.borderColor = '#cc8888';
                document.getElementById('btn-submit').disabled = true;
            } else {
                el.innerHTML = '<span style="color:#226600;">&#10003; Disponible.</span>';
                document.getElementById(field === 'name' ? 'sys_name' : 'sys_label')
                    .style.borderColor = '#88bb88';
                revalidateSubmit();
            }
        }).catch(() => { el.innerHTML = ''; });
}

function revalidateSubmit() {
    const nameOk  = !document.getElementById('check-name').innerHTML.includes('cc2200');
    const labelOk = !document.getElementById('check-label').innerHTML.includes('cc2200');
    document.getElementById('btn-submit').disabled = !(nameOk && labelOk);
}

document.getElementById('sys_label').addEventListener('input', function() {
    this.style.borderColor = '';
    document.getElementById('check-label').innerHTML = '';
    document.getElementById('btn-submit').disabled = false;
    clearTimeout(timerLabel);
    if (this.value.trim().length >= 1)
        timerLabel = setTimeout(() => checkField('label', this.value.trim(), 'check-label'), 400);
});



// ─── Utilitat ────────────────────────────────────────────────────────────────
function fmtBytes(b) {
    if (b >= 1073741824) return (b/1073741824).toFixed(1) + ' GB';
    if (b >= 1048576)    return (b/1048576).toFixed(1) + ' MB';
    return (b/1024).toFixed(0) + ' KB';
}
</script>

<?php render_footer(); ?>
