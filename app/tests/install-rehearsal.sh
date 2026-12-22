#!/usr/bin/env bash
# Clean hosting package install rehearsal on the dev server. Usage: bash app/tests/install-rehearsal.sh /tmp/EmWeBe-hosting.zip
# Private socket-only MySQL, PHP built-in server on loopback, everything removed on exit.
set -euo pipefail
umask 077
zip=$1
work=$(mktemp -d /tmp/emwebe-host.XXXXXXXXXX)
cleanup() {
    [[ -n ${web:-} ]] && kill "$web" 2>/dev/null || true
    if [[ -n ${pid:-} ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    [[ "$work" == /tmp/emwebe-host.?????????? ]] && rm -rf -- "$work"
    rm -f -- "$zip"
}
trap cleanup EXIT
sock="$work/mysql.sock"
mkdir "$work/data" "$work/site"
mysqld --no-defaults --initialize-insecure --datadir="$work/data" --log-error="$work/mysql.log"
mysqld --no-defaults --datadir="$work/data" --socket="$sock" --pid-file="$work/mysql.pid" \
    --skip-networking --mysqlx=OFF --log-error="$work/mysql.log" &
pid=$!
sql=(--no-defaults --protocol=socket --socket="$sock" -u root)
for i in {1..60}; do mysqladmin "${sql[@]}" ping >/dev/null 2>&1 && break; sleep 1; done
mysql "${sql[@]}" -e 'CREATE DATABASE fresh'
cd "$work/site"
unzip -q "$zip"
env=emwebe/.env
port=$((20000 + RANDOM % 20000))
# Local-only deviations: socket DB, in-memory mail, HTTP loopback cookie.
sed -i -e "s#^APP_URL=.*#APP_URL=http://127.0.0.1:$port#" -e 's#^DB_DATABASE=.*#DB_DATABASE=fresh#' \
    -e 's#^DB_USERNAME=.*#DB_USERNAME=root#' -e 's#^DB_PASSWORD=.*#DB_PASSWORD=#' \
    -e 's#^MAIL_MAILER=.*#MAIL_MAILER=array#' -e 's#^SESSION_SECURE_COOKIE=.*#SESSION_SECURE_COOKIE=false#' "$env"
echo "DB_SOCKET=$sock" >> "$env"
# The package ships English only; turn on every language to check that the dictionaries are packaged.
sed -i 's#^EMWEBE_LANGUAGES=.*#EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el#' "$env"
token=$(sed -n 's/^SETUP_TOKEN=//p' "$env")
cron=$(sed -n 's/^CRON_TOKEN=//p' "$env")
cat > "$work/router.php" <<'PHP'
<?php
$file = __DIR__.'/site/public_html'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_URI'] !== '/' && is_file($file)) return false;
require __DIR__.'/site/public_html/index.php';
PHP
php -S 127.0.0.1:$port -t public_html "$work/router.php" >"$work/web.log" 2>&1 &
web=$!
sleep 1
url=http://127.0.0.1:$port
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
pass=$(openssl rand -hex 16)
start=$(date +%s%3N)
echo "GET /install            $(code $url/install)"
echo "POST wrong key          $(code -X POST $url/install --data-urlencode token=wrong -d name=x -d email=x@emwebe.test -d password=xxxxxxxxxxxx -d password_confirmation=xxxxxxxxxxxx)"
echo "POST valid              $(code -X POST $url/install --data-urlencode "token=$token" -d 'name=First admin' -d email=first-admin@emwebe.test -d "password=$pass" -d "password_confirmation=$pass")"
echo "Install duration        $(($(date +%s%3N) - start)) ms"
echo "GET /install again      $(code $url/install)"
for path in / /login /up /site-information /assets/paper.js /portal.css /emwebe_logo.png /assets/emwebe_logo_.png /.env /../emwebe/.env /storage/x; do
    printf 'GET %-20s %s\n' "$path" "$(code $url$path)"
done
for lang in tr lv pl sk el; do
    printf 'GET /%s  %s  html lang=%s  portal sign-in=%s\n' "$lang" "$(code $url/$lang)" "$(curl -s $url/$lang | grep -o '<html lang="[a-z]*"' | head -1)" "$(curl -s "$url/login?lang=$lang" | grep -o '<html lang="[a-z]*"' | head -1)"
done
echo "Greek sign-in button      $(curl -s "$url/login?lang=el" | grep -c 'Σύνδεση' || true)"
echo "Greek visitor dictionary  $(curl -s $url/el | grep -c 'Αρχική' || true)"
q() { mysql "${sql[@]}" fresh -Nse "$1"; }
echo "migrations=$(q 'SELECT COUNT(*) FROM migrations') countries=$(q 'SELECT COUNT(*) FROM countries') schools=$(q 'SELECT COUNT(*) FROM schools')"
echo "users=$(q 'SELECT COUNT(*) FROM users') admins=$(q 'SELECT COUNT(*) FROM users WHERE admin=1') memberships=$(q 'SELECT COUNT(*) FROM memberships')"
echo "posts=$(q 'SELECT COUNT(*) FROM posts') revisions=$(q 'SELECT COUNT(*) FROM revisions') media=$(q 'SELECT COUNT(*) FROM media') maintenance_tasks=$(q 'SELECT COUNT(*) FROM maintenance_tasks')"
echo "private files=$(find emwebe/storage/app/private -type f | wc -l)"
echo "GET /cron/wrong-key      $(code $url/cron/0000000000000000000000000000000000000000000000000000000000000000)"
echo "GET /cron/<key>          $(code $url/cron/$cron)"
sleep 2
echo "cron reports=$(ls emwebe/storage/app/private/reports 2>/dev/null | tr '\n' ' ')"
jar="$work/jar"
curl -s -c "$jar" -b "$jar" -o /dev/null $url/login
csrf=$(curl -s -c "$jar" -b "$jar" $url/login | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
signin() {
    curl -s -c "$jar" -b "$jar" -o /dev/null $url/login
    csrf=$(curl -s -c "$jar" -b "$jar" $url/login | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
    curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$jar" -b "$jar" -X POST -H "Referer: $url/login" $url/login -d "_token=$csrf" -d email=first-admin@emwebe.test --data-urlencode "password=$pass" | sed "s#$url##"
}
echo "Admin sign-in, sender unset   $(signin)"
echo "  message shown: $(curl -s -c "$jar" -b "$jar" $url/login | grep -c 'We could not email your sign-in code' || true)"
sed -i 's#^MAIL_FROM_ADDRESS=.*#MAIL_FROM_ADDRESS=noreply@emwebe.test#' "$env"
rm -f "$jar"
echo "Admin sign-in, sender set     $(signin)"
grep -iE 'error|exception' emwebe/storage/logs/*.log 2>/dev/null | head -3 || true
