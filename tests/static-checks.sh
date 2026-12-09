#!/usr/bin/env bash
set -euo pipefail

fail() { echo "FAIL: $*" >&2; exit 1; }
root="$(cd "$(dirname "$0")/.." && pwd)"
cd "$root"

for required in index.html login.php setup.php includes/bootstrap.php data/.htaccess .gitignore SECURITY.md tools/preflight.php; do
  [[ -f "$required" ]] || fail "required file missing: $required"
done

grep -q '^/config\.php$' .gitignore || fail 'config.php is not ignored'
grep -q '^/\.env$' .gitignore || fail '.env is not ignored'
grep -q '^/data/\*\.sqlite$' .gitignore || fail 'SQLite database is not ignored'
grep -q 'Require all denied' data/.htaccess || fail 'data directory access protection is missing'
grep -q "github.ref == 'refs/heads/main'" .github/workflows/deploy-ftps.yml || fail 'production deployment is not restricted to main'
grep -q 'dangerous-clean-slate: false' .github/workflows/deploy-ftps.yml || fail 'deployment clean-slate safety setting is missing'
grep -q '\*\*/setup.php' .github/workflows/deploy-ftps.yml || fail 'setup.php is not excluded from automatic deployment'
grep -q '\*\*/data/\*\.sqlite\*' .github/workflows/deploy-ftps.yml || fail 'SQLite files are not excluded from deployment'
if grep -Fq '**/data/**' .github/workflows/deploy-ftps.yml; then fail 'data protection files would also be excluded from deployment'; fi

if git ls-files 2>/dev/null | grep -E '(^|/)(config\.php|\.env|.*\.(sqlite|sqlite3|db)(-wal|-shm)?)$'; then
  fail 'private configuration or database file is tracked'
fi

if grep -RIlE '(AKIA[0-9A-Z]{16}|-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----)' \
  --include='*.php' --include='*.yml' --include='*.yaml' --include='*.json' .; then
  fail 'possible credential/private-key material found; inspect the reported files'
fi

echo 'Static repository checks passed.'

# V14 staff permission separation checks
for f in staff_login.php staff_change_password.php staff_dashboard.php staff_logout.php staff_accounts.php; do
  test -s "$f" || { echo "Missing staff module: $f"; exit 1; }
done
grep -q "WHERE id=? AND assigned_to=?" staff_dashboard.php || { echo "Staff ownership check missing"; exit 1; }
grep -q "must_change_password" includes/bootstrap.php || { echo "Staff password migration missing"; exit 1; }
# V15 operations reporting artifacts must exist and remain admin-gated.
test -f operations_report.php
test -f operations_export.php
grep -q "require_admin" operations_report.php
grep -q "require_admin" operations_export.php
grep -q "operations_report.php" admin.php
echo "V15 operations-report checks passed."
