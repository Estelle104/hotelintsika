<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$activePage = 'clients';
$clients = is_array($clients ?? null) ? $clients : [];
$recherche = htmlspecialchars((string) ($recherche ?? ''), ENT_QUOTES, 'UTF-8');
$tri = (string) ($tri ?? '');
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Clients - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <header>
                <div>
                    <p class="sur-titre">Gestion de la clientèle</p>
                    <h1>Clients</h1>
                </div>
            </header>
            <p data-feedback role="alert" hidden></p>

            <section class="carte formulaire-gestion">
                <h2>Ajouter un client</h2>
                <form action="<?= $baseUrl ?>clients" method="post" data-api-method="POST" data-api-url="<?= $baseUrl ?>clients">
                    <div class="champs-formulaire">
                        <div>
                            <label for="nom">Nom</label>
                            <input id="nom" name="nom" type="text" required maxlength="100">
                            <p class="erreur-champ" data-erreur-pour="nom" role="alert" hidden></p>
                        </div>
                        <div>
                            <label for="telephone">Téléphone</label>
                            <input id="telephone" name="telephone" type="tel" maxlength="30">
                            <p class="erreur-champ" data-erreur-pour="telephone" role="alert" hidden></p>
                        </div>
                        <div>
                            <label for="email">E-mail</label>
                            <input id="email" name="email" type="email" maxlength="150">
                            <p class="erreur-champ" data-erreur-pour="email" role="alert" hidden></p>
                        </div>
                        <div>
                            <label for="adresse">Adresse</label>
                            <input id="adresse" name="adresse" type="text" maxlength="255">
                            <p class="erreur-champ" data-erreur-pour="adresse" role="alert" hidden></p>
                        </div>
                    </div>
                    <div class="boutons-formulaire">
                        <button class="btn" type="submit">Ajouter le client</button>
                    </div>
                </form>
            </section>

            <form class="carte filtres" action="<?= $baseUrl ?>gestionnaire/clients" method="get">
                <div>
                    <label for="recherche-client">Rechercher (nom, téléphone, e-mail)</label>
                    <input id="recherche-client" name="q" type="search" value="<?= $recherche ?>">
                </div>
                <div>
                    <label for="tri-client">Tri</label>
                    <select id="tri-client" name="tri">
                        <option value="dateDesc"<?= $tri === '' || $tri === 'dateDesc' ? ' selected' : '' ?>>Plus récents</option>
                        <option value="dateAsc"<?= $tri === 'dateAsc' ? ' selected' : '' ?>>Plus anciens</option>
                        <option value="nomAsc"<?= $tri === 'nomAsc' ? ' selected' : '' ?>>Nom A → Z</option>
                        <option value="nomDesc"<?= $tri === 'nomDesc' ? ' selected' : '' ?>>Nom Z → A</option>
                    </select>
                </div>
                <button class="btn sec" type="submit">Rechercher</button>
            </form>

            <section aria-labelledby="liste-clients-title">
                <h2 id="liste-clients-title">Clients enregistrés</h2>
                <div class="carte tableau gestion-tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nom</th>
                                <th scope="col">Téléphone</th>
                                <th scope="col">E-mail</th>
                                <th scope="col">Adresse</th>
                                <th scope="col">Modifier</th>
                                <th scope="col">Supprimer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($clients === []): ?>
                                <tr><td colspan="6">Aucun client trouvé.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td>
                                        <form id="modif-<?= (int) $client['id'] ?>" action="<?= $baseUrl ?>clients/<?= (int) $client['id'] ?>" method="post"
                                            data-api-method="PUT" data-api-url="<?= $baseUrl ?>clients/<?= (int) $client['id'] ?>">
                                            <label class="sr-only" for="nom-<?= (int) $client['id'] ?>">Nom</label>
                                            <input id="nom-<?= (int) $client['id'] ?>" name="nom" type="text" required maxlength="100" value="<?= htmlspecialchars((string) $client['nom'], ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <label class="sr-only" for="tel-<?= (int) $client['id'] ?>">Téléphone</label>
                                        <input id="tel-<?= (int) $client['id'] ?>" name="telephone" type="tel" maxlength="30" value="<?= htmlspecialchars((string) ($client['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <label class="sr-only" for="mail-<?= (int) $client['id'] ?>">E-mail</label>
                                        <input id="mail-<?= (int) $client['id'] ?>" name="email" type="email" maxlength="150" value="<?= htmlspecialchars((string) ($client['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <label class="sr-only" for="adr-<?= (int) $client['id'] ?>">Adresse</label>
                                        <input id="adr-<?= (int) $client['id'] ?>" name="adresse" type="text" maxlength="255" value="<?= htmlspecialchars((string) ($client['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <button class="btn sec petit" type="submit" form="modif-<?= (int) $client['id'] ?>">Enregistrer</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form action="<?= $baseUrl ?>clients/<?= (int) $client['id'] ?>" method="post"
                                            data-confirm="Supprimer ce client ? Il passera dans la corbeille (impossible s’il possède des commandes)."
                                            data-api-method="DELETE" data-api-url="<?= $baseUrl ?>clients/<?= (int) $client['id'] ?>">
                                            <button class="btn danger petit" type="submit">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                    <nav aria-label="Pagination des clients">
                        <?php for ($numero = 1; $numero <= $pages; $numero++): ?>
                            <a class="btn <?= $numero === $page ? '' : 'sec' ?> petit" href="<?= $baseUrl ?>gestionnaire/clients?page=<?= $numero ?>&q=<?= $recherche ?>&tri=<?= htmlspecialchars($tri, ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
