#!/usr/bin/env bash
# Run from the dev repository root. Uses synthetic data in a private, socket-only MySQL instance.
set -euo pipefail
umask 077
repo=$(git rev-parse --show-toplevel)
work=$(mktemp -d /tmp/emwebe-pilot.XXXXXXXXXX)
cleanup() {
    if [[ -n ${pid:-} ]]; then
        kill "$pid" 2>/dev/null || true
        wait "$pid" || true
    fi
    [[ "$work" == /tmp/emwebe-pilot.?????????? ]] && rm -rf -- "$work"
}
trap cleanup EXIT
export DB_SOCKET="$work/mysql.sock" DB_USERNAME=root DB_PASSWORD='' DB_DATABASE=pilot DB_CONNECTION=mysql DB_URL=''
export APP_ENV=local SESSION_DRIVER=array CACHE_STORE=array MAIL_MAILER=array QUEUE_CONNECTION=sync
export APP_KEY="base64:$(openssl rand -base64 32)"
mkdir "$work/data"
mysqld --no-defaults --initialize-insecure --datadir="$work/data" --log-error="$work/mysql.log"
mysqld --no-defaults --datadir="$work/data" --socket="$DB_SOCKET" --pid-file="$work/mysql.pid" \
    --skip-networking --mysqlx=OFF --log-error="$work/mysql.log" &
pid=$!
sql=(--no-defaults --protocol=socket --socket="$DB_SOCKET" -u root)
for i in {1..60}; do
    if mysqladmin "${sql[@]}" ping >/dev/null 2>&1; then break; fi
    sleep 1
done
mysql "${sql[@]}" -e 'CREATE DATABASE pilot; CREATE DATABASE restored;'
release() {
    mkdir "$work/$1"
    git -C "$repo" archive "$2" app assets | tar -x -C "$work/$1"
    cd "$work/$1/app"
    cp -a "$repo/app/vendor" .
    test ! -e .env
}
release source "${1:-HEAD}"
php artisan migrate --seed --no-interaction --quiet
mysql "${sql[@]}" pilot <<'SQL'
INSERT INTO users (id,name,email,password)
 SELECT id,'Pilot',CONCAT(id,'@emwebe.test'),'disabled' FROM schools;
INSERT INTO memberships (school_id,user_id) SELECT id,id FROM schools;
INSERT INTO users (name,email,password,admin) VALUES ('Review','review@emwebe.test','disabled',1);
SQL
php tests/seed-demo.php
slug=$(mysql "${sql[@]}" pilot -Nse "SELECT slug FROM posts WHERE kind='guidebook' ORDER BY id LIMIT 1")
test -n "$slug"
mysqldump "${sql[@]}" --single-transaction --no-tablespaces pilot > "$work/db.sql"
tar -cf "$work/files.tar" storage/app/private
find storage/app/private -type f -exec sha256sum {} + > "$work/checks"
start=$(date +%s%3N)
release target "${2:-be173e0}"
export DB_DATABASE=restored
mysql "${sql[@]}" restored < "$work/db.sql"
tar -xf "$work/files.tar"
sha256sum --check --quiet "$work/checks"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (["/resources/guidebook/".$argv[1], "/published-media/1", "/published-media/1/thumb"] as $url) {
    $response = $kernel->handle(Illuminate\Http\Request::create($url));
    echo "$url ".$response->getStatusCode().PHP_EOL;
    if ($response->getStatusCode() !== 200) exit(1);
}
if (Illuminate\Support\Facades\DB::table("posts")->count() !== 20) exit(1);
foreach (Illuminate\Support\Facades\DB::table("media")->get() as $item) {
    foreach ([$item->path, $item->thumb] as $path) {
        if (!$path || !is_file(storage_path("app/private/".$path))) exit(1);
    }
}
echo "Verified 20 posts and all media references".PHP_EOL;
' "$slug"
echo "Restore and verification: $(($(date +%s%3N) - start)) ms"
