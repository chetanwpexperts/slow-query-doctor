#!/usr/bin/env bash
# Run only from the existing production Git checkout, after review and merge.
set -euo pipefail
cd /cdata/sqldoctor
test "$(git rev-parse --show-toplevel)" = "$PWD"
test -z "$(git status --porcelain)"
test -s app/.env
test -f app/vendor/autoload.php
test -S /run/mysqld/mysqld.sock
previous=$(git rev-parse --git-path doctor-previous)
compose() { docker compose -p sqldoctor -f compose.yaml "$@"; }
compose config --quiet

case "${1:-}" in
  deploy)
    target=$(git rev-parse 'origin/main^{commit}')
    git merge-base --is-ancestor HEAD "$target"
    git diff --quiet "${2:?supply reviewed release commit}" "$target" -- app compose.yaml deploy Dockerfile
    if [ "$target" = "$(git rev-parse HEAD)" ]; then
      echo 'Already at target. Keeping rollback point.'
      exit 0
    fi
    ;;
  rollback)
    target=$(git rev-parse "$(cat "$previous")^{commit}")
    git merge-base --is-ancestor "$target" HEAD
    ;;
  *) exit 2 ;;
esac

# This runbook covers only code and asset changes on the existing stack.
git diff --exit-code --quiet HEAD "$target" -- compose.yaml deploy Dockerfile app/composer.json app/composer.lock app/database
snapshot() {
  compose exec -T php php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $db = Illuminate\Support\Facades\DB::connection("doctor");
    $index = collect($db->select("SHOW INDEX FROM orders"))
        ->where("Key_name", "idx_orders_customer_status_date")->sortBy("Seq_in_index");
    if ($index->pluck("Column_name")->all() !== ["customer_id","status","order_date"]
        || $index->pluck("Visible")->all() !== ["NO","NO","NO"]) exit(1);
    foreach (["orders","customers","products"] as $table) echo $db->table($table)->count(), "\n";
  '
}
if [ "$1" = deploy ]; then
  before=$(snapshot)
  test -n "$before"
  printf '%s\n' "$before" > "$previous.counts"
  git rev-parse HEAD > "$previous"
else
  before=$(cat "$previous.counts")
fi
git switch --detach "$target"
compose exec -T php php artisan config:clear
compose exec -T php php artisan view:clear
compose restart php
curl --retry 10 --retry-all-errors -fsS http://127.0.0.1:8105/ -o /dev/null
for asset in doctor.css doctor.js; do
  if [ -f "app/public/$asset" ]; then
    curl -fsS "http://127.0.0.1:8105/$asset" | cmp - "app/public/$asset"
  fi
done
after=$(snapshot)
test "$before" = "$after"
git rev-parse HEAD
