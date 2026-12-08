<?php $baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>HOTELINTSIKA - Menu et commande en ligne</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>

<body>
    <header class="top">
        <div class="wrap"><a class="logo" href="<?= $baseUrl ?>">HOTELINTSIKA</a>
            <nav aria-label="Navigation principale"><a href="#menu" aria-current="page">Menu</a><a
                    href="#infos">Horaires et contact</a></nav>
            <a class="btn sec" href="#">Se connecter</a><a class="btn" href="#">Créer un compte</a>
        </div>
    </header>
    <main>
        <div class="wrap">
            <div class="hero">
                <h1>Le repas du jour, prêt quand vous l'êtes</h1>
                <p>Consultez le menu, les prix et ce qui est encore disponible. Créez un compte pour commander et payer
                    en ligne.</p>
                <a class="btn" href="#menu">Voir le menu</a>
            </div>
            <section id="menu">
                <h2>Menu du jour</h2>
                <div class="chips" role="group" aria-label="Catégories"><button class="chip"
                        aria-pressed="true">Tout</button><button class="chip" aria-pressed="false">Plats</button><button
                        class="chip" aria-pressed="false">Accompagnements</button><button class="chip"
                        aria-pressed="false">Boissons</button><button class="chip"
                        aria-pressed="false">Desserts</button></div>
                <div class="grille">
                    <article class="plat">
                        <div class="vignette">R</div>
                        <div class="corps">
                            <h3>Romazava</h3>
                            <p>Bouillon de zébu et de brèdes, riz blanc.</p><span class="prix">8 000 Ar</span><span
                                class="badge ok">Disponible</span><a class="btn sec petit" href="#">Connectez-vous pour
                                commander</a>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">Rv</div>
                        <div class="corps">
                            <h3>Ravitoto sy henakisoa</h3>
                            <p>Feuilles de manioc pilées et porc, riz.</p><span class="prix">9 000 Ar</span><span
                                class="badge ok">Disponible</span><a class="btn sec petit" href="#">Connectez-vous pour
                                commander</a>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">K</div>
                        <div class="corps">
                            <h3>Koba</h3>
                            <p>Gâteau de riz, arachide et sucre.</p><span class="prix">1 500 Ar</span><span
                                class="badge att">Plus que 5</span><a class="btn sec petit" href="#">Connectez-vous pour
                                commander</a>
                        </div>
                    </article>
                    <article class="plat">
                        <div class="vignette">T</div>
                        <div class="corps">
                            <h3>Tilapia frit</h3>
                            <p>Poisson entier frit, riz et salade.</p><span class="prix">10 000 Ar</span><span
                                class="badge ko">Épuisé</span><span></span>
                        </div>
                    </article>
                </div>
            </section>
            <section id="infos" class="deux">
                <div class="carte">
                    <h2>Horaires</h2>
                    <p>Tous les jours, 10 h à 21 h.</p>
                </div>
                <div class="carte">
                    <h2>Modes de paiement</h2>
                    <p>MVola, Orange Money, Airtel Money, ou espèces à la livraison.</p>
                </div>
            </section>
        </div>
    </main>
    <footer>
        <div class="wrap">HOTELINTSIKA, Antananarivo. Adresse et téléphone à compléter.</div>
    </footer>
</body>

</html>