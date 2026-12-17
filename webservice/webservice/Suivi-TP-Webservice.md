# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004185 et ETU004219
**Classe / promotion** : Prom 18 B
**Dépôt Git** : https://github.com/Estelle104/hotelintsika

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 20 | tp webservice |
| 1 | Isoler le modèle | Fait | 30 | Tous les modeles |
| 2 | Première route API v1 | Fait | 30 | feat(api): GET /api/v1/commandes |
| 3 | Codes HTTP et erreurs JSON | Fait | 15|feat(api): réponses d'erreur JSON |
| 4 | POST, PUT, DELETE | Fait | 15 | feat(api): création, modification, suppression |
| 5 | Validation et format d'erreur v1 |Fait | 30 | feat(api): validation partagée |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```bash
curl -i http://localhost:8000/api/v1/commandes

HTTP/1.1 200 OK
Host: localhost:8000
Date: Wed, 16 Dec 2026 19:28:54 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=5a6bf7eb82; expires=Fri, 17 Dec 2027 01:28:54 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=4da3ffe43daad087903067b497196e7d; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json


```

### Partie 3 — 404 JSON

``` bash
curl -i http://localhost:8000/api/v1/commandes/99999 
HTTP/1.1 200 OK
Host: localhost:8000
Date: Wed, 16 Dec 2026 19:57:34 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=481760e968; expires=Fri, 17 Dec 2027 01:57:34 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=c6b57003aa3ac15c263ac0a8774571c0; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Commande non trouv\u00e9e"}null
```

```bash
curl -i http://localhost:8000/api/v1/inconnu  
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Wed, 16 Dec 2026 19:58:00 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=c73c9b55db; expires=Fri, 17 Dec 2027 01:58:00 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=1708f5ea12297688d20a19d44d8e7d83; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

**POST**
``` bash
curl -i http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"cree_par":1,"date_commande":"2026-12-15","mode_livraison":3,"adresse_livraison":"Antananarivo","id_statut":1,"montant_total":15000}'

HTTP/1.1 201 Created
Host: localhost:8000
Date: Thu, 17 Dec 2026 03:56:56 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=10f59d5e1a; expires=Fri, 17 Dec 2027 09:56:56 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=80a4a3ce71384824a0eb84811355ee0b; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Location: /api/v1/commandes/100
Content-Type: application/json

```

**PUT**
```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/100 \des/2 \
  -H "Content-Type: application/json" \
  -d '{"montant_total":18000}'

HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 03:57:28 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=8e5975f509; expires=Fri, 17 Dec 2027 09:57:28 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=6490b794a3afb173d5f118813395602d; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"message":"Commande modifi\u00e9e avec succ\u00e8s"}
```

**DELETE**
```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/100

HTTP/1.1 204 No Content
Host: localhost:8000
Date: Thu, 17 Dec 2026 04:09:03 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=386724c469; expires=Fri, 17 Dec 2027 10:09:03 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=c3a2cab05d16f7eb3976c1cdb1089c11; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8

```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
  
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:46:11 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=5f85a550d3; expires=Sat, 18 Dec 2027 01:46:11 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=6248b49a9665a4b438017ba0ce211434; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"montant : entier positif attendu"}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=EN_ATTENTE"

HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:24:55 GMT
Connection: close
Set-Cookie: tracy-session=be7b57fff1; expires=Sat, 18 Dec 2027 01:24:55 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=bc6c0edad257535decf23835b3f20d8f; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"data":[{"id":11,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"},{"id":10,"client":"AndryClinet Clinet","montant":{"valeur":15000,"devise":"MGA"},"statut":"EN_ATTENTE","date_commande":"2026-12-17"}],"meta":{"page":1,"limite":2,"total":7}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
curl -s -D - -o /dev/null http://localhost:8000/api/v1/commandes

HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:26:06 GMT
Connection: close
Set-Cookie: tracy-session=e5cf072507; expires=Sat, 18 Dec 2027 01:26:06 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=6e52d980f8c442f93ed9c3c97f533d06; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible|Ne modifie rien les champs existant, donc peut toujours fonctionner |
| 2 | Renommer `date_cmd` en `date_commande` |Cassant |Les anciens champs utilisent date_cmd , donc si on le change ca va casser |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant|Le type de donnees change donc les clients qui attendent un nombre ne pourront pas triter cela correctement |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible|Parametre facultatif , donc avec ou sans , les anciens requetes fonctionnent |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` |Cassant |La structure du JSON change, les client attendent un tableau et recoient un objt a la place  |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant| Code Http change , avant un liste vide est reussi maintenant ca renvoit une erreur|

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

L'API renvoie untableau vide , et oui c'est du json valide

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Car ils utilisent tous les 2 le meme model pour acceder a la base de donnes donc pas besoin de dupliquer le SQL

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Classe :CommandeControllerV2.php
Fonction: valider

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

L'ajour du parametre facultatif statu. On ne l'a pas encore fait car le but est de savoir migrer une version a une autre.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | La liste garde le meme format qu'avant sous forme de tableau JSON. |
| Un élément | Oui | La reponse contient toujours les memes informations sur la commande. |
| Élément inexistant (404) | Oui | L'API renvoie toujours une erreur 404 avec le message « Commande non trouvee ». |
| Création | Oui | La création fonctionne toujours avec la V1 et renvoie l'identifiant de la commande cree. |
| Validation (400) | Oui | Un corps JSON invalide renvoie toujours une erreur 400. |
| Suppression | Oui | La suppression conserve le meme fonctionnement et renvoie une reponse vide avec le code 204. |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. Reutilisation sans devoir toujours dupliquer 
2. Evolution d'un projet sans pour autant casser l'ancien
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


