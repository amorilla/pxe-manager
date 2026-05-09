#!/bin/bash

set -e 

# 1. Comprobar que se han pasado exactamente 2 parámetros
if [ "$#" -ne 3 ]; then
    echo "Uso: $0 <ruta_del_fichero> <destino> <strip>"
    exit 1
fi

FICHERO=$1
DESTINO=$2
STRIP=$3

# 2. Comprobar si el fichero existe y es un fichero regular (-f)
if [ ! -f "$FICHERO" ]; then
    echo "Error: El fichero '$FICHERO' no existe o no es un fichero regular."
    exit 1
fi

# 3. Comprobar que el segundo parámetro contiene un DESTINO (no está vacío)
if [ -z "$DESTINO" ]; then
    echo "Error: El segundo parámetro (DESTINO) no puede estar vacío."
    exit 1
fi

# EXTRAE:
mkdir -p $DESTINO
tar --numeric-owner -xzf $FICHERO -C $DESTINO --strip-components="$STRIP" > /dev/null 2>&1

exit 0

