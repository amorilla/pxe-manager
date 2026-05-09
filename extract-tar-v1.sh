#!/bin/bash
# extract-tar.sh — Extreu un tar.gz NFS al directori de destí PXE
# Cridat des de la web PHP via sudo
# Ús: extract-tar.sh <fitxer.tar.gz> <directori_destí> <strip>
#
# Codi de sortida:
#   0 — èxit
#   1 — error de paràmetres
#   2 — fitxer tar no trobat o no llegible
#   3 — directori destí invàlid (fora de PXE_BASE_DIR)
#   4 — error en la creació del directori
#   5 — error en l'extracció
#   6 — error en el renombrat d'initrd

set -euo pipefail

PXE_BASE_DIR="/srv/pxe/lives"   # Ajusta al teu entorn
LOG_FILE="/var/log/pxe-extract.log"

# ─── Funcions ────────────────────────────────────────────────────────────────
log() { echo "$(date '+%Y-%m-%d %H:%M:%S') [$$] $*" >> "$LOG_FILE"; }
die() { local code=$1; shift; echo "ERROR: $*" >&2; log "ERROR($code): $*"; exit "$code"; }

# ─── Paràmetres ──────────────────────────────────────────────────────────────
[[ $# -ne 3 ]] && die 1 "Ús: $0 <fitxer.tar.gz> <directori_destí> <strip>"

TAR_FILE="$1"
DEST_DIR="$2"
STRIP="$3"

# ─── Validacions ─────────────────────────────────────────────────────────────

# strip ha de ser 0 o 1
[[ "$STRIP" =~ ^[01]$ ]] || die 1 "El paràmetre strip ha de ser 0 o 1 (rebut: '$STRIP')"

# El fitxer tar ha d'existir i ser llegible
[[ -f "$TAR_FILE" ]]    || die 2 "Fitxer no trobat: '$TAR_FILE'"
[[ -r "$TAR_FILE" ]]    || die 2 "Fitxer no llegible: '$TAR_FILE'"

# Verificar que el fitxer és un tar.gz vàlid (comprovació de capçalera)
file "$TAR_FILE" | grep -q 'gzip' \
    || die 2 "El fitxer no és un gzip vàlid: '$TAR_FILE'"

# El directori destí ha d'estar dins PXE_BASE_DIR (evitar path traversal)
# Resoldre rutes sense necessitar que el directori existeixi
REAL_BASE=$(realpath "$PXE_BASE_DIR")
# Afegim / al final per evitar que /srv/pxe/lives-malicious passi la comprovació
REAL_DEST=$(realpath -m "$DEST_DIR")
[[ "$REAL_DEST/" == "$REAL_BASE/"* ]] \
    || die 3 "Directori destí fora de PXE_BASE_DIR: '$DEST_DIR'"

# ─── Creació del directori destí ─────────────────────────────────────────────
if [[ ! -d "$REAL_DEST" ]]; then
    mkdir -p "$REAL_DEST" || die 4 "No s'ha pogut crear el directori: '$REAL_DEST'"
fi

log "Iniciant extracció: '$TAR_FILE' → '$REAL_DEST' (strip=$STRIP)"

# ─── Extracció ───────────────────────────────────────────────────────────────
tar --numeric-owner -xzf "$TAR_FILE" \
    -C "$REAL_DEST" \
    --strip-components="$STRIP" \
    2>&1 | while IFS= read -r line; do log "tar: $line"; done

# Capturar el codi de sortida de tar (pipefail s'encarrega)
TAR_EXIT=${PIPESTATUS[0]}
[[ $TAR_EXIT -eq 0 ]] || die 5 "tar ha fallat amb codi $TAR_EXIT"

# ─── Renombrat initrd si cal ─────────────────────────────────────────────────
BOOT_DIR="$REAL_DEST/boot"
INITRD_DEST="$BOOT_DIR/initrd.img"

if [[ ! -f "$INITRD_DEST" ]]; then
    # Buscar qualsevol fitxer initrd* a boot/
    INITRD_FOUND=$(find "$BOOT_DIR" -maxdepth 1 -name 'initrd*' | head -1)
    if [[ -n "$INITRD_FOUND" ]]; then
        mv "$INITRD_FOUND" "$INITRD_DEST" \
            || die 6 "No s'ha pogut renombrar '$INITRD_FOUND' a 'initrd.img'"
        log "initrd renombrat: '$(basename "$INITRD_FOUND")' → 'initrd.img'"
    fi
fi

# ─── Permisos ─────────────────────────────────────────────────────────────────
chmod 755 "$REAL_DEST"
find "$REAL_DEST" -type d -exec chmod 755 {} +
find "$REAL_DEST" -type f -exec chmod 644 {} +

log "Extracció completada: '$REAL_DEST'"
echo "OK: sistema extret a '$REAL_DEST'"
exit 0

