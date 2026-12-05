#!/usr/bin/env bash
# Uji end to end Backend 1 lewat server HTTP nyata (curl). Melengkapi PHPUnit pada hal yang
# tidak bisa diuji di mode testing: CSRF, cookie session, logout, dan regenerasi session id.
#
# Pemakaian (server harus jalan, database sudah migrate + seed):
#   php spark serve                        # terminal 1
#   BASE_URL=http://localhost:8080 ADMIN_PASSWORD='GantiPasswordIni!2026' bash tests/e2e/smoke.sh
#
# PERHATIAN: skrip ini membuat data uji (kategori "E2E ...", akun e2e-*@majujaya.test) dan
# memicu pembatas login. Jalankan di database development, bukan produksi.
set -u

BASE="${BASE_URL:-http://localhost:8080}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@majujaya.test}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:?isi ADMIN_PASSWORD (nilai seed.adminPassword di .env)}"
STAFF_EMAIL="${STAFF_EMAIL:-staff@majujaya.test}"

TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
JAR="$TMP/jar.txt"; BODY="$TMP/body.json"
pass=0; fail=0; CODE=0

# req METHOD PATH [curl args...] : simpan kode HTTP di $CODE dan isi respons di $BODY
req() {
  local method="$1" path="$2"; shift 2
  CODE=$(curl -s -o "$BODY" -w '%{http_code}' -X "$method" -b "$JAR" -c "$JAR" \
    -H 'Accept: application/json' "$@" "$BASE$path")
}
post() { req POST "$1" -H "X-CSRF-TOKEN: $TOKEN" "${@:2}"; }
expect() { # deskripsi kode_diharapkan
  if [ "$CODE" = "$2" ]; then pass=$((pass+1)); echo "[OK]   $1 ($CODE)"
  else fail=$((fail+1)); echo "[FAIL] $1 (diharapkan $2, dapat $CODE) $(head -c 200 "$BODY")"; fi
}
contains() { # deskripsi teks
  if grep -q -- "$2" "$BODY"; then pass=$((pass+1)); echo "[OK]   $1"
  else fail=$((fail+1)); echo "[FAIL] $1 (tidak memuat: $2)"; fi
}
cookie_value() { awk -v n="$1" '$6==n {print $7}' "$JAR" | tail -1; }
reset_session() { rm -f "$JAR"; req GET /csrf; TOKEN=$(grep -o '"token": *"[^"]*"' "$BODY" | sed 's/.*"\([^"]*\)"$/\1/'); }
login() { post /login --data-urlencode "email=$1" --data-urlencode "password=$2"; }

echo "== CSRF"
reset_session
expect "GET /csrf memberi token" 200
[ -n "$TOKEN" ] && { pass=$((pass+1)); echo "[OK]   token tidak kosong"; } || { fail=$((fail+1)); echo "[FAIL] token kosong"; }
req POST /login --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASSWORD"
expect "POST /login tanpa token CSRF ditolak" 403
req POST /login -H "X-CSRF-TOKEN: salah-token" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASSWORD"
expect "POST /login dengan token CSRF salah ditolak" 403

echo "== Tamu"
reset_session
req GET /items;  expect "GET /items tanpa login" 401
req GET /users;  expect "GET /users tanpa login" 401
post /categories --data-urlencode "name=E2E Tamu"; expect "POST /categories tanpa login" 401

echo "== Login Admin dan regenerasi session"
reset_session
req GET /me; expect "GET /me tamu" 401
BEFORE="$(cookie_value ci_session)"
login "$ADMIN_EMAIL" "salah-total"; expect "login password salah" 401
login "$ADMIN_EMAIL" "$ADMIN_PASSWORD"; expect "login admin benar" 200
contains "respons login memuat role admin" '"role": *"admin"'
if grep -q '"password"' "$BODY"; then fail=$((fail+1)); echo "[FAIL] respons login membocorkan password"; else pass=$((pass+1)); echo "[OK]   respons login tanpa password"; fi
AFTER="$(cookie_value ci_session)"
[ -n "$AFTER" ] && [ "$BEFORE" != "$AFTER" ] && { pass=$((pass+1)); echo "[OK]   session id berganti setelah login"; } || { fail=$((fail+1)); echo "[FAIL] session id tidak berganti (fixation)"; }
req GET /me; expect "GET /me setelah login" 200

echo "== Akses Admin"
req GET /users; expect "GET /users" 200
req GET /categories; expect "GET /categories" 200
req GET /suppliers; expect "GET /suppliers" 200
req GET /items; expect "GET /items (rute Backend 2)" 200
post /categories --data-urlencode "name=E2E Kategori" --data-urlencode "description=uji"; expect "POST /categories" 201
CAT_ID=$(grep -o '"id": *"\?[0-9]*' "$BODY" | head -1 | grep -o '[0-9]*$')
post /categories --data-urlencode "name=E2E Kategori"; expect "kategori duplikat ditolak" 422
post "/categories/$CAT_ID/update" --data-urlencode "name=E2E Kategori Baru"; expect "update kategori" 200
post "/categories/1/delete"; expect "hapus kategori yang dipakai barang" 409
post "/categories/$CAT_ID/delete"; expect "hapus kategori kosong" 200
post /suppliers --data-urlencode "name=E2E Supplier" --data-urlencode "phone=021-555-0101"; expect "POST /suppliers" 201
post /suppliers --data-urlencode "name=E2E Supplier" --data-urlencode "phone=abc"; expect "telepon tidak valid ditolak" 422

echo "== Logout"
post /logout; expect "POST /logout" 200
req GET /me; expect "GET /me setelah logout" 401
req GET /users; expect "GET /users setelah logout" 401

echo "== Register: role tidak bisa dinaikkan"
reset_session
RAND="$RANDOM$RANDOM"
post /register --data-urlencode "name=Uji E2E" --data-urlencode "email=e2e-$RAND@majujaya.test" \
  --data-urlencode "password=rahasia1234" --data-urlencode "role=admin"; expect "register dengan role=admin disuntikkan" 201
contains "role hasil register adalah staff" '"role": *"staff"'
login "e2e-$RAND@majujaya.test" "rahasia1234"; expect "login akun baru" 200
req GET /users; expect "akun baru tidak bisa membuka /users" 403
req GET /items; expect "akun baru bisa melihat /items" 200
req GET /categories/options; expect "akun baru bisa memuat dropdown kategori" 200
post /categories --data-urlencode "name=E2E Staff"; expect "staff tidak bisa membuat kategori" 403

echo "== Pembatas login (rate limit)"
reset_session
for i in 1 2 3 4 5; do login "pelaku-$RAND@majujaya.test" "salah$i"; done
login "pelaku-$RAND@majujaya.test" "salah6"; expect "percobaan ke-6 diblokir" 429

echo
echo "HASIL: $pass lulus, $fail gagal"
[ "$fail" -eq 0 ]
