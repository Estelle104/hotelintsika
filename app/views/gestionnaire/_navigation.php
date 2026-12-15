<?php $baseUrl = $baseUrl ?? '/'; ?>
<?php $csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<aside class="lateral">
    <a class="logo" href="<?= $baseUrl ?>accueil/gestionnaire">HOTELINTSIKA</a>
    <nav aria-label="Gestion" class="navigation-gestion">
        <a href="<?= $baseUrl ?>accueil/gestionnaire"<?= ($activePage ?? '') === 'dashboard' ? ' aria-current="page"' : '' ?>>Tableau de bord</a>
        <a href="<?= $baseUrl ?>gestionnaire/commandes"<?= ($activePage ?? '') === 'commandes' ? ' aria-current="page"' : '' ?>>Commandes</a>
        <a href="<?= $baseUrl ?>gestionnaire/plats"<?= ($activePage ?? '') === 'plats' ? ' aria-current="page"' : '' ?>>Plats et prix</a>
        <a href="<?= $baseUrl ?>gestionnaire/categories"<?= ($activePage ?? '') === 'categories' ? ' aria-current="page"' : '' ?>>Catégories</a>
        <a href="<?= $baseUrl ?>profil">Profil</a>
        <a href="<?= $baseUrl ?>gestionnaire/clients"<?= ($activePage ?? '') === 'clients' ? ' aria-current="page"' : '' ?>>Clients</a>
        <a href="<?= $baseUrl ?>gestionnaire/paiements"<?= ($activePage ?? '') === 'paiements' ? ' aria-current="page"' : '' ?>>Paiements</a>
        <a href="<?= $baseUrl ?>gestionnaire/caisses"<?= ($activePage ?? '') === 'caisses' ? ' aria-current="page"' : '' ?>>Caisses</a>
        <a href="<?= $baseUrl ?>gestionnaire/modes-livraison"<?= ($activePage ?? '') === 'modes-livraison' ? ' aria-current="page"' : '' ?>>Modes de livraison</a>
        <form action="<?= $baseUrl ?>logout" method="post" class="form-deconnexion">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    </nav>
</aside>
