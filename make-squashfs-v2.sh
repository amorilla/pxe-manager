#!/bin/bash
# Genera squashfs.img para PXE desde un disco físico o VDI (Fedora o Ubuntu)
# Uso: ./generate_squashfs.sh <disco|vdi> [destino_pxe]
# Ejemplo disco físico : ./generate_squashfs.sh /dev/sdb /srv/pxe
# Ejemplo VDI          : ./generate_squashfs.sh /vms/fedora.vdi /srv/pxe

set -e

# ─── Parámetros ───────────────────────────────────────────────────────────────
SOURCE="${1}"
PXE_BASE_DIR="${2:-/home/antonio/squash/srv/pxe}"
WORK_DIR="/home/antonio/squash/squashfs_build"
MOUNT_DIR="/home/antonio/squash/mnt"
PXE_HTTP="http://192.168.1.50"        # ← Ajustar a la IP del servidor PXE
TFTP_DIR="/home/antonio/squash/tftpboot"                  # ← Ajustar al directorio TFTP
PXELINUX_CFG="$TFTP_DIR/ipxe/lives.ipxe"

# ─── Validaciones ─────────────────────────────────────────────────────────────
if [[ -z "$SOURCE" ]]; then
    echo "Uso: $0 <disco|vdi> [destino_pxe]"
    echo "  Disco físico : $0 /dev/sdb /srv/pxe"
    echo "  VDI          : $0 /vms/fedora.vdi /srv/pxe"
    exit 1
fi

if [[ $EUID -ne 0 ]]; then
    echo "ERROR: Este script debe ejecutarse como root"
    exit 1
fi

# ─── Detectar tipo de origen ──────────────────────────────────────────────────
SOURCE_TYPE=""
if [[ -b "$SOURCE" ]]; then
    SOURCE_TYPE="disk"
    echo "Origen detectado: disco físico ($SOURCE)"

    if mount | grep -q "$SOURCE"; then
        echo "ERROR: El disco $SOURCE está montado. Desmóntalo antes de continuar"
        mount | grep "$SOURCE"
        exit 1
    fi

elif [[ -f "$SOURCE" && "$SOURCE" == *.vdi ]]; then
    SOURCE_TYPE="vdi"
    echo "Origen detectado: VDI ($SOURCE)"

else
    echo "ERROR: '$SOURCE' no es un disco físico válido ni un fichero .vdi"
    exit 1
fi

# ─── Dependencias ─────────────────────────────────────────────────────────────
REQUIRED_CMDS="mksquashfs fdisk unsquashfs"
[[ "$SOURCE_TYPE" == "vdi" ]] && REQUIRED_CMDS="$REQUIRED_CMDS qemu-nbd"

for cmd in $REQUIRED_CMDS; do
    if ! command -v "$cmd" &>/dev/null; then
        echo "ERROR: Falta el comando '$cmd'"
        [[ "$cmd" == "qemu-nbd" ]] && echo "  Instala: qemu-utils"
        [[ "$cmd" == "mksquashfs" || "$cmd" == "unsquashfs" ]] && echo "  Instala: squashfs-tools"
        exit 1
    fi
done

# ─── Función de limpieza ──────────────────────────────────────────────────────
cleanup() {
    echo ""
    echo "Limpiando..."
    umount "$MOUNT_DIR/dev"  2>/dev/null || true
    umount "$MOUNT_DIR/proc" 2>/dev/null || true
    umount "$MOUNT_DIR/sys"  2>/dev/null || true
    umount "$MOUNT_DIR"      2>/dev/null || true
    [[ "$SOURCE_TYPE" == "vdi" ]] && qemu-nbd --disconnect /dev/nbd0 2>/dev/null || true
    rm -rf "$WORK_DIR"
}
trap cleanup EXIT

# ─── Función: actualizar menú PXE ─────────────────────────────────────────────
update_pxe_menu() {
    local distro="$1"
    local kernel_ver="$2"

    mkdir -p "$(dirname $PXELINUX_CFG)"

    # Crear fichero base si no existe
    if [[ ! -f "$PXELINUX_CFG" ]]; then
        cat > "$PXELINUX_CFG" <<EOF
DEFAULT menu.c32
PROMPT 0
TIMEOUT 300
MENU TITLE Selecciona sistema operativo

EOF
    fi

    # Eliminar entrada anterior de esta distribución si existe
    if grep -q "^LABEL $distro$" "$PXELINUX_CFG"; then
        sed -i "/^LABEL $distro$/,/^$/d" "$PXELINUX_CFG"
        echo "  Entrada PXE anterior de $distro eliminada"
    fi

    # Añadir nueva entrada según distribución
    if [[ "$distro" == "fedora" ]]; then
        cat >> "$PXELINUX_CFG" <<EOF
LABEL fedora
  MENU LABEL Fedora Live ($kernel_ver)
  KERNEL fedora/vmlinuz
  APPEND initrd=fedora/initrd.img \\
         root=live:$PXE_HTTP/fedora/squashfs.img \\
         rd.live.image \\
         rd.live.overlay.overlayfs \\
         rhgb quiet

EOF
    else
        cat >> "$PXELINUX_CFG" <<EOF
LABEL ubuntu
  MENU LABEL Ubuntu Live ($kernel_ver)
  KERNEL ubuntu/vmlinuz
  APPEND initrd=ubuntu/initrd.img \\
         boot=casper \\
         netboot=url \\
         url=$PXE_HTTP/ubuntu/squashfs.img \\
         quiet splash

EOF
    fi

    echo "  Menú PXE actualizado: $PXELINUX_CFG"
}

# ─── Preparar entorno ─────────────────────────────────────────────────────────
echo "[1/8] Preparando entorno de trabajo..."
rm -rf "$WORK_DIR"
rm -rf "$MOUNT_DIR"
mkdir -p "$MOUNT_DIR"

# ─── Conectar origen ──────────────────────────────────────────────────────────
echo "[2/8] Conectando origen..."

if [[ "$SOURCE_TYPE" == "vdi" ]]; then
    modprobe nbd max_part=8
    qemu-nbd --disconnect /dev/nbd0 2>/dev/null || true
    qemu-nbd --connect=/dev/nbd0 "$SOURCE"
    sleep 2
    ROOT_DEV="/dev/nbd0"
else
    ROOT_DEV="$SOURCE"
fi

echo "Particiones detectadas:"
fdisk -l "$ROOT_DEV"

ROOT_PART=$(fdisk -l "$ROOT_DEV" | awk '/ficheros de Linux/ {print $1}' | head -1)

if [[ -z "$ROOT_PART" ]]; then
    echo "ERROR: No se ha podido detectar la partición raíz ext4"
    exit 1
fi

echo "Partición raíz detectada: $ROOT_PART"

# ─── Detectar distribución ────────────────────────────────────────────────────
echo "[3/8] Detectando distribución..."
mount -o ro "$ROOT_PART" "$MOUNT_DIR"

DISTRO=""
if [[ -f "$MOUNT_DIR/etc/fedora-release" ]]; then
    DISTRO="fedora"
elif [[ -f "$MOUNT_DIR/etc/lsb-release" ]] && grep -q "Ubuntu" "$MOUNT_DIR/etc/lsb-release"; then
    DISTRO="ubuntu"
fi

if [[ -z "$DISTRO" ]]; then
    echo "ERROR: No se ha podido detectar la distribución (Fedora o Ubuntu)"
    exit 1
fi

echo "Distribución detectada: $DISTRO"
PXE_DIR="$PXE_BASE_DIR/$DISTRO"

# ─── Detectar kernel e initramfs ──────────────────────────────────────────────
echo "[4/8] Verificando kernel e initramfs..."

KERNEL_VERSION=$(ls "$MOUNT_DIR/lib/modules/" | sort -V | tail -1)

if [[ -z "$KERNEL_VERSION" ]]; then
    echo "ERROR: No se ha podido detectar la versión del kernel"
    exit 1
fi

echo "Versión del kernel detectada: $KERNEL_VERSION"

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
    echo "ERROR: No se encuentra vmlinuz para el kernel $KERNEL_VERSION"
    exit 1
fi

if [[ ! -f "$INITRAMFS" ]]; then
    echo "ERROR: No se encuentra initramfs para el kernel $KERNEL_VERSION"
    exit 1
fi

# ─── Dracut (solo Fedora) ─────────────────────────────────────────────────────
PXE_KERNEL_VERSION=""
if [[ -f "$PXE_DIR/vmlinuz" ]]; then
    PXE_KERNEL_VERSION=$(file "$PXE_DIR/vmlinuz" | grep -oP 'version \K[^ ]+' || true)
fi

LIVE_SUPPORT=$(lsinitrd "$INITRAMFS" 2>/dev/null | grep -i "dracut-live" || true)

if [[ "$DISTRO" == "fedora" ]]; then
    if [[ -z "$LIVE_SUPPORT" ]] || [[ "$KERNEL_VERSION" != "$PXE_KERNEL_VERSION" ]]; then
        if [[ -z "$LIVE_SUPPORT" ]]; then
            echo "  initramfs sin soporte live → regenerando con dracut..."
        else
            echo "  Cambio de kernel detectado ($PXE_KERNEL_VERSION → $KERNEL_VERSION) → regenerando initramfs..."
        fi

        umount "$MOUNT_DIR"
        mount -o rw "$ROOT_PART" "$MOUNT_DIR"
        mount --bind /dev  "$MOUNT_DIR/dev"
        mount --bind /proc "$MOUNT_DIR/proc"
        mount --bind /sys  "$MOUNT_DIR/sys"

        chroot "$MOUNT_DIR" dracut --add "live livenet" \
               --add-driver "overlay" \
               --force \
               /boot/initramfs-$KERNEL_VERSION.img \
               $KERNEL_VERSION

        umount "$MOUNT_DIR/dev"
        umount "$MOUNT_DIR/proc"
        umount "$MOUNT_DIR/sys"
        umount "$MOUNT_DIR"
        mount -o ro "$ROOT_PART" "$MOUNT_DIR"

        echo "  initramfs regenerado correctamente"
    else
        echo "  initramfs con soporte live OK → no es necesario regenerar"
    fi
else
    echo "  Ubuntu con casper → usando initramfs nativo"
fi

echo "  vmlinuz  : $VMLINUZ"
echo "  initramfs: $INITRAMFS"

mkdir -p "$WORK_DIR/boot"
cp "$VMLINUZ"   "$WORK_DIR/boot/vmlinuz"
cp "$INITRAMFS" "$WORK_DIR/boot/initrd.img"

#umount "$MOUNT_DIR"

# ─── Extraer rootfs y generar squashfs ────────────────────────────────────────
echo "[5/8] Extrayendo rootfs y generando squashfs..."

if [[ "$DISTRO" == "fedora" ]]; then
    mkdir -p "$WORK_DIR/LiveOS"
    dd if="$ROOT_PART" of="$WORK_DIR/LiveOS/rootfs.img" bs=4M status=progress
    SQUASHFS_SRC="$WORK_DIR/LiveOS"
    ROOTFS_IMG="$SQUASHFS_SRC/rootfs.img"
    # ===== CHEQUEAR Y REDUCIR =====
    echo "[+] Chequeando filesystem..."
    e2fsck -f "$ROOTFS_IMG"
    echo "[+] Reduciendo filesystem al mínimo..."
    resize2fs -M "$ROOTFS_IMG"
    # ===== AÑADIR MARGEN =====
    echo "[+] Añadiendo margen de seguridad..."
    SIZE_MARGIN_MB=1024          # margen extra para resize
    CURRENT_SIZE=$(du -m "$ROOTFS_IMG" | cut -f1)
    NEW_SIZE=$((CURRENT_SIZE + SIZE_MARGIN_MB))
    truncate -s ${NEW_SIZE}M "$ROOTFS_IMG"
    resize2fs "$ROOTFS_IMG"

else
    mkdir -p "$WORK_DIR/casper"
    #mount -o ro "$ROOT_PART" "$MOUNT_DIR"

    echo "  Generando filesystem.squashfs para casper..."
    mksquashfs "$MOUNT_DIR" "$WORK_DIR/casper/filesystem.squashfs" \
        -comp gzip \
        -noappend \
        -e "$MOUNT_DIR/proc" \
        -e "$MOUNT_DIR/sys" \
        -e "$MOUNT_DIR/dev" \
        -e "$MOUNT_DIR/run" \
        -e "$MOUNT_DIR/tmp" \
        -e "$MOUNT_DIR/mnt"

    #umount "$MOUNT_DIR"
    SQUASHFS_SRC="$WORK_DIR/casper"
fi

umount "$MOUNT_DIR"

# Desconectar VDI si procede
[[ "$SOURCE_TYPE" == "vdi" ]] && qemu-nbd --disconnect /dev/nbd0

# ─── Generar squashfs.img exterior ────────────────────────────────────────────
echo "[6/8] Generando squashfs.img..."
OUTPUT="$WORK_DIR/squashfs.img"
mksquashfs "$SQUASHFS_SRC" "$OUTPUT" -comp gzip -noappend

echo "Verificando estructura del squashfs:"
unsquashfs -l "$OUTPUT"


# DEPLOY PXE
# ==========================
#REMOTE_PATH="$PXE_BASE/$DISTRO/$VERSION"
#
#ssh "$PXE_USER@$PXE_HOST" "mkdir -p $REMOTE_PATH"
#
#if [ "$DISTRO" = "fedora" ]; then
#scp "$WORKDIR/squashfs.img" "$PXE_USER@$PXE_HOST:$REMOTE_PATH/"
#else
#scp "$WORKDIR/filesystem.squashfs" "$PXE_USER@$PXE_HOST:$REMOTE_PATH/"
#fi
#
#scp "$WORKDIR/vmlinuz" "$PXE_USER@$PXE_HOST:$REMOTE_PATH/"
#scp "$WORKDIR/initrd" "$PXE_USER@$PXE_HOST:$REMOTE_PATH/"
#
#ssh "$PXE_USER@$PXE_HOST" 
#"ln -sfn $REMOTE_PATH $PXE_BASE/$DISTRO/latest"


# ─── Desplegar en servidor PXE ────────────────────────────────────────────────
echo "[7/8] Desplegando en $PXE_DIR..."
mkdir -p "$PXE_DIR"

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
for f in squashfs.img vmlinuz initrd.img; do
    if [[ -f "$PXE_DIR/$f" ]]; then
        cp "$PXE_DIR/$f" "$PXE_DIR/$f.$TIMESTAMP.bak"
        echo "Backup: $PXE_DIR/$f.$TIMESTAMP.bak"
    fi
done

cp "$OUTPUT"                   "$PXE_DIR/squashfs.img"
cp "$WORK_DIR/boot/vmlinuz"    "$PXE_DIR/vmlinuz"
cp "$WORK_DIR/boot/initrd.img" "$PXE_DIR/initrd.img"

# ─── Actualizar menú PXE ──────────────────────────────────────────────────────
echo "[8/8] Actualizando menú PXE..."
update_pxe_menu "$DISTRO" "$KERNEL_VERSION"

echo ""
echo "✓ Despliegue completado en $PXE_DIR"
echo "  Origen       : $SOURCE_TYPE ($SOURCE)"
echo "  Distribución : $DISTRO"
echo "  squashfs.img : $(du -h $PXE_DIR/squashfs.img | cut -f1)"
echo "  vmlinuz      : $(du -h $PXE_DIR/vmlinuz | cut -f1)"
echo "  initrd.img   : $(du -h $PXE_DIR/initrd.img | cut -f1)"
echo "  Kernel       : $KERNEL_VERSION"
echo "  Menú PXE     : $PXELINUX_CFG"
