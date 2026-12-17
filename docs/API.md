# API de gestion des commandes

Base URL : `http://localhost:8000`

Les réponses sont en JSON. La V1 est conservée pour les anciens clients et la V2 contient le nouveau format de réponse.

## Routes V1

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste toutes les commandes | 200 |
| GET | `/api/v1/commandes/{id}` | Récupère une commande | 200, 404 |
| POST | `/api/v1/commandes` | Crée une commande | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modifie une commande | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Supprime une commande | 204, 404 |

### Exemples V1

```bash
curl -s http://localhost:8000/api/v1/commandes
```

```json
[{"id":11,"client":"AndryClinet Clinet","montant":15000,"statut":"EN_ATTENTE","date_commande":"2026-12-17 19:19:12"},{"id":10,"client":"AndryClinet Clinet","montant":15000,"statut":"EN_ATTENTE","date_commande":"2026-12-17 19:06:17"},{"id":9,"client":"AndryClinet Clinet","montant":50000,"statut":"EN_ATTENTE","date_commande":"2026-12-16 20:37:01"},{"id":8,"client":"AndryClinet Clinet","montant":50000,"statut":"EN_ATTENTE","date_commande":"2026-12-16 20:32:57"},{"id":7,"client":"AndryClinet Clinet","montant":50000,"statut":"EN_ATTENTE","date_commande":"2026-12-15 08:03:49"},{"id":5,"client":"AndryClinet Clinet","montant":150000,"statut":"PRETE","date_commande":"2026-12-08 17:59:17"},{"id":4,"client":"AndryClinet Clinet","montant":100000,"statut":"EN_ATTENTE","date_commande":"2026-12-08 17:28:14"},{"id":3,"client":"AndryClinet Clinet","montant":90000,"statut":"PRETE","date_commande":"2026-12-08 17:09:44"},{"id":2,"client":"AndryClinet Clinet","montant":25000,"statut":"EN_ATTENTE","date_commande":"2026-12-08 16:47:45"}]
```

```bash
curl -s http://localhost:8000/api/v1/commandes/11
```

```json
{"id":11,"client":"AndryClinet Clinet","montant":15000,"statut":"EN_ATTENTE","date_commande":"2026-12-17 19:19:12"}
```

```bash
curl -s -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_client":1,"id_statut":1,"montant_total":15000}'
```

```json
{"id":12}
```

```bash
curl -s -X PUT http://localhost:8000/api/v1/commandes/11 \
  -H 'Content-Type: application/json' \
  -d '{"montant_total":18000}'
```

```json
{"message":"Commande modifiée avec succès"}
```

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/11
```

```text
HTTP/1.1 204 No Content
```

## Routes V2

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v2/commandes?page=1&limite=10&statut=EN_ATTENTE` | Liste paginée et filtrée | 200 |
| GET | `/api/v2/commandes/{id}` | Récupère une commande au format V2 | 200, 404 |
| POST | `/api/v2/commandes` | Crée une commande et renvoie la ressource | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Modifie une commande | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Supprime une commande | 200, 404 |

### Exemples V2

```bash
curl -s 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=EN_ATTENTE'
```

```json
{"data":[{"id":11,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"},{"id":10,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"}],"meta":{"page":1,"limite":5,"total":7}}
```

```bash
curl -s http://localhost:8000/api/v2/commandes/11
```

```json
{"id":11,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"}
```

```bash
curl -s -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_client":1,"id_statut":1,"montant_total":15000}'
```

```json
{"id":12,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"}
```

```bash
curl -s -X PUT http://localhost:8000/api/v2/commandes/11 \
  -H 'Content-Type: application/json' \
  -d '{"montant_total":18000}'
```

```json
{"id":11,"client":"AndryClinet Clinet","montant":{"valeur":18000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"}
```

```bash
curl -s -X DELETE http://localhost:8000/api/v2/commandes/11
```

```json
{"message":"Commande supprimée avec succès"}
```

Les erreurs de validation V2 ont cette forme :

```json
{"erreur":{"code":"VALIDATION","message":"Les données envoyées sont invalides","champs":{"id_client":"Le client est obligatoire."}}}
```

## Différences entre les versions

| Élément | V1 | V2 |
|---|---|---|
| Enveloppe de la réponse | Tableau JSON | `{ "data": [...], "meta": {...} }` |
| Date | `date_commande` avec date et heure | `date_commande` au format date |
| Montant | Nombre | Objet avec `valeur` et `devise` |
| Pagination | Aucune | `page`, `limite` et `meta` |
| Filtre | Aucun | `statut` |
| Erreurs de validation | Message simple | Code, message et détails par champ |

## Dépréciation de la V1

La V1 est dépréciée à partir de la mise en place de la partie 8. Les réponses V1 contiennent les en-têtes `Deprecation: true` et `Link: </api/v2>; rel="successor-version"`.

La date prévue de retrait est le **30 juin 2027 à 23:59:59 GMT**, indiquée par :

```text
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
```

## Conseil de migration

Pour la migartion, remplacer `/api/v1` par `/api/v2`, puis adaptez la lecture des réponses.
Les résultats sont dans `data`, les informations de pagination dans `meta`.
Le montant se lit avec `montant.valeur` et `montant.devise`.
Les erreurs détaillées se trouvent dans `erreur.code`, `erreur.message` et `erreur.champs`.
