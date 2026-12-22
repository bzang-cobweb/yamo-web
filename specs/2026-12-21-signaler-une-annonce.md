# Contrat — Signaler une annonce

- **Demande** : « devrait-on pouvoir signaler une annonce ? », « ok faire d'abord signaler donc une annonce », puis
  « renommer en fraude ou arnaque et enlever photos trompeuses » (humain, chat du 2026-12-21). À faire avant le contrat 2026-12-21-mesures-d-un-signalement.
- **Validation** : validé par l'humain le 2026-12-21 (« Valider le contrat »).

## Ce que j'ai compris

Aujourd'hui, on signale un **membre** depuis sa page. Une annonce peut poser problème à elle seule (fausses photos,
logement qui n'existe pas, prix trompeur, arnaque à l'acompte) : il faut pouvoir la signaler **depuis sa fiche**, pour
que l'équipe sache de quelle annonce il s'agit. Le parcours suit celui d'un membre signalé : même suivi pour l'auteur
(fil « Signalement », « Signalements » dans Confidentialité), même liste au back-office.

1. **Le lien « Signaler l'annonce »**, discret, en bas de la fiche d'une annonce, comme « Signaler » en bas de la page
   d'un membre ; pour un compte connecté qui n'est pas l'annonceur. Il ouvre un formulaire en panneau : « Signaler »
   en titre, le titre de l'annonce dessous.
2. **Le formulaire** : un motif obligatoire, propre aux annonces — **fraude ou arnaque**, **informations fausses**
   (prix, adresse, caractéristiques, photos), **contenu inapproprié**, **autre** — et un
   message obligatoire (1000 caractères au plus). « Envoyer le signalement », puis le même message de remerciement.
3. **Une seule fois par annonce** : déjà signalée par ce compte, le lien devient « Voir mon signalement » et ouvre son
   fil. Signaler l'annonce n'empêche pas de signaler son annonceur, et inversement.
4. **Le suivi** est celui d'un signalement de membre : le fil « Signalement » avec l'équipe, l'étape « traité »,
   « Signalements » dans Confidentialité. Sa carte et son fil disent l'annonce : « Signalement · <statut> »,
   « <titre de l'annonce> · <motif> ».
5. **Au back-office**, dans « Signalements » :
   - une colonne et un filtre **« Annonce »** ; le détail montre l'annonce, en lien vers sa fiche ;
   - le membre signalé est l'annonceur : ses autres signalements, ses conversations avec l'auteur, la suspension
     restent les mêmes ;
   - plus tard (contrat des mesures), « Contenu retiré » cochera d'office cette annonce.
6. **Rien ne change pour l'annonceur** : il n'est pas prévenu ; l'annonce reste en ligne tant que l'équipe n'agit pas.

## Ce qui change dans l'app (accord demandé)

La fiche d'une annonce ne sait pas afficher un lien servi en bas. Il lui faut afficher **les liens servis en bas de la
fiche** (`links`), comme la page d'un membre (même rendu, même ouverture du formulaire en panneau, la fiche relue après
l'envoi). Une capacité générique : un autre lien plus tard n'aura pas besoin d'une nouvelle version.

Sans ce changement, le lien ne pourrait être servi qu'en ligne d'une section (« Annonceur »), moins discret et moins
attendu.

## Découpage prévu

1. Migration additive : `member_reports.offer_id` (nullable, l'annonce signalée).
2. Motifs propres aux annonces ; formulaire `offer.report` (`?record={annonce}`) ; route d'envoi ; un seul signalement
   par compte et par annonce.
3. Le fil du signalement et « Signalements » disent l'annonce.
4. La fiche d'une annonce sert `links` (« Signaler l'annonce » ou « Voir mon signalement »).
5. Back-office : colonne, filtre et détail « Annonce ».
6. App : les liens servis en bas de la fiche.
7. Textes fr, en, de ; tests web et app ; vérification dans l'app (captures).

## Critères de succès

- Un membre connecté signale une annonce depuis sa fiche, avec un motif d'annonce et un message ; il le suit comme un
  signalement de membre ; il ne peut la signaler qu'une fois.
- L'équipe voit au back-office quelle annonce est signalée et peut ouvrir sa fiche.
- L'annonceur n'est pas prévenu et ne peut pas signaler sa propre annonce.
- Les signalements de membres continuent comme aujourd'hui.
- Les tests des modules Auth et Offer, et de l'app, passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Un visiteur non connecté** : pas de lien (défaut), comme pour un membre.
- **Une annonce hors ligne** (archivée, désactivée) : pas de lien (défaut).

## Ce que j'ai décidé seul

- **Un signalement d'annonce est un signalement de son annonceur** (`member_reports`, `reported_id` = l'annonceur,
  `offer_id` = l'annonce) : même liste au back-office, même fil, même « Marquer traité », sans second modèle.
- **Un motif de plus, « Informations fausses »** (`false_info`), proposé aux seules annonces ; le formulaire d'un membre
  garde ses quatre motifs ; le filtre « Motif » du back-office les montre tous.
- **La relation `offer` est déclarée par le module Offer** (`resolveRelationUsing`) : le module Auth ne connaît pas les
  annonces. Le lien du back-office vers l'annonce passe par la ressource Filament de son modèle, sans import.
- **Garde `can:report`** (`OfferPolicy::report`) : annonce visible des autres et pas la sienne, sinon 404 ; le super
  administrateur n'y fait pas exception (comme pour les avis : signaler sa propre annonce n'a pas de sens).
- Dans « Signalements », une annonce signalée montre son titre et sa photo, son annonceur dessous (humain, 2026-12-22) ; « Annonce supprimée » si
  elle a disparu ; le texte vide devient « Vous n'avez encore rien signalé. ».
- Signaler l'annonce et signaler son annonceur restent indépendants : le « déjà signalé » d'un membre ne compte que ses
  signalements de membre (`offer_id` vide).

## Ce qui a été fait

- Web : migration additive `2026_12_24_102200_add_offer_to_member_reports_table` (lancée en local) ; motif `false_info`
  (fr, en, de) ; formulaire `offer.report`, `POST /api/v1/offers/{offer}/report` ; `links` sur la fiche (« Signaler
  l'annonce » / « Voir mon signalement ») ; fil, carte, « Signalements » et e-mail disent le titre de l'annonce ;
  back-office : colonne et filtre « Annonce », détail avec lien vers l'annonce.
- App : les liens servis en bas de la fiche (formulaire dans le panneau de la fiche, page sinon ; envoyé, la fiche se
  recharge).
- Preuves : `OfferReportApiTest` (2 tests), `MemberReportResourceTest` (+1) ; modules Auth, Offer, Conversation et
  `RouteGuardTest` : 806 tests verts ; app : 796 tests verts, `tsc` sans erreur. Simulateur : lien, formulaire, envoi,
  « Voir mon signalement », fil « Signalement · Terrain à louer à Bonapriso · Informations fausses ».
- En passant : `ProfileListScreen.test.tsx` fournit un QueryClient (4 tests cassés par le commit mobile 39a4994).

## Ce que je n'ai pas vérifié

- Le back-office à l'écran (le panneau de navigateur refuse yamo.ddev.site) : couvert par le test Livewire seulement.
- L'e-mail ou le SMS de traitement d'un signalement d'annonce (même notification, sujet « Votre signalement de
  <titre> »), non reçu à l'écran.
- Les textes en et de, relus par moi seulement.

## Ce qui reste en suspens

- Un signalement de test existe en local (demo.membre, annonce 39 « Terrain à louer à Bonapriso »).
- Le contrat 2026-12-21-mesures-d-un-signalement (« Annonce désactivée » agira sur l'annonce signalée) attend votre
  validation.
