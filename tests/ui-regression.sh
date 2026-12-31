#!/usr/bin/env bash
# Runs UiRegressionGuardTest against its own database (testing_ui): empty copies of the dev tables + a few made-up rows.
# Not the shared "testing" database: other tests wipe that one. Rebuilt on every run; the dev database is only read.
# Usage: bash tests/ui-regression.sh
set -euo pipefail
cd "$(dirname "$0")/.."
export WWWUSER="${WWWUSER:-}" WWWGROUP="${WWWGROUP:-}"

# shortcut: structure is copied from the dev database, switch to `artisan migrate` once migrations run on an empty database
docker compose exec -T mysql bash -c '
set -euo pipefail
export MYSQL_PWD="$MYSQL_PASSWORD"
mysql -u"$MYSQL_USER" -e "DROP DATABASE IF EXISTS testing_ui; CREATE DATABASE testing_ui"
mysqldump -u"$MYSQL_USER" --no-data --no-tablespaces --skip-triggers "$MYSQL_DATABASE" | mysql -u"$MYSQL_USER" testing_ui
mysql -u"$MYSQL_USER" --default-character-set=utf8mb4 testing_ui
' <<'SQL'
INSERT INTO roles (id, name, display_name, guard_name) VALUES
  (1, 'super-admin', 'super-admin', 'web'), (2, 'reseller', 'reseller', 'web'), (3, 'admin', 'admin', 'web');
INSERT INTO users (id, name, email, password) VALUES
  (1, 'Super admin', 'super@example.test', 'x'), (2, 'Reseller', 'reseller@example.test', 'x');
INSERT INTO resellers (id, user_id, company_name) VALUES (1, 2, 'Test reseller'), (2, 1, 'Admin reseller');
INSERT INTO tenants (id, reseller_id, subdomain, name) VALUES (1, 1, 'test', 'Test tenant');
INSERT INTO users (id, name, email, password, tenant_id) VALUES (3, 'Tenant owner', 'owner@example.test', 'x', 1);
INSERT INTO reseller_sub_accounts (id, reseller_id, tenant_id, user_id, name, email, mobile, status) VALUES
  (1, 1, 1, 3, 'Test sub-account', 'subtest@crm.local', '09120000000', 'active');
UPDATE tenants SET sub_account_id = 1;
INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES
  (1, 'App\\Models\\User', 1), (2, 'App\\Models\\User', 2), (3, 'App\\Models\\User', 3);
SQL

app() {
  docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=testing_ui -e CACHE_DRIVER=array \
    -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync laravel.test php artisan "$@" </dev/null
}

# The tests write rows, so never start them on another database (a cached config ignores the variables above).
db="$(app tinker --execute='echo DB::connection()->getDatabaseName();')"
if [ "$db" != testing_ui ]; then
  echo "Stopped: the app is connected to '$db', not testing_ui. Run 'php artisan config:clear' and try again." >&2
  exit 1
fi

app test Modules/ResellerHub/Tests/Unit/UiRegressionGuardTest.php
