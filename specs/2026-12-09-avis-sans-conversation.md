# Les avis sans conversation : des alertes, et une liste calculée

Validation : oui, par l'humain dans le chat le 2026-12-09 (« valider et fait aussi le point 2 ») : questions 1, 3 et 4
selon la recommandation, question 2 en B (un point sur l'onglet du profil)

## Demande

Dans le chat, le 2026-12-09, après l'ajout de « Laisser un avis » dans le fil « Avis » et du lien direct dans l'e-mail :
« normalement review devait juste être une alerte », puis « peut-être que le review ne devrait pas être sauvegardé en
base de données », puis « écris le contrat ».

## Ce que j'ai compris

La conversation « Avis » d'une demande (sujet `review`, décision 2026-12-09-conversation-avis) ne fait que recopier ce
que la base sait déjà : la date des invitations (`review_invited_at`, `guest_review_invited_at`), les avis eux-mêmes
(`offerReview`, `guestReview`) et la règle de qui peut encore donner le sien (`BookingSpaceMenu::reviewButton`). Une copie
à tenir à jour, qui peut diverger.

On la retire. Une invitation à un avis devient **une alerte seulement** (e-mail et SMS, plus tard le push), qui mène à la
page de la réservation, où « Laisser un avis » est déjà en bas. Dans l'app, ce qui reste à faire se **calcule** à la
demande au lieu d'être enregistré : la liste des avis à donner et leur nombre, d'après la même règle.

C'est l'usage des plateformes de location : une alerte qui mène au formulaire, et un point d'accès permanent « Avis à
rédiger » qui se vide de lui-même.

## Découpage

1. **Plus d'étape d'avis enregistrée.** `BookingService` n'écrit plus `review_invited`, `guest_review_invited`,
   `review_given/updated`, `guest_review_given/updated`. Les invitations gardent leur date sur la demande
   (`review_invited_at`, `guest_review_invited_at`, qui servent déjà à n'inviter qu'une fois) et partent par e-mail et
   SMS. Le mot du propriétaire n'est plus gardé : il part dans l'e-mail et le SMS seulement (question 3).
2. **Le sujet `review` retiré.** `Conversation::TOPIC_REVIEW`, son filtre « Avis » de « Messages », ses cas dans
   `Booking` (carte, page, titre, `acceptsMessages`), `AddBookingToConversation`, `Offer::unreadConversations`,
   `booking:reset`. Le bouton du fil des avis (`ConversationSerializing::$keepsLink`) et sa règle d'exception dans
   `ConversationPage` partent avec lui. Une migration supprime les conversations `review` existantes (question 4).
3. **Le lien de l'e-mail vers la réservation.** Le bouton des deux invitations (décision
   2026-12-09-avis-lien-direct-email) mène à la page de la demande (`profile/menu/booking.{id}`) au lieu du fil.
   `AppLink` et la route `/open/…` restent.
4. **Les avis à donner, calculés.**
   - **Le propriétaire** : l'entrée « Avis » de la page de son offre montre déjà « N avis à donner » et ouvre ses
     séjours terminés (`ReceivedBookingListing`, filtre `reviews`). Le compte suit désormais la règle des avis
     (seulement une fois l'avis du membre donné, décision 2026-12-08-laisser-avis-apres-le-membre) au lieu de « sans sa
     note ».
   - **Le membre** : une entrée « Avis à donner » qui liste ses séjours terminés où il peut encore donner son avis, chacun
     ouvert sur sa page ; son nombre en deuxième ligne, absente s'il n'y en a pas (question 1).
   - Une seule règle pour le bouton, la liste et le compte (`BookingSpaceMenu::reviewButton`, ou une portée de requête
     qui la traduit).
5. **Ce qui reste de ce soir** : la note « à l'aveugle » des formulaires d'avis (décision 2026-12-09-avis-formulaire-note)
   et « Laisser un avis » en bas de la page de la réservation ne changent pas.
6. **Démo, tests, décisions** ; vérifié sur MariaDB et au simulateur.

## Critères de succès (état observable)

- Aucune conversation de sujet `review` n'existe ni ne se crée ; « Messages » n'a plus de sujet « Avis ».
- Inviter à un avis (automatiquement ou par le propriétaire) envoie l'e-mail et le SMS, une seule fois, sans rien écrire
  dans une conversation ; le bouton de l'e-mail ouvre la page de la réservation dans l'app.
- Donner ou modifier un avis n'écrit rien dans une conversation.
- Un membre avec un séjour terminé dont l'avis est dû le voit dans « Avis à donner », avec le nombre ; une fois l'avis
  donné, le séjour en sort et le nombre baisse, sans autre écriture que l'avis lui-même.
- Le compte « N avis à donner » du propriétaire ne compte que les séjours où « Laisser votre avis » apparaît sur la page
  de la réservation.
- Les suites web et app passent ; vérifié sur MariaDB (migration aller et retour, `booking:reset`).

## Questions à trancher

1. **Où le membre voit ses avis à donner.**
   - A. Une entrée « Avis à donner » dans le menu du profil, sous « Mes réservations », avec le nombre — *recommandé* :
     visible sans chercher, rien à changer dans l'app (menu servi).
   - B. Un filtre « Avis à donner » dans « Mes réservations ».
   - Défaut sans réponse : A.
2. **Un point qui attire l'attention** (comme celui de « Messages »).
   - A. Aucun : le nombre dans le menu du profil suffit — *recommandé* : pas de changement de l'app.
   - B. Un point sur l'onglet du profil tant qu'un avis est dû (demande que l'app lise un compte servi).
   - Défaut sans réponse : A.
3. **Le mot du propriétaire joint à l'invitation** : aujourd'hui gardé dans l'étape de la conversation.
   - A. Envoyé dans l'e-mail et le SMS seulement, pas gardé — *recommandé* : c'est une alerte.
   - B. Gardé sur la demande (une colonne) et montré sur sa page.
   - Défaut sans réponse : A.
4. **Les conversations « Avis » existantes** (démo et local, l'app n'est pas déployée) : supprimées par la migration ;
   le retour arrière ne les recrée pas. Défaut sans réponse : supprimées.
5. **Dépendances** : aucune prévue.

## Risques

- Revient sur trois décisions du jour (2026-12-09-conversation-avis, 2026-12-09-fil-avis-laisser-un-avis, en partie
  2026-12-09-avis-lien-direct-email) : chacune sera marquée remplacée.
- Plus de trace dans l'app de l'invitation elle-même : le membre qui ignore l'e-mail ne la voit que par « Avis à
  donner ».
- Taille estimée : une quinzaine de fichiers web et leurs tests ; rien dans l'app si les questions 1 et 2 restent à A.

## Ce que j'ai décidé seul

- **Le point est sur l'onglet de l'espace** (l'icône du logo), pas sur celui du profil : les liens des modules, dont
  « Mes réservations » et maintenant « Avis à donner », sont servis dans cet onglet depuis le 2026-12-01. Un point sur le
  profil aurait mené à une page qui ne montre pas l'entrée. Le contrat disait « menu du profil » par erreur.
- « Avis à donner » ouvre « Mes réservations » filtrée (filtre caché `reviews`), titrée « Avis à donner », plutôt qu'une
  liste nouvelle ; « 1 séjour terminé » en deuxième ligne, l'entrée absente s'il n'y en a pas.
- Le point se sert par un compte générique (`GET /v1/auth/me/attention`) : un lien du menu déclare ce qui y attend le
  compte (`attention`), pas une route propre aux avis.
- `ReviewsToGive` filtre en PHP les candidats d'une requête par la règle du bouton, plutôt que de recopier la règle en
  SQL (offre visible, pas une vente, délai, ordre membre puis propriétaire).

## Ce qui a été fait

- Découpage 1 à 5 (décision 2026-12-09-avis-sans-conversation) ; la note « à l'aveugle » et le bouton de la page de la
  réservation inchangés.
- Suites : web 1231 tests, app 657 ; `tsc` et eslint propres sur les fichiers touchés.
- MariaDB : migration jouée, retour arrière et de nouveau ; plus aucune conversation « review » ; deux visiteurs de démo
  ont un avis à donner, le compte du point à 1.
- Simulateur (iPhone 17, demo-membre, un séjour terminé ajouté puis supprimé) : « Messages » sans carte « Avis » ;
  « Avis à donner · 1 séjour terminé » et le point sur l'onglet de l'espace ; la liste montre le séjour ; le séjour retiré,
  l'entrée et le point disparaissent.

## Ce que je n'ai pas vérifié

- L'ouverture du bouton de l'e-mail par `stay://` dans une vraie build (l'app tourne dans Expo Go ; la redirection
  302 et la route de l'app sont vérifiées séparément).
- Android.
- Le point qui disparaît juste après l'envoi du formulaire d'avis depuis la page de la réservation : le point est
  redemandé à chaque changement d'écran, pas à l'envoi.
- Pas de vérification indépendante (`qa-check`) lancée.

## Ce qui reste en suspens

- Textes devenus inutiles : `conversation_step.reminder` reste ; `offer::booking.notify.review.open_app` et
  `guest_review.invite.open_app` ne servent plus.
- `AppLink` et `/open/…` ne servent qu'aux invitations à un avis.
