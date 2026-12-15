<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$nomAdministrateur = htmlspecialchars((string) ($nomAdministrateur ?? ''), ENT_QUOTES, 'UTF-8');
$nombreComptes = (int) ($nombreComptes ?? 0);
$comptesActifs = (int) ($comptesActifs ?? 0);
$nombreVisiteurs = (int) ($nombreVisiteurs ?? 0);
$nombreClients = (int) ($nombreClients ?? 0);
$nombreGestionnaires = (int) ($nombreGestionnaires ?? 0);
$nombreAdministrateurs = (int) ($nombreAdministrateurs ?? 0);
$comptes = is_array($comptes ?? null) ? $comptes : [];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>HOTELINTSIKA - Administration</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>

<body>
    <div class="appli">
        <aside class="lateral"><a class="logo" href="<?= $baseUrl ?>accueil/administrateur">HOTELINTSIKA</a>
            <nav aria-label="Administration" class="navigation-administration">
                <a href="#" aria-current="page">Vue d'ensemble</a><a href="#comptes">Comptes</a><a href="#parametres">Paramètres</a><a href="<?= $baseUrl ?>admin/utilisateurs">Utilisateurs et rôles</a><a href="<?= $baseUrl ?>admin/journal">Journal des actions</a><a href="<?= $baseUrl ?>admin/corbeille">Corbeille</a><a href="<?= $baseUrl ?>profil">Profil</a>
                <form action="<?= $baseUrl ?>logout" method="post" class="form-deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <button type="submit">Se déconnecter</button>
                </form>
            </nav>
        </aside>
        <main class="principal">
            <header>
                <div>
                    <p class="sur-titre">Espace administrateur</p>
                    <h1>Administration de l'établissement</h1>
                    <?php if ($nomAdministrateur !== ''): ?>
                        <p>Bonjour <?= $nomAdministrateur ?></p>
                    <?php endif; ?>
                </div>
                <a class="btn" href="#comptes">Voir les comptes</a>
            </header>
            <div class="kpis" aria-label="Statistiques des comptes">
                <div class="carte kpi"><strong><?= $nombreComptes ?></strong><span>Comptes au total</span></div>
                <div class="carte kpi"><strong><?= $comptesActifs ?></strong><span>Comptes actifs</span></div>
                <div class="carte kpi"><strong><?= $nombreVisiteurs ?></strong><span>Visiteurs</span></div>
                <div class="carte kpi"><strong><?= $nombreClients ?></strong><span>Clients</span></div>
                <div class="carte kpi"><strong><?= $nombreGestionnaires ?></strong><span>Gestionnaires</span></div>
                <div class="carte kpi"><strong><?= $nombreAdministrateurs ?></strong><span>Administrateurs</span></div>
            </div>
            <section id="comptes">
                <h2>Comptes récents</h2>
                <p class="texte-secondaire">Les 10 comptes les plus récemment créés.</p>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nom</th>
                                <th scope="col">E-mail</th>
                                <th scope="col">Rôle</th>
                                <th scope="col">État</th>
                                <th scope="col">Créé le</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($comptes === []): ?>
                                <tr>
                                    <td colspan="5">Aucun compte enregistré.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($comptes as $compte): ?>
                                    <?php $actif = (int) $compte['actif'] === 1; ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $compte['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $compte['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $compte['role'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="badge <?= $actif ? 'ok' : 'ko' ?>">
                                                <?= $actif ? 'Actif' : 'Désactivé' ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars((string) $compte['cree_le'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section id="parametres">
                <h2>Paramètres de l'établissement</h2>
                <div class="carte"><label for="n">Nom</label><input id="n" value="HOTELINTSIKA"><label
                        for="h">Horaires</label><input id="h" value="10 h à 21 h"><label for="t">Téléphone</label><input
                        id="t" type="tel">
                    <p style="margin-top:14px"><button class="btn">Enregistrer les paramètres</button></p>
                </div>
            </section>
        </main>
    </div>
</body>

</html>
