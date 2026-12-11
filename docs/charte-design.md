# Charte graphique Hotelintsika

## Identité

- Logo : `HOTELINTSIKA`, affiché dans la navigation principale.
- Police des titres : Bricolage Grotesque.
- Police du texte : Source Sans 3.
- Ton des messages : simple, direct et compréhensible ; les détails techniques ne sont pas affichés.

## Couleurs

| Usage | Couleur | Utilisation |
|---|---|---|
| Couleur principale | `#6fbf99` | logo, boutons principaux, éléments actifs |
| Fond clair | `#f4f7f4` | arrière-plan général |
| Surface | `#ffffff` | cartes, formulaires et tableaux |
| Texte | `#183027` | contenu principal |
| Texte secondaire | `#68766e` | aide, dates et informations secondaires |
| Succès | `#d8efe2` / `#14492f` | opération réussie |
| Erreur | `#f6d9d6` / `#7d1f19` | erreur ou action refusée |
| Attention | `#fbebc3` / `#6b4800` | état en attente ou avertissement |

## Composants

1. Bouton principal : `.btn`.
2. Bouton secondaire : `.btn.sec`.
3. Bouton de danger : `.btn.danger`.

Les champs, tableaux, badges et messages utilisent les mêmes arrondis, espacements et couleurs dans `public/style.css` et `public/styleAuth.css`.

## Responsive

Sous 760 px, la navigation passe sur une colonne, les formulaires passent sur une colonne et les tableaux peuvent défiler horizontalement. La vérification finale doit être faite dans le navigateur sur une largeur mobile réelle ou simulée.

## Contraste

Les couples texte/fond principaux ont été vérifiés avec le calcul WCAG 2. Le texte principal clair sur fond sombre dépasse le niveau AA. Le texte blanc sur le vert principal doit être revérifié avec l’outil choisi avant la validation finale ; si nécessaire, utiliser une nuance plus foncée pour les boutons.
