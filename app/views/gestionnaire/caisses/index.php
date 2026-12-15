<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$caisses = is_array($caisses ?? null) ? $caisses : [];
$activePage = 'caisses';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Caisses - HOTELINTSIKA</title>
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
                <div><p class="sur-titre">Finances</p><h1>Caisses</h1></div>
            </header>
            <p data-feedback role="alert" hidden></p>

            <section class="carte formulaire-gestion">
                <h2>Ajouter une caisse</h2>
                <form action="<?= $baseUrl ?>caisses" method="post" data-api-method="POST" data-api-url="<?= $baseUrl ?>caisses">
                    <div class="champs-formulaire">
                        <div>
                            <label for="libelle">Libellé</label>
                            <input id="libelle" name="libelle" type="text" required maxlength="50" placeholder="Ex. Caisse principale">
                        </div>
                        <div>
                            <label for="montant">Solde initial (Ar, positif)</label>
                            <input id="montant" name="montant" type="number" min="1" step="1" required>
                        </div>
                    </div>
                    <div class="boutons-formulaire">
                        <button class="btn" type="submit">Créer la caisse</button>
                    </div>
                </form>
            </section>

            <section>
                <h2>Liste des caisses — solde total : <?= number_format((int) ($soldeTotal ?? 0), 0, ',', ' ') ?> Ar</h2>
                <div class="carte tableau">
                    <table>
                        <thead><tr><th scope="col">Libellé</th><th scope="col">Solde actuel</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                            <?php if ($caisses === []): ?>
                                <tr><td colspan="3">Aucune caisse enregistrée.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($caisses as $caisse): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $caisse['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $caisse['montant'], 0, ',', ' ') ?> Ar</td>
                                    <td><a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/caisses/<?= (int) $caisse['id'] ?>/mouvements">Voir les mouvements</a></td>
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
