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
            // ─── Pujada NFS: ZIP que es descompacta ───────────────────────
            if (empty($_FILES['nfs_zip']['tmp_name']) ||
                $_FILES['nfs_zip']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Cal pujar el fitxer ZIP amb el sistema NFS.';
            } else {
                $zip_tmp = $_FILES['nfs_zip']['tmp_name'];
                $zip_name = $_FILES['nfs_zip']['name'];

                // Verificar que és un ZIP vàlid
                // ZipArchive::open() retorna ZipArchive::ER_OK (0) en PHP 7.4, no true
                $zip = new ZipArchive();
                $zip_result = $zip->open($zip_tmp);
                if ($zip_result !== true && $zip_result !== ZipArchive::ER_OK) {
                    $errors[] = 'El fitxer pujat no és un ZIP vàlid (codi: ' . $zip_result . ').';
                } else {
                    // Comprovar que conté vmlinuz i initrd (obligatoris)
                    $has_vmlinuz = false;
                    $has_initrd  = false;
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $fname = basename($zip->getNameIndex($i));
                        if ($fname === 'vmlinuz')   $has_vmlinuz = true;
                        if (preg_match('/^initrd/', $fname)) $has_initrd = true;
                    }
                    $zip->close();

                    if (!$has_vmlinuz) $errors[] = 'El ZIP no conté cap fitxer vmlinuz.';
                    if (!$has_initrd)  $errors[] = 'El ZIP no conté cap fitxer initrd.';
                }
            }

            if (empty($errors)) {
                // Crear directori i descompactar
                if (!is_dir($sys_dir)) mkdir($sys_dir, 0755, true);

                $zip = new ZipArchive();
                $zip->open($zip_tmp);  // Ja verificat abans, no cal tornar a comprovar

                // Descompactar eliminant el directori arrel del ZIP si n'hi ha
                // (per si l'usuari ha comprimit una carpeta en lloc del contingut)
                $first_entry = $zip->getNameIndex(0);
                $root_dir    = (substr_count(rtrim($first_entry, '/'), '/') === 0 &&
                                substr($first_entry, -1) === '/') ? $first_entry : '';

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->getNameIndex($i);
                    // Saltar el directori arrel si existeix
                    $rel = $root_dir ? substr($entry, strlen($root_dir)) : $entry;
                    if ($rel === '' || $rel === false) continue;

                    $dest = $sys_dir . '/' . $rel;
                    if (substr($entry, -1) === '/') {
                        if (!is_dir($dest)) mkdir($dest, 0755, true);
                    } else {
                        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
                        file_put_contents($dest, $zip->getFromIndex($i));
                    }
                }
                $zip->close();

                // Buscar vmlinuz i initrd descompactats per copiar-los a l'arrel
                // (el PXE necessita vmlinuz i initrd.img a l'arrel del directori)
                $found_vmlinuz = '';
                $found_initrd  = '';
                try {
                    $rii = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($sys_dir, FilesystemIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::SELF_FIRST,
                        RecursiveIteratorIterator::CATCH_GET_CHILD
                    );
                    foreach ($rii as $f) {
                        if (!$f->isFile()) continue;
                        if ($f->getFilename() === 'vmlinuz' && $found_vmlinuz === '') {
                            $found_vmlinuz = $f->getPathname();
                        }
                        if (preg_match('/^initrd/', $f->getFilename()) && $found_initrd === '') {
                            $found_initrd = $f->getPathname();
                        }
                    }
                } catch (Exception $e) {
                    // Ignorar errors de permisos en fitxers individuals
                }

                // Si vmlinuz/initrd no estan a l'arrel, copiar-los
                if ($found_vmlinuz && $found_vmlinuz !== $sys_dir . '/vmlinuz') {
                    copy($found_vmlinuz, $sys_dir . '/vmlinuz');
                }
                if ($found_initrd && $found_initrd !== $sys_dir . '/initrd.img') {
                    copy($found_initrd, $sys_dir . '/initrd.img');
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
                        <strong>NFS</strong> <span style="color:#666;">(carpeta completa via ZIP)</span>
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
                    El servidor descompactar&agrave; el ZIP a
                    <span class="mono"><?= h(PXE_BASE_DIR."/lives") ?>/<span id="info-nom-nfs">{nom}</span>/</span><br>
                    <strong>Estructura esperada:</strong>
                    <span class="mono" style="font-size:11px;">
                        boot/, casper/squashfs-root/, .disk/, EFI/, vmlinuz, initrd.gz
                    </span>
                </div>

                <!-- Selector de mode NFS -->
                <div class="fila">
                    <label class="etiqueta">Mode de pujada</label>
                    <div style="display:flex;gap:14px;margin-top:4px;">
                        <label style="font-family:arial;font-size:13px;display:flex;align-items:center;gap:5px;cursor:pointer;">
                            <input type="radio" name="nfs_mode" value="folder" id="nfs-mode-folder" checked style="width:auto;">
                            <strong>Carpeta</strong> <span style="color:#666;">(el navegador compacta en ZIP)</span>
                        </label>
                        <label style="font-family:arial;font-size:13px;display:flex;align-items:center;gap:5px;cursor:pointer;">
                            <input type="radio" name="nfs_mode" value="zip" id="nfs-mode-zip" style="width:auto;">
                            <strong>ZIP ja preparat</strong> <span style="color:#666;">(pujada directa)</span>
                        </label>
                    </div>
                </div>

                <!-- Opció A: seleccionar carpeta -->
                <div id="nfs-zona-folder" class="fila">
                    <label class="etiqueta">Carpeta del sistema live</label>
                    <div class="drop-zona" id="drop-nfs-folder"
                         onclick="document.getElementById('folder-input').click()">
                        <div id="drop-nfs-folder-text">
                            &#8681; Arrossega la carpeta aqu&iacute; o fes clic per seleccionar-la<br>
                            <small style="color:#6699cc;">El navegador la compactar&agrave; autom&agrave;ticament en ZIP</small>
                        </div>
                        <div class="drop-nombre" id="drop-nfs-folder-name"></div>
                    </div>
                    <input type="file" id="folder-input" webkitdirectory multiple style="display:none;">
                </div>

                <!-- Opció B: pujar ZIP directament -->
                <div id="nfs-zona-zip" class="fila" style="display:none;">
                    <label class="etiqueta">ZIP ja preparat</label>
                    <div class="drop-zona" id="drop-nfs-zip"
                         onclick="document.getElementById('zip-direct-input').click()">
                        <div id="drop-nfs-zip-text">
                            &#8681; Arrossega el fitxer .zip aqu&iacute; o fes clic per seleccionar-lo<br>
                            <small style="color:#6699cc;">S'envia directament sense processar al navegador</small>
                        </div>
                        <div class="drop-nombre" id="drop-nfs-zip-name"></div>
                    </div>
                    <input type="file" id="zip-direct-input" accept=".zip" style="display:none;">
                </div>

                <!-- Input ocult que sempre rep el ZIP final (generat o directe) -->
                <input type="file" id="nfs_zip_input" name="nfs_zip" style="display:none;" accept=".zip">

                <!-- Progrés compactació (només mode carpeta) -->
                <div id="zip-progress-area" style="display:none;margin-top:8px;">
                    <div class="etiqueta">Compactant en ZIP...</div>
                    <div class="prog-wrap">
                        <div class="prog-barra" id="zip-prog-barra" style="width:0%">0%</div>
                    </div>
                    <div id="zip-status" style="font-family:arial;font-size:11px;color:#336699;margin-top:3px;"></div>
                </div>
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

<!-- JSZip per compactar la carpeta al navegador -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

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
        ? 'Carpeta del sistema NFS'
        : 'Fitxers del sistema SquashFS';

    // Gestionar required dels inputs
    ['squashfs','vmlinuz','initrd'].forEach(k => {
        const el = document.getElementById('file-' + k);
        if (el) el.required = !isNfs;
    });
    const zipEl = document.getElementById('nfs_zip_input');
    if (zipEl) zipEl.required = isNfs;

    updateBootParamsHint();
}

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

// ─── Selector de mode NFS (carpeta / ZIP directe) ──────────────────────────
document.getElementById('nfs-mode-folder').addEventListener('change', updateNfsMode);
document.getElementById('nfs-mode-zip').addEventListener('change', updateNfsMode);

function updateNfsMode() {
    const isZipMode = document.getElementById('nfs-mode-zip').checked;
    document.getElementById('nfs-zona-folder').style.display = isZipMode ? 'none'  : 'block';
    document.getElementById('nfs-zona-zip').style.display    = isZipMode ? 'block' : 'none';
    document.getElementById('zip-progress-area').style.display = 'none';
    // Netejar selecció anterior
    document.getElementById('nfs_zip_input').value = '';
    document.getElementById('drop-nfs-folder-name').textContent = '';
    document.getElementById('drop-nfs-folder').classList.remove('fichero-ok');
    document.getElementById('drop-nfs-zip-name').textContent = '';
    document.getElementById('drop-nfs-zip').classList.remove('fichero-ok');
}

// ─── Opció A: seleccionar carpeta i compactar en ZIP ───────────────────────
const folderInput = document.getElementById('folder-input');
const dropNfsFolder = document.getElementById('drop-nfs-folder');

dropNfsFolder.addEventListener('dragover',  e => { e.preventDefault(); dropNfsFolder.classList.add('drag-sobre'); });
dropNfsFolder.addEventListener('dragleave', () => dropNfsFolder.classList.remove('drag-sobre'));
dropNfsFolder.addEventListener('drop', e => {
    e.preventDefault(); dropNfsFolder.classList.remove('drag-sobre');
    const items = e.dataTransfer.items;
    if (items && items.length > 0) collectFilesFromDrop(items);
});

folderInput.addEventListener('change', function() {
    if (this.files.length > 0) compactarEnZip(Array.from(this.files));
});

async function collectFilesFromDrop(items) {
    const files = [];
    const promises = [];
    for (let i = 0; i < items.length; i++) {
        const item = items[i].webkitGetAsEntry ? items[i].webkitGetAsEntry() : null;
        if (item) promises.push(traverseEntry(item, '', files));
    }
    await Promise.all(promises);
    if (files.length > 0) compactarEnZip(files);
}

async function traverseEntry(entry, path, files) {
    if (entry.isFile) {
        await new Promise(resolve => {
            entry.file(f => {
                Object.defineProperty(f, 'relativePath', { value: path + f.name });
                files.push(f);
                resolve();
            });
        });
    } else if (entry.isDirectory) {
        const reader = entry.createReader();
        await new Promise(resolve => {
            reader.readEntries(async entries => {
                for (const e of entries) await traverseEntry(e, path + entry.name + '/', files);
                resolve();
            });
        });
    }
}

async function compactarEnZip(files) {
    const progressArea = document.getElementById('zip-progress-area');
    const progBarra    = document.getElementById('zip-prog-barra');
    const status       = document.getElementById('zip-status');
    const dropNom      = document.getElementById('drop-nfs-folder-name');
    const dropTxt      = document.getElementById('drop-nfs-folder-text');

    progressArea.style.display = 'block';
    dropTxt.style.display = 'none';
    document.getElementById('btn-submit').disabled = true;

    const zip = new JSZip();
    let processed = 0;

    for (const file of files) {
        const relPath = file.relativePath || file.webkitRelativePath || file.name;
        zip.file(relPath, file);
        processed++;
        const pct = Math.round((processed / files.length) * 50);
        progBarra.style.width = pct + '%';
        progBarra.textContent = pct + '%';
        status.textContent = `Afegint fitxers: ${processed}/${files.length}`;
        if (processed % 50 === 0) await new Promise(r => setTimeout(r, 0));
    }

    status.textContent = 'Generant ZIP...';
    const blob = await zip.generateAsync({ type: 'blob' }, meta => {
        const pct = 50 + Math.round(meta.percent / 2);
        progBarra.style.width = pct + '%';
        progBarra.textContent = pct + '%';
    });

    const zipFile = new File([blob], 'sistema-nfs.zip', { type: 'application/zip' });
    const dt = new DataTransfer();
    dt.items.add(zipFile);
    document.getElementById('nfs_zip_input').files = dt.files;

    progBarra.style.width = '100%';
    progBarra.textContent = '100%';
    dropNfsFolder.classList.add('fichero-ok');
    dropNom.textContent = `✓ ${files.length} fitxers → ${fmtBytes(blob.size)}`;
    status.textContent  = 'ZIP llest per pujar.';
    document.getElementById('btn-submit').disabled = false;
}

// ─── Opció B: pujar ZIP ja preparat directament ─────────────────────────────
const dropNfsZip     = document.getElementById('drop-nfs-zip');
const zipDirectInput = document.getElementById('zip-direct-input');

dropNfsZip.addEventListener('dragover',  e => { e.preventDefault(); dropNfsZip.classList.add('drag-sobre'); });
dropNfsZip.addEventListener('dragleave', () => dropNfsZip.classList.remove('drag-sobre'));
dropNfsZip.addEventListener('drop', e => {
    e.preventDefault(); dropNfsZip.classList.remove('drag-sobre');
    const f = e.dataTransfer.files[0];
    if (f && f.name.endsWith('.zip')) setZipDirect(f);
    else alert('Cal seleccionar un fitxer .zip');
});

zipDirectInput.addEventListener('change', function() {
    if (this.files[0]) setZipDirect(this.files[0]);
});

function setZipDirect(f) {
    // Transferir directament a l'input del formulari
    const dt = new DataTransfer();
    dt.items.add(f);
    document.getElementById('nfs_zip_input').files = dt.files;

    dropNfsZip.classList.add('fichero-ok');
    document.getElementById('drop-nfs-zip-text').style.display = 'none';
    document.getElementById('drop-nfs-zip-name').textContent = `✓ ${f.name} (${fmtBytes(f.size)})`;
}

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

// ─── Barra de progrés en submit ─────────────────────────────────────────────
document.getElementById('form-upload').addEventListener('submit', function(e) {
    // Per NFS verificar que el ZIP s'ha generat
    const isNfs = document.getElementById('bt-nfs').checked;
    if (isNfs) {
        const zipInput = document.getElementById('nfs_zip_input');
        if (!zipInput.files || zipInput.files.length === 0) {
            e.preventDefault();
            alert('Cal seleccionar una carpeta per generar el ZIP primer.');
            return;
        }
    }
    document.getElementById('upload-progress-area').style.display = 'block';
    document.getElementById('btn-submit').disabled = true;
    let pct = 0;
    const bar = document.getElementById('prog-barra');
    setInterval(() => {
        if (pct < 90) { pct += Math.random() * 2; bar.style.width = pct + '%'; bar.textContent = Math.round(pct) + '%'; }
    }, 500);
});

// ─── Utilitat ────────────────────────────────────────────────────────────────
function fmtBytes(b) {
    if (b >= 1073741824) return (b/1073741824).toFixed(1) + ' GB';
    if (b >= 1048576)    return (b/1048576).toFixed(1) + ' MB';
    return (b/1024).toFixed(0) + ' KB';
}
</script>

<?php render_footer(); ?>
