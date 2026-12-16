#!/usr/bin/env bash
# Prueba de humo + controles de seguridad dinámicos (DAST básico) contra la app en ejecución.
# Uso: BASE_URL=http://127.0.0.1:8000 ./scripts/smoke-test.sh
# Requiere la base de datos creada con database/schema.sql (datos de ejemplo incluidos).

BASE="${BASE_URL:-http://127.0.0.1:8000}"
JAR="$(mktemp)"
FAIL=0
STAMP="$(date +%s)"

ok()   { echo "  ✅ $1"; }
bad()  { echo "  ❌ $1"; FAIL=$((FAIL + 1)); }
code() { curl -s -o /dev/null -w "%{http_code}" -b "$JAR" -c "$JAR" "$@"; }
redir() { curl -s -o /dev/null -w "%{redirect_url}" -b "$JAR" -c "$JAR" "$@"; }
url()  { echo "$BASE/index.php?controller=$1&action=$2$3"; }
token() { curl -s -b "$JAR" -c "$JAR" "$(url "$1" "$2" "$3")" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
expect_redirect() { # descripción, regex esperado, url redirigida
  if echo "$3" | grep -Eq "$2"; then ok "$1"; else bad "$1 (obtenido: $3)"; fi
}

echo "== Disponibilidad de módulos (HTTP 200) =="
for c in member class payment service locker routine diet access product; do
  s=$(code "$(url $c index)")
  [ "$s" = "200" ] && ok "módulo $c" || bad "módulo $c respondió $s"
done

echo "== Controles de seguridad =="
H=$(curl -sI "$(url service index)")
for h in "X-Content-Type-Options" "X-Frame-Options" "Content-Security-Policy" "Referrer-Policy"; do
  echo "$H" | grep -qi "^$h:" && ok "cabecera $h" || bad "falta cabecera $h"
done
s=$(code -X POST -d "name=x&price=1&duration_minutes=5&status=active" "$(url service store)")
[ "$s" = "403" ] && ok "POST sin token CSRF rechazado (403)" || bad "POST sin CSRF respondió $s"
s=$(code "$(url product delete '&id=1')")
[ "$s" = "405" ] && ok "borrado por GET rechazado (405)" || bad "borrado por GET respondió $s"
s=$(code "$(url member __construct)")
[ "$s" = "404" ] && ok "método mágico no invocable desde la URL (404)" || bad "__construct respondió $s"
T=$(token service create)
n=$(curl -s -b "$JAR" -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=<script>alert(1)</script>" -d "price=-1&duration_minutes=5&status=active" "$(url service store)" | grep -c "<script>alert")
[ "$n" = "0" ] && ok "XSS escapado en la respuesta" || bad "XSS reflejado sin escapar"
n=$(curl -s -b "$JAR" -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=' OR '1'='1 $STAMP" -d "price=1&duration_minutes=5&status=active" "$(url service store)" -o /dev/null -w "%{http_code}")
[ "$n" = "302" ] && ok "intento de inyección SQL tratado como texto" || bad "inyección SQL: respuesta $n"

echo "== Flujos de negocio por módulo =="
T=$(token service create)
r=$(redir -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=Servicio $STAMP" -d "price=10&duration_minutes=30&status=active" "$(url service store)")
expect_redirect "Servicios: crear" "success=created" "$r"

T=$(token locker create)
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "number=L${STAMP: -8}&location=Prueba&status=active" "$(url locker store)")
expect_redirect "Casilleros: crear" "success=created" "$r"
LID=$(curl -s -b "$JAR" "$(url locker index)" | grep -o "controller=locker&action=edit&id=[0-9]*" | tail -1 | sed 's/.*id=//')
T=$(token locker index)
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "id=$LID&member_id=3" "$(url locker assign)")
expect_redirect "Casilleros: asignar" "success=assigned" "$r"
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "id=$LID&member_id=2" "$(url locker assign)")
expect_redirect "Casilleros: no reasigna uno ocupado" "error=" "$r"
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "id=$LID" "$(url locker release)")
expect_redirect "Casilleros: liberar" "success=released" "$r"

T=$(token routine create)
r=$(redir -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=Rutina $STAMP" -d "goal=Fuerza&level=beginner&member_id=&description=" "$(url routine store)")
expect_redirect "Rutinas: crear" "controller=routine&action=show.*success=created" "$r"
RID=$(echo "$r" | sed 's/.*[?&]id=\([0-9]*\).*/\1/')
T=$(token routine show "&id=$RID")
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "routine_id=$RID&day_of_week=2&exercise_name=Sentadilla&sets=3&reps=12&rest_seconds=60&notes=" "$(url routine addExercise)")
expect_redirect "Rutinas: agregar ejercicio" "success=created" "$r"

T=$(token diet create)
r=$(redir -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=Dieta $STAMP" -d "member_id=1&start_date=2026-01-05&notes=" "$(url diet store)")
expect_redirect "Dieta: crear plan" "controller=diet&action=show.*success=created" "$r"
DID=$(echo "$r" | sed 's/.*[?&]id=\([0-9]*\).*/\1/')
T=$(token diet show "&id=$DID")
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "plan_id=$DID&day_of_week=3&meal_type=lunch&description=Pollo con arroz&calories=550" "$(url diet saveMeal)")
expect_redirect "Dieta: guardar comida semanal" "success=updated" "$r"

T=$(token access index)
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "member_id=2&method=manual" "$(url access checkIn)")
expect_redirect "Accesos: deniega miembro sin membresía vigente" "error=access_denied" "$r"
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "member_id=1&method=card" "$(url access checkIn)")
expect_redirect "Accesos: permite miembro con membresía vigente" "success=checked_in|error=already_inside" "$r"

T=$(token product create)
r=$(redir -X POST --data-urlencode "csrf_token=$T" --data-urlencode "name=Producto $STAMP" -d "category=Prueba&price=5&stock=2&min_stock=1&status=active&description=" "$(url product store)")
expect_redirect "Productos: crear" "success=created" "$r"
PID=$(curl -s -b "$JAR" "$(url product index)" | grep -o "controller=product&action=edit&id=[0-9]*" | sed 's/.*id=//' | sort -n | tail -1)
T=$(token product index)
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "id=$PID&delta=-99" "$(url product adjustStock)")
expect_redirect "Productos: no permite stock negativo" "error=insufficient_stock" "$r"
r=$(redir -X POST --data-urlencode "csrf_token=$T" -d "id=$PID&delta=5" "$(url product adjustStock)")
expect_redirect "Productos: ajustar stock" "success=stock_updated" "$r"

rm -f "$JAR"
echo ""
if [ "$FAIL" -eq 0 ]; then echo "Resultado: prueba de humo y controles de seguridad OK"; exit 0; fi
echo "Resultado: $FAIL verificación(es) fallaron"; exit 1
