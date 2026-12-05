Remplacée en partie par : 2026-12-05-sans-lien-sous-logo.md
Remplacée en partie par : 2026-12-05-etape-logo.md

# `2026-12-05` — Page d'un partenaire : « Ajouter un logo » ou « Modifier le logo » sous le logo

- **Type** : décision
- **Complète** : 2026-12-05-page-partenaire.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « sur la première page, mettre ajouter logo ou modifier
  logo sous le logo » ; puis « si logo vide mettre icone image manquante ».
- **Ce qui est retenu** :
  - l'en-tête de la page du partenaire sert `link` sous l'image, pour un administrateur (comme « Modifier ») : « Ajouter
    un logo » sans logo, « Modifier le logo » avec (`partner::partner.space.edit_logo`) ; il ouvre `PartnerForm` sur le
    logo seul (`record` = `12.logo`, envoyé à `PATCH /v1/partners/12/logo`), titré « Logo », sans l'étape de la langue
    de saisie (le logo n'est pas traduit) ;
  - `logo` est une étape qui s'ouvre seule (`PartnerForm::STEP_FIELDS`), hors du formulaire entier et des liens
    d'« Informations » (`PartnerForm::FORM_STEPS` : présentation, contact) ;
  - sans logo, l'en-tête sert `image_placeholder` : l'app montre sa place, ronde, avec l'icône d'image manquante
    (`photo` / `image`), comme une carte sans logo (décision 2026-12-03-logo-vide-icone).
  - App : `header.link` (un lien de menu, ouvert par `menuHref`) et `header.image_placeholder` dans
    `ProfileSubMenuScreen`.
- **Motif** : changer le logo là où on le voit, comme la photo du profil.
- **Portée** : `PartnerForm`, `PartnerSpaceMenu`, traductions ; app : `ProfileSubMenuScreen`, types. Nouvelle version
  de l'app (avec celle de 2026-12-05-page-partenaire).
- **Tranché par** : humain
