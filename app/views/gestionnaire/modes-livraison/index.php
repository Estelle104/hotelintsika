<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$modes = is_array($modes ?? null) ? $modes : [];
$activePage = 'modes-livraison';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Modes de livraison - HOTELINTSIKA</title>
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
                <div><p class="sur-titre">Réception des commandes</p><h1>Modes de livraison</h1></div>
            </header>
            <p data-feedback role="alert" hidden></p>

            <section class="carte formulaire-gestion">
                <h2>Ajouter un mode</h2>
                <form action="<?= $baseUrl ?>modes-livraison" method="post" data-api-method="POST" data-api-url="<?= $baseUrl ?>modes-livraison">
                    <div class="champs-formulaire">
                        <div>
                            <label for="libelle">Libellé (ex. SUR_PLACE, A_EMPORTER, LIVRAISON)</label>
                            <input id="libelle" name="libelle" type="text" required maxlength="50">
                        </div>
                    </div>
                    <div class="boutons-formulaire">
                        <button class="btn" type="submit">Ajouter</button>
                    </div>
                </form>
            </section>

            <section>
                <h2>Liste des modes</h2>
                <div class="carte tableau">
                    <table>
                        <thead><tr><th scope="col">Libellé</th><th scope="col">Commandes associées</th><th scope="col">Modifier</th><th scope="col">Supprimer</th></tr></thead>
                        <tbody>
                            <?php if ($modes === []): ?>
                                <tr><td colspan="4">Aucun mode de livraison enregistré.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($modes as $mode): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $mode['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $mode['nb_commandes'] ?></td>
                                    <td>
                                        <form action="<?= $baseUrl ?>modes-livraison/<?= (int) $mode['id'] ?>" method="post"
                                            data-api-method="PUT" data-api-url="<?= $baseUrl ?>modes-livraison/<?= (int) $mode['id'] ?>">
                                            <label class="sr-only" for="libelle-<?= (int) $mode['id'] ?>">Nouveau libellé</label>
                                            <input id="libelle-<?= (int) $mode['id'] ?>" name="libelle" type="text" required maxlength="50"
                                                value="<?= htmlspecialchars((string) $mode['libelle'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="btn sec petit" type="submit">Enregistrer</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form action="<?= $baseUrl ?>modes-livraison/<?= (int) $mode['id'] ?>" method="post"
                                            data-confirm="Supprimer ce mode de livraison ?"
                                            data-api-method="DELETE" data-api-url="<?= $baseUrl ?>modes-livraison/<?= (int) $mode['id'] ?>">
                                            <button class="btn danger petit" type="submit">Supprimer</button>
                                        </form>
                                    </td>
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
