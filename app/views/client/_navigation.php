<?php
$baseUrl = $baseUrl ?? '/';
?>
<header class="top">
    <div class="wrap">
        <a class="logo" href="<?= $baseUrl ?>accueil/client">HOTELINTSIKA</a>
        <nav aria-label="Navigation client">
            <a href="<?= $baseUrl ?>client/menu"<?= ($activePage ?? '') === 'menu' ? ' aria-current="page"' : '' ?>>Menu</a>
            <a href="<?= $baseUrl ?>client/panier"<?= ($activePage ?? '') === 'panier' ? ' aria-current="page"' : '' ?>>Mon panier</a>
            <a href="<?= $baseUrl ?>client/commandes"<?= ($activePage ?? '') === 'commandes' ? ' aria-current="page"' : '' ?>>Mes commandes</a>
        </nav>
    </div>
</header>
