#!/usr/bin/env bash
set -u

BASE="${BASE:-http://localhost:8000/api/v1}"

curl -sS "$BASE/commandes" > /tmp/v1_liste.json
curl -sS "$BASE/commandes/1" > /tmp/v1_une.json
curl -sS -o /tmp/v1_404.json -w '%{http_code}' "$BASE/commandes/999999" > /tmp/v1_404.status
curl -sS -X POST "$BASE/commandes" \
  -H 'Content-Type: application/json' \
  -d '{"id_client":1,"montant_total":15000,"id_statut":1}' > /tmp/v1_creation.json
curl -sS -X POST "$BASE/commandes" \
  -H 'Content-Type: application/json' \
  -d 'not-json' > /tmp/v1_validation.json
curl -sS -X DELETE "$BASE/commandes/999999" > /tmp/v1_suppression.json

printf '%s\n' 'Réponses V1 enregistrées dans /tmp/v1_*.json'
