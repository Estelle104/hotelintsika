<?php $baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>HOTELINTSIKA - Gestion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>

<body>
    <div class="appli">
        <aside class="lateral"><a class="logo" href="<?= $baseUrl ?>accueil/gestionnaire">HOTELINTSIKA</a>
            <nav aria-label="Gestion" style="display:block">
                <a href="#" aria-current="page">Tableau de bord</a><a href="#commandes">Commandes</a><a href="#">Plats
                    et prix</a><a href="#stocks">Stocks</a><a href="#">Ventes</a><a href="#">Dépenses</a><a href="#">Se
                    déconnecter</a>
            </nav>
        </aside>
        <main class="principal">
            <header>
                <h1>Tableau de bord du jour</h1><a class="btn" href="#">Ajouter un plat</a>
            </header>
            <div class="kpis">
                <div class="carte kpi"><strong>24</strong><span>Commandes aujourd'hui</span></div>
                <div class="carte kpi"><strong>312 000 Ar</strong><span>Ventes du jour</span></div>
                <div class="carte kpi"><strong>85 000 Ar</strong><span>Dépenses du jour</span></div>
                <div class="carte kpi"><strong>3</strong><span>Articles en stock bas</span></div>
            </div>
            <section id="commandes">
                <h2>Commandes à traiter</h2>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1042</td>
                                <td>Rakoto</td>
                                <td>9 500 Ar</td>
                                <td>Payé (MVola)</td>
                                <td><span class="badge att">En préparation</span></td>
                                <td><button class="btn petit">Marquer prête</button></td>
                            </tr>
                            <tr>
                                <td>1043</td>
                                <td>Visiteur au comptoir</td>
                                <td>8 000 Ar</td>
                                <td>À payer</td>
                                <td><span class="badge ko">Nouvelle</span></td>
                                <td><button class="btn petit">Accepter</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section id="stocks" class="deux">
                <div class="carte">
                    <h2>Stocks à réapprovisionner</h2>
                    <table style="min-width:0">
                        <tr>
                            <td>Riz</td>
                            <td><span class="badge ko">4 kg</span></td>
                        </tr>
                        <tr>
                            <td>Zébu</td>
                            <td><span class="badge att">3 kg</span></td>
                        </tr>
                        <tr>
                            <td>Huile</td>
                            <td><span class="badge att">2 L</span></td>
                        </tr>
                    </table>
                </div>
                <div class="carte">
                    <h2>Disponibilité des plats</h2><label for="p">Plat</label><select id="p">
                        <option>Romazava</option>
                        <option>Tilapia frit</option>
                    </select><label for="d">Disponibilité</label><select id="d">
                        <option>Disponible</option>
                        <option>Épuisé</option>
                    </select>
                    <p style="margin-top:14px"><button class="btn">Enregistrer</button></p>
                </div>
            </section>
        </main>
    </div>
</body>

</html>