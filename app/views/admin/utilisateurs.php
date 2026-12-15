<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$utilisateurs = is_array($utilisateurs ?? null) ? $utilisateurs : [];
$roles = is_array($roles ?? null) ? $roles : [];
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$recherche = htmlspecialchars((string) ($recherche ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Utilisateurs et rôles - HOTELINTSIKA</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
<div class="appli">
    <?php require dirname(__DIR__) . '/gestionnaire/_navigation.php'; ?>
    <main class="principal">
        <header><div><p class="sur-titre">Administration</p><h1>Utilisateurs et rôles</h1></div></header>

        <?php if (($message ?? '') !== ''): ?>
            <p class="note-maquette" role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (($erreur ?? '') !== ''): ?>
            <p class="note-maquette" role="alert"><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="carte filtres" method="get" action="<?= $baseUrl ?>admin/utilisateurs">
            <div>
                <label for="q">Rechercher (nom ou e-mail)</label>
                <input id="q" name="q" type="search" value="<?= $recherche ?>">
            </div>
            <button class="btn sec" type="submit">Rechercher</button>
        </form>

        <div class="carte tableau gestion-tableau">
            <table>
                <thead>
                    <tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Rôle</th><th scope="col">État</th><th scope="col">Créé le</th><th scope="col">Changer le rôle</th><th scope="col">Activer / désactiver</th></tr>
                </thead>
                <tbody>
                <?php if ($utilisateurs === []): ?>
                    <tr><td colspan="7">Aucun utilisateur trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <?php $actif = (int) $utilisateur['actif'] === 1; ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $utilisateur['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $utilisateur['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $utilisateur['role'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge <?= $actif ? 'ok' : 'ko' ?>"><?= $actif ? 'Actif' : 'Désactivé' ?></span></td>
                        <td><?= htmlspecialchars((string) ($utilisateur['cree_le'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form action="<?= $baseUrl ?>admin/utilisateurs/<?= (int) $utilisateur['id'] ?>/role" method="post">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <label class="sr-only" for="role-<?= (int) $utilisateur['id'] ?>">Nouveau rôle de <?= htmlspecialchars((string) $utilisateur['nom'], ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="role-<?= (int) $utilisateur['id'] ?>" name="id_role" required>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= (int) $role['id'] ?>"<?= (int) $utilisateur['id_role'] === (int) $role['id'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $role['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn sec petit" type="submit">Appliquer</button>
                            </form>
                        </td>
                        <td>
                            <form action="<?= $baseUrl ?>admin/utilisateurs/<?= (int) $utilisateur['id'] ?>/actif" method="post">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <button class="btn sec petit" type="submit"><?= $actif ? 'Désactiver' : 'Réactiver' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination des utilisateurs">
                <?php for ($numero = 1; $numero <= $pages; $numero++): ?>
                    <a class="btn <?= $numero === $page ? '' : 'sec' ?> petit" href="<?= $baseUrl ?>admin/utilisateurs?page=<?= $numero ?>&q=<?= $recherche ?>"><?= $numero ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
