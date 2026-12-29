#!/usr/bin/env bash
# Memperbarui server HP (Termux) dari GitHub: backup, ambil kode, jalankan SQL, restart PM2.
# Folder sessions/, file .env, dan gambar unggahan tidak disentuh. Aman dijalankan berulang.
set -Eeuo pipefail

SERVER="$HOME/server"
WEB="$SERVER/wa-dashboard"
ENGINE="$SERVER/whatsapp"
GITHUB="https://github.com/mnurkholiq"
DB="whatsapp"
SERVICES=(wa-engine wa-web wa-worker)
BACKUP="$HOME/backup-wa/$(date +%Y%m%d-%H%M%S)"
STOPPED=0

info() { printf '\n==> %s\n' "$*"; }
stop_here() { printf '\nBERHENTI: %s\n' "$*" >&2; exit 1; }

on_error() {
    printf '\nGAGAL di baris %s. Kirim foto layar ini.\n' "$1" >&2
    if [ "$STOPPED" = 1 ]; then
        echo "Menyalakan kembali layanan. Backup ada di: $BACKUP" >&2
        pm2 restart "${SERVICES[@]}" >/dev/null || true
    fi
}
trap 'on_error $LINENO' ERR

fetch_repo() { # folder nama-repo branch
    cd "$1"
    git remote get-url origin >/dev/null 2>&1 || git remote add origin "$GITHUB/$2.git"
    git fetch -q origin "$3"
}

db_config() { sed -n '/mysql.createPool/,/});/p' | tr -d '\r[:space:]'; }

is_ancestor() { git merge-base --is-ancestor HEAD "origin/$1" 2>/dev/null; }

apply_repo() { # folder branch
    cd "$1"
    if is_ancestor "$2"; then
        git merge -q --ff-only "origin/$2"
    else
        # Pemasangan pertama: riwayat GitHub berbeda. Reset ini hanya mengganti catatan git,
        # lalu checkout menulis file proyek. File yang tidak ada di GitHub dibiarkan.
        git reset -q "origin/$2"
        git checkout -q -- .
    fi
    git branch -q --set-upstream-to="origin/$2"
}

wait_http() { # url kode-yang-diharapkan
    local code=""
    for _ in $(seq 20); do
        code=$(curl -s -o /dev/null -m 5 -w '%{http_code}' "$1" || true)
        [ "$code" = "$2" ] && return 0
        sleep 1
    done
    return 1
}

info "Memeriksa kebutuhan"
for cmd in git php node npm pm2 curl tar mariadb mariadb-dump mariadb-admin; do
    command -v "$cmd" >/dev/null || stop_here "Perintah '$cmd' tidak ditemukan."
done
[ -d "$WEB/.git" ] && [ -d "$ENGINE/.git" ] || stop_here "Folder proyek di $SERVER tidak lengkap."
mariadb-admin -u root ping >/dev/null 2>&1 || stop_here "MariaDB belum menyala. Jalankan start-wa dulu."
for name in "${SERVICES[@]}"; do
    pm2 describe "$name" >/dev/null 2>&1 || stop_here "Layanan PM2 '$name' tidak ada."
done

info "Mengambil kode terbaru dari GitHub"
fetch_repo "$WEB" wa-dashboard main
fetch_repo "$ENGINE" whatsapp master

# Jangan menimpa kode yang diubah langsung di HP
cd "$WEB"
[ -z "$(git status --porcelain --untracked-files=no)" ] || stop_here "Ada kode wa-dashboard yang diubah langsung di HP."
cd "$ENGINE"
if is_ancestor master && [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    stop_here "Ada kode whatsapp yang diubah langsung di HP."
fi
[ "$(db_config < server.js)" = "$(git show origin/master:server.js | db_config)" ] \
    || stop_here "Pengaturan database di server.js HP berbeda dengan GitHub."

info "Menghentikan layanan dan membuat backup"
STOPPED=1
pm2 stop "${SERVICES[@]}" >/dev/null
mkdir -p "$BACKUP"
chmod 700 "$HOME/backup-wa"
mariadb-dump -u root "$DB" > "$BACKUP/database.sql"
tar -czf "$BACKUP/kode.tgz" --exclude=node_modules --exclude=vendor -C "$SERVER" wa-dashboard whatsapp
echo "Backup: $BACKUP ($(du -sh "$BACKUP" | cut -f1))"

info "Memasang kode baru"
composer_before=$(cksum < "$WEB/composer.lock")
npm_before=$(cksum < "$ENGINE/package-lock.json")
apply_repo "$WEB" main
apply_repo "$ENGINE" master

if [ "$composer_before" != "$(cksum < "$WEB/composer.lock")" ]; then
    cd "$WEB" && composer install --no-interaction
fi
if [ "$npm_before" != "$(cksum < "$ENGINE/package-lock.json")" ]; then
    cd "$ENGINE" && npm install --no-audit --no-fund
fi

info "Memperbarui database"
for file in "$WEB"/database/sql/*.sql; do
    echo "- $(basename "$file")"
    mariadb -u root "$DB" < "$file"
done

info "Menyalakan layanan"
cd "$WEB"
php artisan optimize:clear >/dev/null
pm2 restart "${SERVICES[@]}" >/dev/null
STOPPED=0

wait_http http://127.0.0.1:8000/login 200 || stop_here "Dashboard belum merespons. Cek: pm2 logs wa-web --lines 20 --nostream"
wait_http http://127.0.0.1:3000/api/session/qr/cek 404 || stop_here "Engine belum merespons. Cek: pm2 logs wa-engine --lines 20 --nostream"

# Pintasan untuk update berikutnya: cukup ketik update-wa
if [ -n "${PREFIX:-}" ] && [ -d "$PREFIX/bin" ]; then
    printf '#!%s/bin/bash\nexec bash "%s/scripts/update-hp.sh"\n' "$PREFIX" "$WEB" > "$PREFIX/bin/update-wa"
    chmod +x "$PREFIX/bin/update-wa"
fi

info "SELESAI"
echo "wa-dashboard: $(git -C "$WEB" log -1 --format='%h %s')"
echo "whatsapp    : $(git -C "$ENGINE" log -1 --format='%h %s')"
echo "Sesi WhatsApp: $(find "$ENGINE/sessions" -mindepth 1 -maxdepth 1 -type d 2>/dev/null | wc -l) folder"
