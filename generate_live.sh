#!/bin/bash
# Genera fitxers live per PXE des d'un disc físic o VDI (Fedora o Ubuntu)
# Ús: bash generate_lives.sh [--nfs | --squashfs] <disc|vdi> [destí_pxe]

set -euo pipefail

# ─── Valors per defecte ───────────────────────────────────────────────────────
FLAG_NFS=false
FLAG_SQUASHFS=true

# ─── flags ────────────────────────────────────────────────────────────────────
while [[ "$1" == --* ]]; do
    case "$1" in
        --nfs)      FLAG_NFS=true ; FLAG_SQUASHFS=false ;;
        --squashfs) FLAG_SQUASHFS=true ; FLAG_NFS=false ;;
        *)          echo "Flag desconegut: $1" >&2; exit 1 ;;
    esac
    shift
done

# ─── Paràmetres ───────────────────────────────────────────────────────────────
SOURCE="${1}"
PXE_BASE_DIR="${2:-./lives}"

WORK_DIR="/home/antonio/squash/squashfs_build"
MOUNT_DIR="/home/antonio/squash/mnt"
ROOT_PART=""
ROOT_TYPE=""

ROOTFS="$PXE_BASE_DIR/nfs/rootfs"
BOOT="$PXE_BASE_DIR/nfs/boot"
MNT="/home/antonio/squash/pxe-build"
TMPMNT="/home/antonio/squash/pxe-probe"

# ─── Validacions ──────────────────────────────────────────────────────────────
if [[ -z "$SOURCE" ]]; then
    echo "Ús: bash $0 [--nfs | --squashfs] <disc|vdi> [destí_pxe]"
    exit 1
fi

if [[ $EUID -ne 0 ]]; then
    echo "ERROR: Aquest script s'ha d'executar com a root"
    exit 1
fi

# ─── Detectar tipus d'origen ──────────────────────────────────────────────────
SOURCE_TYPE=""
if [[ -b "$SOURCE" ]]; then
    SOURCE_TYPE="disk"
    echo "Origen detectat: disc físic ($SOURCE)"
    if mount | grep -q "$SOURCE"; then
        echo "ERROR: El disc $SOURCE està muntat."
        exit 1
    fi
elif [[ -f "$SOURCE" && "$SOURCE" == *.vdi ]]; then
    SOURCE_TYPE="vdi"
    echo "Origen detectat: VDI ($SOURCE)"
else
    echo "ERROR: '$SOURCE' no és un disc físic vàlid ni un fitxer .vdi"
    exit 1
fi

# ─── Funció de neteja ─────────────────────────────────────────────────────────
cleanup() {
    set +e
    echo ""
    echo "Netejant..."

    umount -R "$MNT" 2>/dev/null
    umount -R "$TMPMNT" 2>/dev/null

    umount "$MOUNT_DIR/dev"  2>/dev/null || true
    umount "$MOUNT_DIR/proc" 2>/dev/null || true
    umount "$MOUNT_DIR/sys"  2>/dev/null || true
    umount "$MOUNT_DIR"      2>/dev/null || true
    [[ -n "${NBD_DEV:-}" ]] && qemu-nbd --disconnect "$NBD_DEV" 2>/dev/null
    #[[ "$SOURCE_TYPE" == "vdi" ]] && qemu-nbd --disconnect /dev/nbd0 2>/dev/null || true
    rm -rf "$WORK_DIR"
}
trap cleanup EXIT

rm -Rf "$ROOTFS" "$BOOT" "$MNT" "$TMPMNT" "$WORK_DIR"

mkdir -p "$WORK_DIR" "$MOUNT_DIR"

if $FLAG_NFS; then
# NFS

mkdir -p "$ROOTFS" "$BOOT" "$MNT" "$TMPMNT"

echo "[1] Preparando dispositivo..."

if [[ "$SOURCE" == *.vdi ]]; then
  modprobe nbd max_part=16
  qemu-nbd --connect=/dev/nbd0 "$SOURCE"
  
  sleep 2
  partprobe /dev/nbd0 || true
  
  NBD_DEV="/dev/nbd0"
  DEV="$NBD_DEV"
else
  DEV="$SOURCE"
fi

echo "[2] Activando LVM (si existe)..."
vgscan >/dev/null 2>&1 || true
vgchange -ay >/dev/null 2>&1 || true

detect_root_partition() {
  echo "[*] Buscando rootfs..." >&2

  for p in $(lsblk -ln -o NAME "$DEV" | tail -n +2); do
    PART="/dev/$p"

    # Intento normal
    mount -o ro "$PART" "$TMPMNT" 2>/dev/null || continue

    if [[ -f "$TMPMNT/etc/os-release" ]]; then
      echo "$PART"
      umount "$TMPMNT"
      return
    fi

    # Detectar si es Btrfs
    if findmnt -n -o FSTYPE "$TMPMNT" | grep -q btrfs; then
      echo "→ Detectado Btrfs en $PART" >&2

      # Listar subvolúmenes
      SUBVOLS=$(btrfs subvolume list "$TMPMNT" 2>/dev/null | awk '{print $NF}')

      umount "$TMPMNT"

      for sv in $SUBVOLS; do
        mount -o ro,subvol="$sv" "$PART" "$TMPMNT" 2>/dev/null || continue

        if [[ -f "$TMPMNT/etc/os-release" ]]; then
          echo "$PART|$sv"
          umount "$TMPMNT"
          return
        fi

        umount "$TMPMNT"
      done
    else
      umount "$TMPMNT"
    fi
  done

  echo "❌ No se encontró rootfs válido" >&2
  exit 1
}

ROOT_INFO=$(detect_root_partition)

if [[ -z "$ROOT_INFO" ]]; then
  echo "❌ ROOT_INFO vacío"
  exit 1
fi

PART="${ROOT_INFO%%|*}"
SUBVOL="${ROOT_INFO#*|}"

echo "[3] Montando rootfs..."
if [[ "$SUBVOL" != "$PART" ]]; then
  mount -o ro,subvol="$SUBVOL" "$PART" "$MNT"
else
  mount -o ro "$PART" "$MNT"
fi

echo "[4] Copiando sistema..."

rsync -aHAX --delete \
  --exclude={"/dev/*","/proc/*","/sys/*","/tmp/*","/run/*","/mnt/*","/media/*","/lost+found"} \
  "$MNT"/ "$ROOTFS"

echo "[5] Limpieza..."
rm -f "$ROOTFS/etc/fstab"
echo "" > "$ROOTFS/etc/machine-id"
rm -rf "$ROOTFS/var/log/"* || true

echo "[6] Detectando distro..."
if [[ -f "$ROOTFS/etc/fedora-release" ]]; then
  DISTRO="fedora"
elif grep -qi ubuntu "$ROOTFS/etc/os-release"; then
  DISTRO="ubuntu"
else
  echo "❌ Distro no soportada"
  exit 1
fi

echo "→ $DISTRO"

echo "[7] Preparando chroot..."
for d in dev proc sys run; do
  mount --bind "/$d" "$ROOTFS/$d"
done

echo "[8] Instalando soporte overlay (dracut)..."

mkdir -p "$ROOTFS/usr/lib/dracut/modules.d/90overlayfs"

cat > "$ROOTFS/usr/lib/dracut/modules.d/90overlayfs/module-setup.sh" <<'EOF'
#!/bin/bash
check() { return 0; }
depends() { echo "base"; }
install() {
    inst_hook pre-mount 01 "$moddir/overlay.sh"
}
EOF

cat > "$ROOTFS/usr/lib/dracut/modules.d/90overlayfs/overlay.sh" <<'EOF'
#!/bin/sh
mkdir -p /run/overlay/{upper,work}
mount -t tmpfs tmpfs /run/overlay
mount -t overlay overlay -o lowerdir=/sysroot,upperdir=/run/overlay/upper,workdir=/run/overlay/work /sysroot
EOF

chmod +x "$ROOTFS/usr/lib/dracut/modules.d/90overlayfs/"*

echo "[9] Generando initramfs..."

if [[ "$DISTRO" == "fedora" ]]; then
  chroot "$ROOTFS" bash -c '
    K=$(ls /lib/modules | sort | tail -n1)
    dracut -f --kver $K --add "network nfs" --add-driver "overlay" --omit "asahi ssh-client"
    echo $K > /kernel_version
  '
else
  chroot "$ROOTFS" bash -c '
    apt-get update
    apt-get install -y nfs-common
    update-initramfs -u
    K=$(ls /lib/modules | sort | tail -n1)
    echo $K > /kernel_version
  '
fi

KERNEL=$(cat "$ROOTFS/kernel_version")

echo "[10] Copiando kernel/initramfs..."
cp "$ROOTFS/boot/vmlinuz-$KERNEL" "$BOOT/vmlinuz"

cp "$ROOTFS/boot/initramfs-$KERNEL.img" "$BOOT/initrd.img" 2>/dev/null || \
cp "$ROOTFS/boot/initrd.img-$KERNEL" "$BOOT/initrd.img"

echo "[11] Limpiando mounts..."
for d in dev proc sys run; do
  umount "$ROOTFS/$d"
done

umount "$MNT"

echo "[12] Creació del fitxer tar..."
cd $PXE_BASE_DIR/nfs
tar --numeric-owner -czf ../nfs-boot-root.tar.gz boot rootfs > /dev/null 2>&1

rm -Rf $PXE_BASE_DIR/nfs

echo ""
echo "✓ Fitxers preparats"
echo "  Origen       : $SOURCE_TYPE ($SOURCE)"
echo "  Distribució  : $DISTRO" #" — $DISTRO_DESC"
echo "  Fitxer tar   : $PXE_BASE_DIR/nfs-boot-root.tar.gz"
echo "  Kernel       : $KERNEL"

exit 0


else
# squashfs

# ─── Dependències ─────────────────────────────────────────────────────────────
REQUIRED_CMDS="mksquashfs lsblk blkid unsquashfs"
[[ "$SOURCE_TYPE" == "vdi" ]] && REQUIRED_CMDS="$REQUIRED_CMDS qemu-nbd"

for cmd in $REQUIRED_CMDS; do
    if ! command -v "$cmd" &>/dev/null; then
        echo "ERROR: Falta el comandament '$cmd'"
        exit 1
    fi
done

# ─── Funció: muntar partició (suport ext4 i btrfs) ────────────────────────────
mount_partition() {
    local part="$1"
    local mntdir="$2"
    local mode="${3:-ro}"
    local fstype
    fstype=$(blkid -o value -s TYPE "$part" 2>/dev/null || echo "")

    case "$fstype" in
        btrfs)
            if mount -o "$mode,subvol=root" "$part" "$mntdir" 2>/dev/null; then
                return 0
            fi
            mount -o "$mode" "$part" "$mntdir"
            ;;
        *)
            mount -o "$mode" "$part" "$mntdir"
            ;;
    esac
}

# ─── Funció: detectar partició arrel ──────────────────────────────────────────
# Usa lsblk -rn (raw, sense capçalera, sense caràcters d'arbre)
detect_root_partition() {
    local dev="$1"
    ROOT_PART=""
    ROOT_TYPE=""

    echo "  Analitzant particions..."

    # lsblk -rn: format raw sense caràcters d'arbre
    # Columnes: NAME SIZE TYPE
    # Filtrar només particions, ordenar per mida descendent
    local partitions
    partitions=$(lsblk -rbn -o NAME,SIZE,TYPE "$dev" 2>/dev/null | \
        awk '$3 == "part" {print $2, "/dev/"$1}' | \
        sort -rn | awk '{print $2}')

    if [[ -z "$partitions" ]]; then
        echo "ERROR: No s'han trobat particions al dispositiu $dev"
        exit 1
    fi

    echo "  Ordre d'exploració (major a menor):"
    while IFS= read -r part; do
        local sz fstype
        sz=$(lsblk -rbno SIZE "$part" 2>/dev/null | head -1)
        fstype=$(blkid -o value -s TYPE "$part" 2>/dev/null || echo "buit")
        printf "    %-15s %12s bytes  fstype=%s\n" "$part" "$sz" "$fstype"
    done <<< "$partitions"

    while IFS= read -r part; do
        [[ -z "$part" ]] && continue

        local fstype
        fstype=$(blkid -o value -s TYPE "$part" 2>/dev/null || echo "")

        case "$fstype" in
            ext4|ext3|ext2|btrfs|xfs|f2fs) ;;
            *)
                echo "  Saltant $part (fstype='${fstype:-buit}')"
                continue
                ;;
        esac

        echo -n "  Provant $part ($fstype)... "

        local mount_ok=0
        if [[ "$fstype" == "btrfs" ]]; then
            mount -o ro,subvol=root "$part" "$MOUNT_DIR" 2>/dev/null && mount_ok=1
            if [[ $mount_ok -eq 0 ]]; then
                mount -o ro "$part" "$MOUNT_DIR" 2>/dev/null && mount_ok=1
            fi
        else
            mount -o ro "$part" "$MOUNT_DIR" 2>/dev/null && mount_ok=1
        fi

        if [[ $mount_ok -eq 1 ]]; then
            if [[ -f "$MOUNT_DIR/etc/os-release" ]] && \
               [[ -d "$MOUNT_DIR/usr" ]] && \
               [[ -d "$MOUNT_DIR/etc" ]]; then
                echo "→ Partició arrel trobada!"
                umount "$MOUNT_DIR"
                ROOT_PART="$part"
                ROOT_TYPE="$fstype"
                return 0
            else
                echo "→ No és arrel"
                umount "$MOUNT_DIR"
            fi
        else
            echo "→ No es pot muntar"
        fi
    done <<< "$partitions"

    echo "ERROR: No s'ha pogut trobar la partició arrel"
    exit 1
}

# ─── Preparar entorn ──────────────────────────────────────────────────────────
echo "[1/8] Preparant entorn de treball..."
rm -rf "$WORK_DIR"
mkdir -p "$MOUNT_DIR"

# ─── Connectar origen ─────────────────────────────────────────────────────────
echo "[2/8] Connectant origen..."

if [[ "$SOURCE_TYPE" == "vdi" ]]; then
    modprobe nbd max_part=8
    qemu-nbd --disconnect /dev/nbd0 2>/dev/null || true
    qemu-nbd --connect=/dev/nbd0 "$SOURCE"
    sleep 2
    ROOT_DEV="/dev/nbd0"
    NBD_DEV="/dev/nbd0"
else
    ROOT_DEV="$SOURCE"
fi

echo "Particions detectades:"
lsblk -o NAME,SIZE,TYPE,FSTYPE,LABEL "$ROOT_DEV"

# ─── Detectar partició arrel ──────────────────────────────────────────────────
echo "[3/8] Detectant partició arrel..."
detect_root_partition "$ROOT_DEV"

if [[ -z "$ROOT_PART" ]]; then
    echo "ERROR: No s'ha pogut detectar la partició arrel"
    exit 1
fi

echo "Partició arrel: $ROOT_PART"

# ─── Detectar distribució ─────────────────────────────────────────────────────
echo "[4/8] Detectant distribució..."
mount_partition "$ROOT_PART" "$MOUNT_DIR" "ro"

DISTRO=""
DISTRO_DESC=""

if [[ -f "$MOUNT_DIR/etc/fedora-release" ]]; then
    DISTRO="fedora"
    DISTRO_DESC=$(cat "$MOUNT_DIR/etc/fedora-release")
elif [[ -f "$MOUNT_DIR/etc/lsb-release" ]] && grep -q "Ubuntu" "$MOUNT_DIR/etc/lsb-release" 2>/dev/null; then
    DISTRO="ubuntu"
    DISTRO_DESC=$(grep "DISTRIB_DESCRIPTION" "$MOUNT_DIR/etc/lsb-release" | cut -d= -f2 | tr -d '"')
elif [[ -f "$MOUNT_DIR/etc/os-release" ]]; then
    OS_ID=$(grep  '^ID='         "$MOUNT_DIR/etc/os-release" | cut -d= -f2 | tr -d '"')
    OS_NAME=$(grep '^NAME='      "$MOUNT_DIR/etc/os-release" | cut -d= -f2 | tr -d '"')
    OS_VER=$(grep  '^VERSION_ID=' "$MOUNT_DIR/etc/os-release" | cut -d= -f2 | tr -d '"')
    case "${OS_ID,,}" in
        fedora) DISTRO="fedora"; DISTRO_DESC="$OS_NAME $OS_VER" ;;
        ubuntu) DISTRO="ubuntu"; DISTRO_DESC="$OS_NAME $OS_VER" ;;
        *)
            echo "  Distribució: ${OS_NAME:-desconeguda} — usant configuració Fedora/dracut"
            DISTRO="fedora"
            DISTRO_DESC="${OS_NAME:-desconeguda} ${OS_VER:-}"
            ;;
    esac
fi

if [[ -z "$DISTRO" ]]; then
    echo "ERROR: No s'ha pogut detectar la distribució"
    exit 1
fi

echo "Distribució detectada: $DISTRO — $DISTRO_DESC"
PXE_DIR="$PXE_BASE_DIR/$DISTRO"

# ─── Detectar kernel i initramfs ──────────────────────────────────────────────
echo "[5/8] Verificant kernel i initramfs..."

KERNEL_VERSION=$(ls "$MOUNT_DIR/lib/modules/" 2>/dev/null | sort -V | tail -1)

if [[ -z "$KERNEL_VERSION" ]]; then
    echo "ERROR: No s'ha pogut detectar la versió del kernel"
    exit 1
fi

echo "Versió del kernel detectada: $KERNEL_VERSION"

VMLINUZ="$MOUNT_DIR/boot/vmlinuz-$KERNEL_VERSION"

if [[ "$DISTRO" == "fedora" ]]; then
    INITRAMFS="$MOUNT_DIR/boot/initramfs-$KERNEL_VERSION.img"
    if [[ ! -f "$INITRAMFS" ]]; then
        INITRAMFS=$(ls "$MOUNT_DIR/boot/initramfs-"* 2>/dev/null | grep -v rescue | sort -V | tail -1)
    fi
else
    INITRAMFS="$MOUNT_DIR/boot/initrd.img-$KERNEL_VERSION"
    if [[ ! -f "$INITRAMFS" ]]; then
        INITRAMFS=$(ls "$MOUNT_DIR/boot/initrd.img-"* 2>/dev/null | sort -V | tail -1)
    fi
fi

if [[ ! -f "$VMLINUZ" ]]; then
    echo "ERROR: No es troba vmlinuz per al kernel $KERNEL_VERSION"
    exit 1
fi

if [[ ! -f "$INITRAMFS" ]]; then
    echo "ERROR: No es troba initramfs per al kernel $KERNEL_VERSION"
    exit 1
fi

# ─── Dracut (només Fedora) ────────────────────────────────────────────────────
PXE_KERNEL_VERSION=""
if [[ -f "$PXE_DIR/vmlinuz" ]]; then
    PXE_KERNEL_VERSION=$(file "$PXE_DIR/vmlinuz" | grep -oP 'version \K[^ ]+' || true)
fi

LIVE_SUPPORT=$(lsinitrd "$INITRAMFS" 2>/dev/null | grep -i "dracut-live" || true)

if [[ "$DISTRO" == "fedora" ]]; then
    if [[ -z "$LIVE_SUPPORT" ]] || [[ "$KERNEL_VERSION" != "$PXE_KERNEL_VERSION" ]]; then
        if [[ -z "$LIVE_SUPPORT" ]]; then
            echo "  initramfs sense suport live → regenerant amb dracut..."
        else
            echo "  Canvi de kernel ($PXE_KERNEL_VERSION → $KERNEL_VERSION) → regenerant initramfs..."
        fi

        sleep 2
        umount -l "$MOUNT_DIR"
        sleep 2
        mount_partition "$ROOT_PART" "$MOUNT_DIR" "rw"
        mount --bind /dev  "$MOUNT_DIR/dev"
        mount --bind /proc "$MOUNT_DIR/proc"
        mount --bind /sys  "$MOUNT_DIR/sys"

        chroot "$MOUNT_DIR" dracut --add "dmsquash-live livenet" \
               --add-driver "overlay" \
               --omit "asahi ssh-client" \
               -v -N --force \
               /boot/initramfs-$KERNEL_VERSION.img \
               $KERNEL_VERSION

        umount "$MOUNT_DIR/dev"
        umount "$MOUNT_DIR/proc"
        umount "$MOUNT_DIR/sys"
        umount "$MOUNT_DIR"
        mount_partition "$ROOT_PART" "$MOUNT_DIR" "ro"

        echo "  initramfs regenerat correctament"
    else
        echo "  initramfs amb suport live OK → no cal regenerar"
    fi
else
    echo "  Ubuntu amb casper → usant initramfs natiu"
fi

echo "  vmlinuz  : $VMLINUZ"
echo "  initramfs: $INITRAMFS"

mkdir -p "$WORK_DIR/boot"
cp "$VMLINUZ"   "$WORK_DIR/boot/vmlinuz"
cp "$INITRAMFS" "$WORK_DIR/boot/initrd.img"

sleep 2
umount -l "$MOUNT_DIR"
sleep 2

# ─── Extreure rootfs i generar squashfs ───────────────────────────────────────
echo "[6/8] Extraient rootfs i generant squashfs..."

if [[ "$DISTRO" == "fedora" ]]; then
    mkdir -p "$WORK_DIR/LiveOS"
    #if [[ "$ROOT_TYPE" == "ext4" ]]; then
	    # TODO sudo tune2fs -O ^orphan_file /dev/sdX1  ($ROOT_PART ??)
	    #sudo tune2fs -O ^orphan_file "$ROOT_PART"
	    #exit
    #fi
    dd if="$ROOT_PART" of="$WORK_DIR/LiveOS/rootfs.img" bs=4M status=progress
    SQUASHFS_SRC="$WORK_DIR/LiveOS"

	# ===== CHEQUEAR Y REDUCIR =====

	ROOTFS_IMG="$WORK_DIR/LiveOS/rootfs.img"
	echo "[+] Chequeando filesystem..."
        if [[ "$ROOT_TYPE" == "btrfs" ]]; then
		MNT="$WORK_DIR/rootfs-tmp"
		# Preparar
		mkdir -p $MNT
		# Asociar loop
		LOOP=$(losetup -fP --show $ROOTFS_IMG)
		# Montar
		mount $LOOP $MNT
		SIZE_MARGIN_MB=1024          # margen extra para resize
		# Obtener uso real en bytes
		CURRENT_SIZE=$(btrfs filesystem usage -b $MNT | grep "Used:" | awk '{print $2}' | head -n 1)
		# Añadir 1GB extra
		CURRENT_SIZE=$((CURRENT_SIZE / 1024 / 1024))
		NEW_SIZE=$((CURRENT_SIZE + SIZE_MARGIN_MB))
		echo "[+] Reduciendo filesystem al mínimo..."
		echo "[+] Añadiendo margen de seguridad..."
		echo "Usado: ${CURRENT_SIZE}M"
		echo "Nuevo tamaño: ${NEW_SIZE}M"
		# Redimensionar FS
		btrfs filesystem resize ${NEW_SIZE}M $MNT
		# Desmontar
		umount $MNT
		losetup -d $LOOP
		# Recortar archivo
		truncate -s ${NEW_SIZE}M "$ROOTFS_IMG"
	else 
		e2fsck -f "$ROOTFS_IMG"
		echo "[+] Reduciendo filesystem al mínimo..."
		resize2fs -M "$ROOTFS_IMG"
		echo "[+] Añadiendo margen de seguridad..."
		SIZE_MARGIN_MB=1024          # margen extra para resize
		CURRENT_SIZE=$(du -m "$ROOTFS_IMG" | cut -f1)
		NEW_SIZE=$((CURRENT_SIZE + SIZE_MARGIN_MB))
		echo "Usado: ${CURRENT_SIZE}M"
		echo "Nuevo tamaño: ${NEW_SIZE}M"
		truncate -s ${NEW_SIZE}M "$ROOTFS_IMG"
		resize2fs "$ROOTFS_IMG"  
	fi
else
    mkdir -p "$WORK_DIR/casper"
    mount_partition "$ROOT_PART" "$MOUNT_DIR" "ro"

    echo "  Generant filesystem.squashfs per a casper..."
    mksquashfs "$MOUNT_DIR" "$WORK_DIR/casper/filesystem.squashfs" \
        -comp gzip -noappend -no-xattrs \
        -e "$MOUNT_DIR/proc" -e "$MOUNT_DIR/sys" \
        -e "$MOUNT_DIR/dev"  -e "$MOUNT_DIR/run" \
        -e "$MOUNT_DIR/tmp"  -e "$MOUNT_DIR/mnt"

    umount "$MOUNT_DIR"
    SQUASHFS_SRC="$WORK_DIR/casper"
fi

[[ "$SOURCE_TYPE" == "vdi" ]] && qemu-nbd --disconnect "$NBD_DEV"

# ─── Generar squashfs.img exterior ────────────────────────────────────────────
echo "[7/8] Generant squashfs.img..."
OUTPUT="$WORK_DIR/squashfs.img"
mksquashfs "$SQUASHFS_SRC" "$OUTPUT" -comp gzip -b 131072 -noappend

echo "Verificant estructura del squashfs:"
unsquashfs -l "$OUTPUT"

# ─── Desplegar al servidor PXE ────────────────────────────────────────────────
echo "[8/8] Desplegant a $PXE_DIR..."
mkdir -p "$PXE_DIR"

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
for f in squashfs.img vmlinuz initrd.img; do
    if [[ -f "$PXE_DIR/$f" ]]; then
        mv "$PXE_DIR/$f" "$PXE_DIR/$f.$TIMESTAMP.bak"
        echo "Backup: $PXE_DIR/$f.$TIMESTAMP.bak"
    fi
done

cp "$OUTPUT"                   "$PXE_DIR/squashfs.img"
cp "$WORK_DIR/boot/vmlinuz"    "$PXE_DIR/vmlinuz"
cp "$WORK_DIR/boot/initrd.img" "$PXE_DIR/initrd.img"


echo ""
echo "✓ Fitxers preparats"
echo "  Origen       : $SOURCE_TYPE ($SOURCE)"
echo "  Distribució  : $DISTRO — $DISTRO_DESC"
echo "  squashfs.img : $(du -h $PXE_DIR/squashfs.img | cut -f1)"
echo "  vmlinuz      : $(du -h $PXE_DIR/vmlinuz | cut -f1)"
echo "  initrd.img   : $(du -h $PXE_DIR/initrd.img | cut -f1)"
echo "  Kernel       : $KERNEL_VERSION"

fi

