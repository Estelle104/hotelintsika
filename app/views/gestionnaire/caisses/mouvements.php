<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$caisse = is_array($caisse ?? null) ? $caisse : [];
$mouvements = is_array($mouvements ?? null) ? $mouvements : [];
$filtres = is_array($filtres ?? null) ? $filtres : [];
$activePage = 'caisses';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Mouvements de caisse - HOTELINTSIKA</title>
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
                    <p class="sur-titre">Finances</p>
                    <h1><?= htmlspecialchars((string) ($caisse['libelle'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= number_format((int) ($caisse['montant'] ?? 0), 0, ',', ' ') ?> Ar</h1>
                </div>
                <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/caisses">Retour aux caisses</a>
            </header>
            <p data-feedback role="alert" hidden></p>

            <section class="carte formulaire-gestion">
                <h2>Enregistrer un mouvement</h2>
                <form action="<?= $baseUrl ?>caisses/<?= (int) ($caisse['id'] ?? 0) ?>/mouvements" method="post"
                    data-api-method="POST" data-api-url="<?= $baseUrl ?>caisses/<?= (int) ($caisse['id'] ?? 0) ?>/mouvements">
                    <div class="champs-formulaire">
                        <div>
                            <label for="libelle">Libellé</label>
                            <input id="libelle" name="libelle" type="text" required maxlength="255" placeholder="Ex. Achat de légumes">
                        </div>
                        <div>
                            <label for="type">Type</label>
                            <select id="type" name="type" required>
                                <option value="ENTREE">Entrée d’argent</option>
                                <option value="SORTIE">Sortie d’argent</option>
                            </select>
                        </div>
                        <div>
                            <label for="montant">Montant (Ar)</label>
                            <input id="montant" name="montant" type="number" min="1" step="1" required>
                        </div>
                    </div>
                    <div class="boutons-formulaire">
                        <button class="btn" type="submit">Enregistrer le mouvement</button>
                    </div>
                </form>
            </section>

            <form class="carte filtres" action="<?= $baseUrl ?>gestionnaire/caisses/<?= (int) ($caisse['id'] ?? 0) ?>/mouvements" method="get">
                <div>
                    <label for="filtre-type">Type</label>
                    <input id="filtre-type" name="type" type="text" placeholder="Ex. ENTREE" value="<?= htmlspecialchars((string) ($filtres['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-du">Du</label>
                    <input id="filtre-du" name="du" type="date" value="<?= htmlspecialchars((string) ($filtres['du'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-au">Au</label>
                    <input id="filtre-au" name="au" type="date" value="<?= htmlspecialchars((string) ($filtres['au'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button class="btn sec" type="submit">Filtrer</button>
            </form>

            <section>
                <h2>Mouvements</h2>
                <div class="carte tableau">
                    <table>
                        <thead><tr><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col">Type</th><th scope="col">Montant</th></tr></thead>
                        <tbody>
                            <?php if ($mouvements === []): ?>
                                <tr><td colspan="4">Aucun mouvement pour cette caisse.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($mouvements as $mouvement): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($mouvement['cree_le'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $mouvement['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($mouvement['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $mouvement['montant'], 0, ',', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
