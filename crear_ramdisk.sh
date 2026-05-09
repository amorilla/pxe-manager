
PUNTO_MONTAJE=""
TAMANO_SPEC="5G"
TAMANO_MINIMO_KB=$(( 6 * 1024 * 1024 ))

# MemAvailable: memoria real aprovechable por aplicaciones (incluye caché liberable)
RAM_DISPONIBLE_KB=$(awk '/^MemAvailable:/ { print $2 }' /proc/meminfo)
RAM_DISPONIBLE_GB=$(echo "scale=1; ${RAM_DISPONIBLE_KB} / 1048576" | bc)

if [[ ${RAM_DISPONIBLE_KB} -lt ${TAMANO_MINIMO_KB} ]]; then
    exit 2
fi

ok "Memoria suficiente. Continuando..."

# ── Crear punto de montaje si no existe ──────────────────────────────────────
if [[ ! -d "${PUNTO_MONTAJE}" ]]; then
    mkdir -p "${PUNTO_MONTAJE}"
    echo "Directorio creado."
fi

# ── Comprobar si ya hay algo montado ahí ─────────────────────────────────────
if mountpoint -q "${PUNTO_MONTAJE}"; then
    umount "${PUNTO_MONTAJE}"
fi

# ── Montar el ramdisk (tmpfs) ─────────────────────────────────────────────────
echo "Montando tmpfs de ${TAMANO_SPEC} en ${PUNTO_MONTAJE}..."
mount -t tmpfs -o size="${TAMANO_SPEC}",mode=1777 tmpfs "${PUNTO_MONTAJE}"

# ── Verificar el montaje ──────────────────────────────────────────────────────
if mountpoint -q "${PUNTO_MONTAJE}"; then
    echo ""
    df -h "${PUNTO_MONTAJE}"
    echo ""
    echo "Para desmontar cuando ya no lo necesites:"
    echo "      sudo umount ${PUNTO_MONTAJE}"
else
    echo "El montaje falló. Revisa los mensajes anteriores."
    exit 3
fi

