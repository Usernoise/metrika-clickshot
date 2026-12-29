#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
for source in lib.php consent.php leads.php metrika.php telegram.php config.php installation.php bin/*.php public/*.php public/api/*.php tests/*.php; do
  php -l "$source" >/dev/null
done
node --check public/counter.js
node --check public/leads.js
node --check public/leads-admin.js
node --check public/leads-table.js
node tests/yandex_queue_test.mjs
node --check public/slide-cookie.js
node --check public/admin-theme-neu.js
node -e 'const fs=require("fs"),vm=require("vm");for(const file of ["public/index.php","public/leads.php"])for(const m of fs.readFileSync(file,"utf8").matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g))if(!m[1].includes("<?="))new vm.Script(m[1]);'
php tests/dashboard_tabs_test.php
php tests/source_filter_contract_test.php
php tests/theme_contract_test.php
php tests/installation_test.php
node tests/migration_test.mjs
node tests/audit_repro.mjs
node tests/new_features_test.mjs

node tests/consent_test.mjs
node tests/leads_test.mjs
