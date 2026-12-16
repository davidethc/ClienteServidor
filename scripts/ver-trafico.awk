# Traduce los logs de Nginx (NODO 1) y Apache (NODO 2) a frases legibles.
# Uso: docker compose logs -f --no-color cliente servidor | awk -f scripts/ver-trafico.awk
BEGIN {
    m["member"]="Miembros"; m["class"]="Clases"; m["payment"]="Pagos"; m["service"]="Servicios"
    m["locker"]="Casilleros"; m["routine"]="Rutinas"; m["diet"]="Dieta"; m["access"]="Accesos"; m["product"]="Productos"
    a["index"]="ver la lista"; a["create"]="abrir formulario nuevo"; a["store"]="GUARDAR nuevo registro"
    a["edit"]="abrir edición"; a["update"]="GUARDAR cambios"; a["delete"]="ELIMINAR"; a["show"]="ver detalle"
    a["assign"]="ASIGNAR casillero"; a["release"]="LIBERAR casillero"; a["checkIn"]="REGISTRAR ENTRADA"
    a["checkOut"]="REGISTRAR SALIDA"; a["saveMeal"]="GUARDAR comida"; a["deleteMeal"]="quitar comida"
    a["addExercise"]="AGREGAR ejercicio"; a["deleteExercise"]="quitar ejercicio"; a["adjustStock"]="AJUSTAR STOCK"
    s["200"]="200 OK"; s["302"]="302 OK (redirige)"; s["304"]="304 sin cambios"; s["403"]="403 PROHIBIDO"
    s["404"]="404 no existe"; s["405"]="405 método no permitido"; s["500"]="500 error"
}
function param(path, key,   r) {
    if (match(path, key "=[^&]+")) { r = substr(path, RSTART + length(key) + 1, RLENGTH - length(key) - 1); return r }
    return ""
}
function describe(method, path,   c, ac, mod, act) {
    c = param(path, "controller"); ac = param(path, "action")
    if (c == "") c = "member"; if (ac == "") ac = "index"
    mod = (c in m) ? m[c] : c; act = (ac in a) ? a[ac] : ac
    return mod " → " act
}
{
    node = ($1 ~ /cliente/) ? "C" : (($1 ~ /servidor/) ? "S" : "")
    if (node == "" || match($0, /"(GET|POST) [^ ]+/) == 0) next
    split(substr($0, RSTART + 1, RLENGTH - 1), rq, " "); method = rq[1]; path = rq[2]
    rest = substr($0, RSTART + RLENGTH)
    ip = ""; for (i = 1; i <= NF; i++) if ($i == "|") { ip = $(i + 1); break }
    if (ip == "127.0.0.1") next
    code = ""; if (match(rest, /" [0-9][0-9][0-9]/)) code = substr(rest, RSTART + 2, 3)
    st = (code in s) ? s[code] : code
    key = method " " path
    if (node == "C" && path ~ /^\/assets\//) {
        n = split(path, parts, "/")
        printf "🟢 NODO 1 CLIENTE   entrega %s él mismo (archivo estático, no va al servidor)\n\n", parts[n]
        fflush(); next
    }
    if (node == "C") {
        printf "🟢 NODO 1 CLIENTE   (192.168.100.10) recibe del navegador:  %s\n", describe(method, path)
        printf "        │  lo reenvía por HTTP al servidor\n        ▼\n"
        if (key in pend) { printf "%s\n", pend[key]; delete pend[key] } else wait[key] = 1
        fflush(); next
    }
    line = sprintf("🔵 NODO 2 SERVIDOR  (192.168.100.20) procesa %s  · pedido desde %s (cliente) · responde %s\n", describe(method, path), ip, st)
    if (key in wait) { printf "%s\n", line; delete wait[key] } else pend[key] = line
    fflush()
}
