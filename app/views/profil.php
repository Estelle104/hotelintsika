<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$utilisateur = is_array($utilisateur ?? null) ? $utilisateur : [];
$succes = htmlspecialchars((string) ($succes ?? ''), ENT_QUOTES, 'UTF-8');
$erreur = htmlspecialchars((string) ($erreur ?? ''), ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$erreurs = is_array($erreurs ?? null) ? $erreurs : [];
$ancien = is_array($ancien ?? null) ? $ancien : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Profil et paramètres - HOTELINTSIKA</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <div class="appli">
        <aside class="lateral">
            <a class="logo" href="<?= $baseUrl ?>">HOTELINTSIKA</a>
            <nav aria-label="Navigation profil" class="navigation-gestion">
                <a href="<?= $baseUrl ?>profil" aria-current="page">Mon profil</a>
                <a href="<?= $baseUrl ?>mon-compte">Préférences et vérification e-mail</a>
            </nav>
        </aside>
        <main class="principal">
            <nav class="fil-ariane" aria-label="Fil d’Ariane">
                <a href="<?= $baseUrl ?>">Accueil</a><span aria-hidden="true">›</span><span>Profil et paramètres</span>
            </nav>
            <header>
                <div>
                    <p class="sur-titre">Compte personnel</p>
                    <h1>Profil et paramètres</h1>
                </div>
            </header>

            <?php if ($succes !== ''): ?>
                <p data-feedback data-kind="success" role="status">✓ <?= $succes ?></p>
            <?php endif; ?>
            <?php if ($erreur !== ''): ?>
                <p data-feedback data-kind="error" role="alert">! <?= $erreur ?></p>
            <?php endif; ?>

            <div class="deux">
                <section class="carte">
                    <h2>Informations personnelles</h2>
                    <form action="<?= $baseUrl ?>profil" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <label for="nom">Nom</label>
                        <input id="nom" name="nom" type="text" maxlength="100" required
                            value="<?= htmlspecialchars((string) ($ancien['nom'] ?? $utilisateur['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?php if (!empty($erreurs['nom'])): ?>aria-invalid="true" aria-describedby="erreur-nom"<?php endif; ?>>
                        <?php if (!empty($erreurs['nom'])): ?>
                            <p class="erreur-champ" id="erreur-nom" role="alert"><?= htmlspecialchars((string) $erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" maxlength="150" required
                            value="<?= htmlspecialchars((string) ($ancien['email'] ?? $utilisateur['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?php if (!empty($erreurs['email'])): ?>aria-invalid="true" aria-describedby="erreur-email"<?php endif; ?>>
                        <?php if (!empty($erreurs['email'])): ?>
                            <p class="erreur-champ" id="erreur-email" role="alert"><?= htmlspecialchars((string) $erreurs['email'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <p class="texte-secondaire">Votre rôle est affiché à titre informatif et ne peut pas être modifié depuis cette page.</p>
                        <div class="boutons-formulaire">
                            <button class="btn" type="submit">Enregistrer le profil</button>
                        </div>
                    </form>
                </section>

                <section class="carte">
                    <h2>Changer le mot de passe</h2>
                    <form action="<?= $baseUrl ?>profil/mot-de-passe" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <label for="ancien">Ancien mot de passe</label>
                        <input id="ancien" name="ancien_mot_de_passe" type="password" required autocomplete="current-password"
                            <?php if (!empty($erreurs['ancien_mot_de_passe'])): ?>aria-invalid="true" aria-describedby="erreur-ancien"<?php endif; ?>>
                        <?php if (!empty($erreurs['ancien_mot_de_passe'])): ?>
                            <p class="erreur-champ" id="erreur-ancien" role="alert"><?= htmlspecialchars((string) $erreurs['ancien_mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <label for="nouveau">Nouveau mot de passe</label>
                        <input id="nouveau" name="nouveau_mot_de_passe" type="password" minlength="8" required autocomplete="new-password"
                            <?php if (!empty($erreurs['nouveau_mot_de_passe'])): ?>aria-invalid="true" aria-describedby="erreur-nouveau"<?php endif; ?>>
                        <?php if (!empty($erreurs['nouveau_mot_de_passe'])): ?>
                            <p class="erreur-champ" id="erreur-nouveau" role="alert"><?= htmlspecialchars((string) $erreurs['nouveau_mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <label for="confirmation">Confirmer le nouveau mot de passe</label>
                        <input id="confirmation" name="confirmation_mot_de_passe" type="password" minlength="8" required autocomplete="new-password"
                            <?php if (!empty($erreurs['confirmation_mot_de_passe'])): ?>aria-invalid="true" aria-describedby="erreur-confirmation"<?php endif; ?>>
                        <?php if (!empty($erreurs['confirmation_mot_de_passe'])): ?>
                            <p class="erreur-champ" id="erreur-confirmation" role="alert"><?= htmlspecialchars((string) $erreurs['confirmation_mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="boutons-formulaire">
                            <button class="btn" type="submit">Changer le mot de passe</button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>
</body>
</html>
