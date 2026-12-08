<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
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
            <nav aria-label="Administration" style="display:block">
                <a href="#" aria-current="page">Vue d'ensemble</a><a href="#comptes">Comptes</a><a href="#roles">Rôles
                    et permissions</a><a href="#parametres">Paramètres</a>
                <form action="<?= $baseUrl ?>logout" method="post" class="form-deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <button type="submit">Se déconnecter</button>
                </form>
            </nav>
        </aside>
        <main class="principal">
            <header>
                <h1>Administration de l'établissement</h1><a class="btn" href="#">Créer un compte</a>
            </header>
            <div class="kpis">
                <div class="carte kpi"><strong>128</strong><span>Comptes clients</span></div>
                <div class="carte kpi"><strong>3</strong><span>Gestionnaires</span></div>
                <div class="carte kpi"><strong>1</strong><span>Administrateur</span></div>
            </div>
            <section id="comptes">
                <h2>Comptes</h2>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>E-mail</th>
                                <th>Rôle</th>
                                <th>État</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Rasoa</td>
                                <td>rasoa@exemple.mg</td>
                                <td>Gestionnaire</td>
                                <td><span class="badge ok">Actif</span></td>
                                <td><button class="btn sec petit">Modifier</button></td>
                            </tr>
                            <tr>
                                <td>Rakoto</td>
                                <td>rakoto@exemple.mg</td>
                                <td>Client</td>
                                <td><span class="badge ok">Actif</span></td>
                                <td><button class="btn sec petit">Désactiver</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section id="roles">
                <h2>Rôles et permissions</h2>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th>Permission</th>
                                <th>Visiteur</th>
                                <th>Client</th>
                                <th>Gestionnaire</th>
                                <th>Administrateur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Consulter le menu</td>
                                <td><input type="checkbox" checked aria-label="Visiteur : consulter le menu"></td>
                                <td><input type="checkbox" checked aria-label="Client : consulter le menu"></td>
                                <td><input type="checkbox" checked aria-label="Gestionnaire : consulter le menu"></td>
                                <td><input type="checkbox" checked aria-label="Administrateur : consulter le menu"></td>
                            </tr>
                            <tr>
                                <td>Passer une commande</td>
                                <td><input type="checkbox" aria-label="Visiteur : commander"></td>
                                <td><input type="checkbox" checked aria-label="Client : commander"></td>
                                <td><input type="checkbox" aria-label="Gestionnaire : commander"></td>
                                <td><input type="checkbox" aria-label="Administrateur : commander"></td>
                            </tr>
                            <tr>
                                <td>Gérer stocks et dépenses</td>
                                <td><input type="checkbox" aria-label="Visiteur : stocks"></td>
                                <td><input type="checkbox" aria-label="Client : stocks"></td>
                                <td><input type="checkbox" checked aria-label="Gestionnaire : stocks"></td>
                                <td><input type="checkbox" checked aria-label="Administrateur : stocks"></td>
                            </tr>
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