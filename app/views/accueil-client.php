<?php $baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>HOTELINTSIKA - Mon espace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>

<body>
    <header class="top">
        <div class="wrap"><a class="logo" href="<?= $baseUrl ?>accueil/client">HOTELINTSIKA</a>
            <nav aria-label="Navigation principale"><a href="<?= $baseUrl ?>accueil/client" aria-current="page">Accueil</a><a
                    href="<?= $baseUrl ?>client/menu">Menu</a><a href="<?= $baseUrl ?>client/commandes">Mes commandes</a></nav>
            <a class="btn sec" href="<?= $baseUrl ?>client/panier">Mon panier</a>
        </div>
    </header>
    <main>
        <div class="wrap">
            <div class="hero">
                <h1>Bonjour, Rakoto</h1>
                <p>Votre commande en cours et le menu du jour sont juste en dessous.</p>
            </div>
            <section>
                <h2>Commande en cours</h2>
                <div class="carte"><strong>Commande n° 1042</strong> : 1 Romazava, 1 Koba, 9 500 Ar
                    <div class="suivi"><span class="fait">Reçue</span><span class="fait">En
                            préparation</span><span>Prête</span><span>Livrée</span></div>
                </div>
            </section>
            <section id="menu">
                <h2>Commander</h2>
                <div class="grille">
                    <article class="plat">
                        <div class="vignette">R</div>
                        <div class="corps">
                            <h3>Romazava</h3>
                            <p>Bouillon de zébu et de brèdes, riz blanc.</p><span class="prix">8 000 Ar</span><span
                                class="badge ok">Disponible</span><button class="btn petit">Ajouter au panier</button>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">Rv</div>
                        <div class="corps">
                            <h3>Ravitoto sy henakisoa</h3>
                            <p>Feuilles de manioc pilées et porc, riz.</p><span class="prix">9 000 Ar</span><span
                                class="badge ok">Disponible</span><button class="btn petit">Ajouter au panier</button>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">K</div>
                        <div class="corps">
                            <h3>Koba</h3>
                            <p>Gâteau de riz, arachide et sucre.</p><span class="prix">1 500 Ar</span><span
                                class="badge att">Plus que 5</span><button class="btn petit">Ajouter au panier</button>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">T</div>
                        <div class="corps">
                            <h3>Tilapia frit</h3>
                            <p>Poisson entier frit, riz et salade.</p><span class="prix">10 000 Ar</span><span
                                class="badge ko">Épuisé</span><button class="btn sec petit"
                                disabled>Indisponible</button>
                        </div>
                    </article>
                </div>
            </section>
            <section id="historique">
                <h2>Historique des commandes</h2>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1042</td>
                                <td>08/12/2026</td>
                                <td>9 500 Ar</td>
                                <td>MVola</td>
                                <td><span class="badge att">En préparation</span></td>
                            </tr>
                            <tr>
                                <td>1019</td>
                                <td>02/12/2026</td>
                                <td>18 000 Ar</td>
                                <td>Espèces</td>
                                <td><span class="badge ok">Livrée</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <footer>
        <div class="wrap">HOTELINTSIKA, Antananarivo.</div>
    </footer>
</body>

</html>