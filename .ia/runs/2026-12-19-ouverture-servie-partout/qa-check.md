RAPPORT QA — 2026-12-19-ouverture-servie-partout
Go : oui
Base du verdict : rejoué moi-même. Web `ddev exec vendor/bin/phpunit` : OK 1304 tests, 10625 assertions (un premier passage a donné 1 échec, BookingThreadTest:663 « Hôte » vs « Annonceur » ; le test sur disque attend « Annonceur », le second passage après quelques secondes est vert : course de synchronisation mutagen, pas un défaut). Mobile `npx tsc --noEmit` : 0 erreur ; `npx jest` : 92 suites, 757 tests verts. composer.json, composer.lock, package.json : aucun diff. Relu : served.ts, ServedSheetHost (monté _layout.tsx:175), served.test.ts (it.each des cinq sortes × page / panneau racine / panneau de l'écran, + modale, fallback, filtres, écran en page, cible inconnue), diff web AppScreen / ListingResource / ListItem / OfferCalendar / WishlistController. Recensement de tous les router.push/navigate/replace de src hors tests : restent seulement des écrans propres à l'app (onglets, recherche, /offers/..., /partners, /offers/[id]/book, reviews), le défaut `openFormPage` d'une action sous formulaire (exception admise), le onglet+filtres de useItemActions:68 (écran de l'app), et ProfileMenuLink:44 (href calculé par menuHref pour les liens d'écran).
Ne couvre pas : rendu réel sur appareil ou simulateur (panneaux, modale, gestes) ; que chaque `opens_in` servi atterrit au bon endroit hors des tests ; FormLink, ConversationPage::withOpenings relus seulement via leurs tests verts, pas ligne à ligne ; la partie du livrable déjà commitée côté mobile (a15155b : served.ts, ServedSheetHost, _layout) a été jugée dans l'état du dépôt, pas comme diff ; comportement d'une app ou d'un serveur anciens vérifié par tests de repli (fallback), pas en croisement de versions.

Bloquants : 0

Majeurs : 0

Mineurs : 1
- mobile src/features/auth/components/ProfileMenuLinks.tsx:23-31 : le commentaire « Route ouverte par un lien du menu… » reste collé au-dessus de la doc de `menuTarget` au lieu de `menuHref` (commentaire orphelin). Critère touché : aucun (lisibilité).
