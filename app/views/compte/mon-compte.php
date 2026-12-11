<?php
$baseUrl = htmlspecialchars((string) ($baseUrl ?? '/'), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$utilisateur = is_array($utilisateur ?? null) ? $utilisateur : [];
$preference = is_array($preference ?? null) ? $preference : ['langue' => 'fr', 'notifications' => 1];
$libelles = is_array($libelles ?? null) ? $libelles : [];
$label = static function (string $cle, string $defaut) use ($libelles): string {
    return htmlspecialchars((string) ($libelles[$cle] ?? $defaut), ENT_QUOTES, 'UTF-8');
};
$emailVerifie = ($utilisateur['email_verified_at'] ?? null) !== null;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars((string) ($preference['langue'] ?? 'fr'), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $label('titre', 'Mon profil') ?> - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
    <main class="wrap">
        <header>
            <p class="sur-titre"><?= $label('sousTitre', 'Vos informations de compte') ?></p>
            <h1><?= $label('titre', 'Mon profil') ?></h1>
            <p><a class="btn sec" href="<?= htmlspecialchars((string) ($retourUrl ?? $baseUrl), ENT_QUOTES, 'UTF-8') ?>"><?= $label('retour', 'Retour à mon accueil') ?></a></p>
        </header>

        <?php if (($message ?? '') !== ''): ?>
            <p class="note-maquette" role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (($erreur ?? '') !== ''): ?>
            <p class="note-maquette" role="alert"><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <section class="carte formulaire-gestion">
            <h2><?= $label('informations', 'Informations personnelles') ?></h2>
            <p><?= $emailVerifie ? $label('emailVerifie', 'Adresse e-mail vérifiée ✓') : $label('emailNonVerifie', 'Adresse e-mail non vérifiée') ?></p>
            <?php if (($utilisateur['email_en_attente'] ?? null) !== null && (string) $utilisateur['email_en_attente'] !== ''): ?>
                <p><?= $label('emailEnAttente', 'Nouvelle adresse en attente : ') ?><?= htmlspecialchars((string) $utilisateur['email_en_attente'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form action="<?= $baseUrl ?>mon-compte/informations" method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <div class="champs-formulaire">
                    <div>
                        <label for="nom"><?= $label('nom', 'Nom complet') ?></label>
                        <input id="nom" name="nom" type="text" maxlength="100" required value="<?= htmlspecialchars((string) ($utilisateur['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label for="email"><?= $label('email', 'Adresse e-mail') ?></label>
                        <input id="email" name="email" type="email" required value="<?= htmlspecialchars((string) ($utilisateur['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="boutons-formulaire">
                    <button class="btn" type="submit"><?= $label('enregistrer', 'Enregistrer') ?></button>
                </div>
            </form>
            <?php if (!$emailVerifie || (($utilisateur['email_en_attente'] ?? null) !== null && (string) $utilisateur['email_en_attente'] !== '')): ?>
            <form action="<?= $baseUrl ?>mon-compte/renvoyer-verification" method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <button class="btn sec" type="submit"><?= $label('renvoyer', 'Renvoyer le lien de vérification') ?></button>
            </form>
            <?php endif; ?>
        </section>

        <section class="carte formulaire-gestion">
            <h2><?= $label('motDePasse', 'Changer le mot de passe') ?></h2>
            <form action="<?= $baseUrl ?>mon-compte/mot-de-passe" method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <div class="champs-formulaire">
                    <div>
                        <label for="ancien_mdp"><?= $label('ancienMdp', 'Ancien mot de passe') ?></label>
                        <input id="ancien_mdp" name="ancien_mdp" type="password" required autocomplete="current-password">
                    </div>
                    <div>
                        <label for="nouveau_mdp"><?= $label('nouveauMdp', 'Nouveau mot de passe') ?></label>
                        <input id="nouveau_mdp" name="nouveau_mdp" type="password" required autocomplete="new-password" minlength="8">
                    </div>
                    <div>
                        <label for="confirmation"><?= $label('confirmation', 'Confirmer le nouveau mot de passe') ?></label>
                        <input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" minlength="8">
                    </div>
                </div>
                <div class="boutons-formulaire">
                    <button class="btn" type="submit"><?= $label('enregistrer', 'Enregistrer') ?></button>
                </div>
            </form>
        </section>

        <section class="carte formulaire-gestion">
            <h2><?= $label('preferences', 'Préférences') ?></h2>
            <form action="<?= $baseUrl ?>mon-compte/preferences" method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <div class="champs-formulaire">
                    <div>
                        <label for="langue"><?= $label('langue', 'Langue') ?></label>
                        <select id="langue" name="langue">
                            <option value="fr"<?= ($preference['langue'] ?? 'fr') === 'fr' ? ' selected' : '' ?>>Français</option>
                            <option value="en"<?= ($preference['langue'] ?? 'fr') === 'en' ? ' selected' : '' ?>>English</option>
                        </select>
                    </div>
                    <div>
                        <label for="notifications"><?= $label('notifications', 'Activer les notifications') ?></label>
                        <select id="notifications" name="notifications">
                            <option value="1"<?= (int) ($preference['notifications'] ?? 1) === 1 ? ' selected' : '' ?>>Activées</option>
                            <option value="0"<?= (int) ($preference['notifications'] ?? 1) === 0 ? ' selected' : '' ?>>Désactivées</option>
                        </select>
                    </div>
                </div>
                <div class="boutons-formulaire">
                    <button class="btn" type="submit"><?= $label('enregistrer', 'Enregistrer') ?></button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
