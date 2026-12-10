Remplacée par : 2026-12-10-avis-filtre-en-haut.md


# `2026-12-10` — Les onglets de « Mes avis » et « Avis clients » : des boutons libellés au-dessus de la recherche

Complète : 2026-12-10-mes-avis.md, 2026-12-10-avis-par-role.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « les onglets en bas dans les avis ne sont pas parlants, en
  faire un menu avant la recherche comme le schéma que tu m'as montré ».
- **Décision** :
  - Une liste peut servir ses onglets de section en haut (`Listing::sectionTabsOnTop()`, servi
    `section_tabs_position: 'top'`) : l'app les montre en boutons libellés sur une ligne au-dessus de la recherche,
    l'onglet ouvert plein dans la couleur principale, un point s'il y a du nouveau ; plus de barre d'icônes en bas.
    Sans ce réglage, la barre du bas reste (« Mes offres »).
  - « Mes avis » et « Avis clients » : « À donner », « Donnés », « Reçus » en haut.
  - Corrigé en route : passer d'un onglet à l'autre pose les filtres servis de l'onglet (`setFilterValues`) ; avant, le
    rôle de « Avis clients » se perdait sur « Donnés » et « Reçus ».
- **Portée** : web (`packages/form` : `Listing`, `ListingResource` ; `TabsMyReviews`) ; app : `ListSection`
  (`SectionTabsRow`), `ProfileListScreen` (`top`), type `section_tabs_position` — changement de l'app demandé par
  l'humain.
- **Tranché par** : l'humain
