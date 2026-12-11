<?php
$baseUrl = $baseUrl ?? '/';
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
?>
<header class="top">
    <div class="wrap">
        <a class="logo" href="<?= $baseUrl ?>accueil/client">HOTELINTSIKA</a>
        <nav aria-label="Navigation client">
            <a href="<?= $baseUrl ?>client/menu"<?= ($activePage ?? '') === 'menu' ? ' aria-current="page"' : '' ?>>Menu</a>
            <a href="<?= $baseUrl ?>client/panier"<?= ($activePage ?? '') === 'panier' ? ' aria-current="page"' : '' ?>>Mon panier</a>
            <a href="<?= $baseUrl ?>client/commandes"<?= ($activePage ?? '') === 'commandes' ? ' aria-current="page"' : '' ?>>Mes commandes</a>
            <a href="<?= $baseUrl ?>profil">Profil</a>
        </nav>
        <form action="<?= $baseUrl ?>logout" method="post" class="form-deconnexion-client">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button class="btn sec" type="submit">Se déconnecter</button>
        </form>
    </div>
</header>
