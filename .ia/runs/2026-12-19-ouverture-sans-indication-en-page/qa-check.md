RAPPORT QA — 2026-12-19-ouverture-sans-indication-en-page
Go : oui
Base du verdict : rejoué moi-même — web `ddev exec "vendor/bin/phpunit"` : OK, 1306 tests, 10650 assertions ; mobile `npx jest` : 92 suites / 763 tests verts ; `npx tsc --noEmit` : aucune erreur. package.json non modifié, aucun fichier non suivi dans le mobile. Lu les diffs app (served.ts, ProfileMenuLinks, ProfileListScreen, FormSheet, fils, offre) et serveur (AppScreen::withFormOpenings, ListingResource, ProfileMenuController, MemberController, OfferCalendarController, ConversationPage::withOpenings, WishlistPickerListing, FormLink) ; balayé par grep les sources serveur de `'form' =>` / `AppScreen::form(` / `/forms/`.
Ne couvre pas : aucun rejeu sur appareil ou simulateur (comportement à l'écran non vu) ; fichiers de l'autre session ignorés (BookingSpaceMenu, lang booking, ligne Annonceur, MemberScreen description, junit.xml) ; endpoints serveur non listés (pages servies hors menus, notifications, partenaires) vérifiés seulement par grep, pas par appel ; le balayage de « toutes les réponses servant un formulaire » est par grep, pas exhaustif.

Critère 1 (app) : tenu. `fallback` supprimé de OpenServedOptions ; served.ts:174 = sheet|modal sinon page ; menuHref (ProfileMenuLinks.tsx:48) : modal seulement si `opens_in==='modal'`, sinon page ; liens `/forms/...` des menus résolus comme un formulaire nommé. Plus de `fallback` ni de 'sheet'/'modal' choisi par l'app (restent : _layout.tsx:95, présentation de route ; ProfileMenuLinks.tsx:28, l'ancien `page:true` -> 'page', cohérent).
Critère 2 (serveur) : tenu pour ce que j'ai balayé. withFormOpenings posé sur listes, menus/sous-menus, calendrier (3 méthodes), profil membre ; actions d'en-tête de liste forcées `sheet` (ListingResource.php, bloc header_actions) ; `create` : sheet si record sinon modal ; FormLink : modal par défaut ; fil : formulaire et profil en sheet, y compris `links`, `text_links` et `history[].actor` ; footer du panneau du cœur en sheet. Constaté : les `edit` d'items reçoivent `opens_in: modal` (ListingApiTest adapté).

Bloquants : 0

Majeurs : 0

Mineurs : 3
- mobile src/features/auth/screens/ProfileListScreen.tsx:265-266 : deux lignes vides consécutives après openForm (reste de la réécriture).
- mobile src/features/form/components/DynamicForm.tsx:442 : commentaire périmé (« sans indication, sa modale ») ; la règle est maintenant « une page » (le serveur sert `modal` via FormLink).
- mobile src/features/offer/screens/OfferDetailScreen.tsx:258 : `write?.link ?? reviewFormLink(offer.id)` sans `opens_in` ouvre maintenant en page (avant : panneau). Cas atteint seulement quand `reviews.write` est null (le serveur ne le sert null que si l'on ne peut pas donner d'avis) ; non reproduit, à confirmer inatteignable.
- Observation (non écart) : une liste montrée dans un panneau (ListSheet -> `onOpenForm`) dont les items servent un formulaire sans `sheet` explicite recevrait désormais `modal` (le serveur ne sait pas que la liste est en panneau), alors qu'avant c'était le panneau. Les listes de panneau que j'ai trouvées (packs, invitations, panier du cœur, avis) servent déjà `sheet` explicitement ; aucune autre trouvée par grep.
