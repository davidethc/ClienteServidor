#!/usr/bin/env bash
# Simula la arquitectura Cliente-Servidor en dos nodos con Docker.
#   ./simular-dos-nodos.sh up      Construye y levanta los nodos
#   ./simular-dos-nodos.sh estado  Muestra los nodos, sus IP y quién responde
#   ./simular-dos-nodos.sh trafico Tráfico en vivo explicado (cliente → servidor)
#   ./simular-dos-nodos.sh logs    Logs crudos de ambos nodos
#   ./simular-dos-nodos.sh down    Apaga los nodos (añade -v para borrar la BD)
set -euo pipefail
cd "$(dirname "$0")"

estado() {
    echo "== Nodos en ejecución =="
    docker compose ps --format 'table {{.Name}}\t{{.Status}}\t{{.Ports}}'
    echo
    echo "== Direcciones IP =="
    for c in nodo1-cliente nodo2-servidor nodo2-db; do
        printf '  %-15s %s\n' "$c" "$(docker inspect -f '{{range $n, $v := .NetworkSettings.Networks}}{{$n}}={{$v.IPAddress}} {{end}}' "$c")"
    done
    echo
    echo "== Petición del navegador → NODO 1 → NODO 2 =="
    curl -s -D - -o /dev/null "http://localhost:${PUERTO_CLIENTE:-8090}/index.php?controller=service&action=index" \
        | grep -iE '^(HTTP|x-nodo)'
    echo
    echo "== Aislamiento: el CLIENTE no puede llegar a la base de datos =="
    if docker exec nodo1-cliente sh -c 'nc -z -w 2 nodo2-db 5432' 2>/dev/null; then
        echo "  ✗ el cliente alcanza la BD"
    else
        echo "  ✓ nodo1-cliente no tiene acceso a nodo2-db:5432"
    fi
}

case "${1:-up}" in
    up)
        docker compose up -d --build
        echo
        estado
        echo
        echo "Abre http://localhost:${PUERTO_CLIENTE:-8090}"
        ;;
    estado) estado ;;
    logs) docker compose logs -f --tail=0 cliente servidor ;;
    trafico)
        clear
        echo "TRÁFICO EN VIVO  ·  Navegador → NODO 1 (cliente) → NODO 2 (servidor)"
        echo "Haz clic en la app y mira aquí.  Para salir: Control + C"
        echo
        while true; do
            docker compose logs -f --tail=0 --no-color cliente servidor 2>/dev/null \
                | awk -f scripts/ver-trafico.awk
            sleep 2   # si los nodos se reinician, vuelve a conectarse solo
        done
        ;;
    down) shift; docker compose down "$@" ;;
    *) echo "Uso: $0 {up|estado|trafico|logs|down [-v]}"; exit 1 ;;
esac
