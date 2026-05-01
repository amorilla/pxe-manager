#!/usr/bin/env bash
set -euo pipefail

INPUT="${1:-}"
NAME="${2:-}"

BASE="/media/antonio/pxe-lives/srv/pxe"
ROOTFS="$BASE/$NAME/rootfs"
BOOT="$BASE/$NAME/boot"
MENU="$BASE/lives.ipxe"

MNT="/mnt/pxe-build"
TMPMNT="/mnt/pxe-probe"

SERVER="192.168.1.50"   # ⚠️ CAMBIAR

if [[ -z "$INPUT" || -z "$NAME" ]]; then
  echo "Uso: $0 <dispositivo|imagen.vdi> <nombre>"
  exit 1
fi

mkdir -p "$ROOTFS" "$BOOT" "$MNT" "$TMPMNT"

cleanup() {
  set +e
  umount -R "$MNT" 2>/dev/null
  umount -R "$TMPMNT" 2>/dev/null
  [[ -n "${NBD_DEV:-}" ]] && qemu-nbd --disconnect "$NBD_DEV" 2>/dev/null
}
trap cleanup EXIT

echo "[1] Preparando dispositivo..."

if [[ "$INPUT" == *.vdi ]]; then
  modprobe nbd max_part=16
  qemu-nbd --connect=/dev/nbd0 "$INPUT"
  
  sleep 2
  partprobe /dev/nbd0 || true
  
  NBD_DEV="/dev/nbd0"
  DEV="$NBD_DEV"
else
  DEV="$INPUT"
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

cp "$ROOTFS/boot/initramfs-$KERNEL.img" "$BOOT/initramfs.img" 2>/dev/null || \
cp "$ROOTFS/boot/initrd.img-$KERNEL" "$BOOT/initramfs.img"

echo "[11] Limpiando mounts..."
for d in dev proc sys run; do
  umount "$ROOTFS/$d"
done

umount "$MNT"

echo "[12] Añadiendo entrada iPXE..."

cat >> "$MENU" <<EOF

:$NAME
kernel http://$SERVER/pxe/$NAME/boot/vmlinuz ip=dhcp root=nfs:$SERVER:$ROOTFS ro rd.neednet=1
initrd http://$SERVER/pxe/$NAME/boot/initramfs.img
boot
EOF

echo "✔ Sistema $NAME listo"
echo "→ Rootfs: $ROOTFS"
echo "→ Boot:   $BOOT"

