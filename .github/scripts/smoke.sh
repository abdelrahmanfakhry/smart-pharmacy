#!/usr/bin/env bash
# Signs in as each role against the running app and requests every main page; fails on any 5xx.
set -euo pipefail
BASE="$1"
fail=0

check() { # jar url expected
  local code
  code=$(curl -s -o /dev/null -w "%{http_code}" -b "$1" -c "$1" "$BASE$2")
  if [[ "$code" != "$3" ]]; then echo "FAIL $2 -> $code (expected $3)"; fail=1; else echo "ok   $2 -> $code"; fi
}

check_follow() { # jar url expected-final-code (follows redirects, e.g. to Access Denied)
  local code
  code=$(curl -s -L -o /dev/null -w "%{http_code}" -b "$1" -c "$1" "$BASE$2")
  if [[ "$code" != "$3" ]]; then echo "FAIL $2 -> $code (expected $3 after redirects)"; fail=1; else echo "ok   $2 -> $code (after redirects)"; fi
}

login() { # jar path email
  local token
  token=$(curl -s -c "$1" -b "$1" "$BASE$2" | grep -o 'name="__RequestVerificationToken" type="hidden" value="[^"]*"' | head -1 | sed 's/.*value="//; s/"$//')
  curl -s -o /dev/null -c "$1" -b "$1" -X POST "$BASE$2" \
    --data-urlencode "Email=$3" --data-urlencode "Password=123456" --data-urlencode "__RequestVerificationToken=$token"
}

anon=$(mktemp); check "$anon" / 200; check "$anon" /Account/Login 200; check "$anon" /Account/PharmacyLogin 200; check "$anon" /Shop 302

c=$(mktemp); login "$c" /Account/Login demo@smartpharmacy.com
for u in /Shop /Shop/Products /Shop/Products/Details/5 /Shop/Cart /Shop/Orders /Shop/Orders/Invoice/500001 /Shop/Pharmacies \
         /Shop/Pharmacies/Store/p101 "/Shop/Tools/Substitutes?q=paracetamol" /Shop/Tools/Predictor /Shop/Profile; do check "$c" "$u" 200; done
check "$c" /Shop/Orders/Invoice/500002 404
check_follow "$c" /Admin 403
check_follow "$c" /Pharmacy 403

p=$(mktemp); login "$p" /Account/PharmacyLogin pharmacy@smartpharmacy.com
for u in /Pharmacy /Pharmacy/Inventory "/Pharmacy/Inventory?view=grid" /Pharmacy/Inventory/Create /Pharmacy/Inventory/Edit/5 \
         /Pharmacy/Inventory/History /Pharmacy/Orders /Pharmacy/Reports/Sales /Pharmacy/Reports/SalesCsv /Pharmacy/Reports/Inventory \
         "/Pharmacy/Reports/Inventory?expiring=true" /Pharmacy/Profile; do check "$p" "$u" 200; done
check "$p" /Pharmacy/Inventory/Edit/9 404   # another pharmacy's product
check_follow "$p" /Admin 403

a=$(mktemp); login "$a" /Account/PharmacyLogin admin@smartpharmacy.com
for u in /Admin /Admin/Pharmacies /Admin/Pharmacies/Create /Admin/Customers /Admin/Products /Admin/Products/History \
         /Admin/Categories /Admin/Orders /Admin/Reports/Sales /Admin/Reports/Inventory /Admin/Reports/SalesCsv; do check "$a" "$u" 200; done

exit $fail
