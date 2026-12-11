<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'clients';
$clients = is_array($clients ?? null) ? $clients : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Clients - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($clients === []): ?>
                                <tr><td colspan="4">Aucun client enregistré.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars((string) $client['nom'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars((string) ($client['telephone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($client['email'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($client['adresse'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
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
