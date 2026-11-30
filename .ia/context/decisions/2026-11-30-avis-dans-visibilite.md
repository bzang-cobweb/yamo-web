Remplace en partie : 2026-11-27-confidentialite.md (la page « Avis » de « Confidentialité »)

# `2026-11-30` — Le lieu sous les avis passe dans « Visibilité » ; plus de page « Avis »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « menu avis, y a-t-il des points à rajouter ? si non y
  a-t-il un sous-menu où on pourrait déplacer ? », puis « oui, déplace-le dans visibilité du profil » et « renommer
  donc visibilité du profil par visibilité et Montrer mon pays … par afficher mon pays … ».
- **Ce qui est retenu** :
  - « Visibilité » (ex-« Visibilité du profil », `auth.profile.privacy.visibility`) porte trois réglages : qui peut
    voir mon profil, afficher ma photo de profil, « Afficher mon pays, ma région et ma ville » (sous mes avis, désactivé
    par défaut). Les trois partent ensemble à `PATCH /api/v1/auth/me/privacy/visibility`.
  - Retirés : le lien « Avis » du sous-menu « Confidentialité », sa page (`auth.profile.privacy.reviews`), sa route
    (`PATCH /api/v1/auth/me/privacy/reviews`), son contrôleur et sa requête, et leurs textes.
  - Renommés, en fr, en et de : « Visibilité » / « Visibility » / « Sichtbarkeit » ; « Afficher mon pays, ma région et
    ma ville ».
- **Motif** : la demande ; ces réglages disent tous ce que les autres voient de moi, et « Avis » n'en avait qu'un.
- **Portée** : web (`ProfileVisibilityForm`, `ProfileMenuKey`, `ProfileMenuService`, `AuthServiceProvider`,
  `routes/api.php`, `lang/*/privacy.php`, `lang/*/mobile.php`). L'app affiche ce qui est servi.
- **Corollaires** : « Confidentialité » a quatre liens : Visibilité, Mes données, Conditions et confidentialité,
  Supprimer mon compte.
- **Tranché par** : l'humain (demandes dans le chat)
