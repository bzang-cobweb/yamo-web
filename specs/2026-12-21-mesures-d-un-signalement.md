# Contrat — Des mesures d'un signalement qui agissent vraiment

- **Demande** : « signalement d'un membre qu'est ce qui est fait et comment lorsqu'en backoffice on traite le
  signalement en sélectionnant chacune de ces mesures ? », « propose-moi le contrat pour les 3 pistes », « que font les
  autres app ? », puis « faire un fil par traitement au membre signalé […] avertissements : email, sms (selon
  préférences) et messages dans le fil et rappel de la règle enfreinte ; contenu retiré : tout ce que avertissements
  fait mais ensuite prévoir une désactivation de l'annonce au backoffice que le membre ne peut changer lui même […] ;
  compte supprimé : faire comme airbnb ; dans les 2 premiers motifs il faut rajouter un champ texte pour le message à
  envoyer au membre signalé » (humain, chat du 2026-12-21) ; puis, une fois les annonces signalables (contrat
  2026-12-21-signaler-une-annonce), « est-ce qu'on garde la mesure contenu retiré dans le traitement du signalement d'un
  membre ? » et « oui mets à jour le contrat » : « Contenu retiré » devient « Annonce désactivée », pour une annonce
  signalée seulement ; enfin « quels sont les messages envoyés aux membres et le channel pour chaque motif ? »,
  « messages du fil également », « ok mets tout dans le contrat » : les textes, fils et canaux ci-dessous ;
  puis « la suspension d'un compte doit empêcher la création d'un compte avec le même email et ou numéro. la
  désactivation d'une annonce doit être un statut comme (publié, brouillon, ...) et ce statut ne peut pas être changé
  par le membre. une annonce dans ce statut ne peut être dupliquée et n'apparaît pas dans la liste des annonces
  éligibles dans un pack. donc on la supprime aussi du pack si elle y est déjà ».
- **Validation** : validé par l'humain le 2026-12-21 (« Valider le contrat »).

## Ce que j'ai compris

Aujourd'hui, au back-office, « Marquer traité » enregistre la mesure et prévient l'auteur du signalement ; seule
« Compte suspendu » agit. « Avertissement », « Annonce désactivée » (l'ancien « Contenu retiré ») et « Compte supprimé »
doivent agir à leur tour. Pour
tous : l'auteur du signalement apprend seulement que son signalement a été traité ; le membre signalé n'apprend jamais
qui l'a signalé ni le texte du signalement, mais il apprend **la règle enfreinte** (le motif : « Comportement
inapproprié », « Fraude ou arnaque »…), comme sur les autres plateformes.

### Les mesures selon ce qui est signalé

| Mesure | Signalement d'un membre | Signalement d'une annonce |
|---|---|---|
| Aucune | oui | oui |
| Avertissement | oui | oui |
| Annonce désactivée | — | oui |
| Compte suspendu | oui | oui |
| Compte supprimé | oui | oui |

« Contenu retiré » n'est plus proposé : un membre publie peu (photo, présentation, nom, avis, messages) et ses annonces
se signalent désormais elles-mêmes. Un profil inapproprié reçoit un avertissement (« modifiez votre photo ou votre
présentation ») ; au besoin, l'équipe corrige la fiche du compte depuis le back-office ; en cas de récidive, la
suspension, puis la suppression. Un signalement déjà traité en « Contenu retiré » garde ce libellé dans l'historique.

### Un fil par traitement, pour le membre signalé

Chaque signalement traité par « Avertissement » ou « Annonce désactivée » ouvre **son propre fil** pour le membre signalé,
entre lui et l'équipe (« Avertissement · <motif> », « Annonce désactivée · <motif> »), signé « Stay ». Le membre peut y
répondre, pour s'expliquer ; l'équipe lit et répond depuis la page du signalement (panneau « Messages »), à côté du fil
de l'auteur du signalement.

### 1. Avertissement

- Le formulaire « Marquer traité » montre, pour cette mesure, un champ **« Message au membre »**, obligatoire, prérempli
  d'un texte type modifiable.
- Envoyé, le membre signalé reçoit dans son fil : **le rappel de la règle enfreinte** (le motif, et une phrase qui
  rappelle la règle de Stay correspondante), puis **le message de l'équipe**. Il est prévenu **par e-mail et SMS selon
  ses préférences**.

### 2. Annonce désactivée (signalement d'une annonce seulement)

- Tout ce que fait « Avertissement » (champ « Message au membre », rappel de la règle, fil, e-mail et SMS), plus :
- **L'annonce signalée est désactivée**, sans rien cocher : c'est celle du signalement. Le fil du membre la nomme.
- **« Désactivée par l'équipe » est un statut**, à côté de brouillon, publiée et archivée (`deactivated`) ; seule
  l'équipe le pose et le lève. On garde aussi quand, par qui et pour quel signalement.
- **Une annonce désactivée** (ici, ou par la fermeture d'un compte, ci-dessous) :
  - quitte les listes et n'est plus réservable ni ouvrable par les autres (« Plus disponible ») ;
  - **reste visible de son annonceur** dans « Mes annonces », avec la pastille de son statut **« Désactivée par
    l'équipe »** ; sa carte mène au fil du traitement, pour comprendre ou contester ;
  - **son statut ne change pas par le membre** : ni publier, ni repasser en brouillon, ni archiver, par l'app comme par
    un appel direct au serveur ; il peut la consulter et la modifier, ou la supprimer ;
  - **le statut n'est jamais un choix du membre** : le champ « Statut » du formulaire d'une annonce ne propose que
    brouillon, publiée et archivée, et le serveur refuse `deactivated` envoyé par un membre ; pour une annonce
    désactivée, le champ devient une ligne en lecture seule (« Statut : Désactivée par l'équipe »), et toute autre valeur
    est refusée ; dans « Mes annonces », le filtre par statut ne montre « Désactivée par l'équipe » que si le membre en a
    une ;
  - **ne se duplique pas** : « Dupliquer » disparaît de son menu et le serveur le refuse ;
  - **sort des packs** : retirée d'office de tout pack où elle était (publication, en vedette, boostée), elle
    n'apparaît plus dans la liste des annonces éligibles d'un pack ; on ne peut pas non plus la prolonger ni lui prendre
    un pack ;
  - **supprimée par son annonceur**, elle garde son statut : l'équipe la retrouve au back-office avec son fil ;
  - ne revient en ligne que si l'équipe la **réactive** depuis le back-office (action « Réactiver » sur sa fiche ;
    filtre par statut dans la liste des annonces) : elle repasse **publiée**, sans revenir dans un pack (l'annonceur
    l'y remet s'il le souhaite) ; l'annonceur est prévenu dans le même fil.
- Les réservations déjà faites sur cette annonce ne changent pas.
- Au back-office, la fiche d'un membre dit combien de ses annonces sont désactivées, pour repérer une récidive.
- Si l'annonce a déjà été supprimée par son annonceur, la mesure n'est plus proposée.

### 3. Compte supprimé, comme Airbnb

- Une **confirmation** est demandée (« Le compte sera fermé et ses réservations à venir annulées. »).
- Confirmé :
  - **le compte est fermé** : sessions fermées, plus de connexion, profil masqué ;
  - **ses annonces sont désactivées** par l'équipe (comme ci-dessus) ;
  - **ses réservations à venir sont annulées** (en attente ou acceptées, pas encore commencées), qu'il soit client ou
    annonceur ; l'autre membre est prévenu dans le fil de la réservation (« Annulée par l'équipe ») et par e-mail ou SMS ;
    il n'y a pas de paiement en ligne, donc rien à rembourser ;
  - **le membre est prévenu par e-mail** : son compte a été fermé, pour quelle règle enfreinte, et comment contester
    (en écrivant à l'adresse de contact de Stay) ;
  - **il ne peut pas se réinscrire** avec le même e-mail ni le même numéro.
- Comme pour une suppression demandée par un membre, le compte reste **restaurable par l'équipe** pendant le délai de
  grâce (30 jours, `AUTH_ACCOUNT_DELETION_GRACE_DAYS`), puis ses données sont effacées. Le membre ne peut pas le
  récupérer seul. Une restauration ne rétablit ni les réservations annulées ni les annonces (à réactiver une à une).

### 4. Compte suspendu : pas de nouveau compte

- **Un compte suspendu bloque son e-mail et son numéro** : impossible de créer un compte avec l'un ou l'autre tant que
  la suspension dure, comme pour un compte fermé. L'inscription s'arrête sur « Cet identifiant ne peut pas être
  utilisé. Pour toute question, écrivez-nous à <adresse de contact>. »
- Réactivé, le compte retrouve son usage ; l'identifiant reste le sien.

## Les messages, les fils et les canaux

Canaux : le **fil** dans l'app (Messages, signé « Stay ») ; l'**e-mail ou le SMS selon les préférences** du membre
(groupe « Activité du compte », ou « Messages » pour une réponse de l'équipe). Pas de notification push. Les textes
ci-dessous sont en français ; en et de suivent.

### L'auteur du signalement (en place, inchangé)

Fil « Signalement », sous-titre « <membre ou titre de l'annonce> · <motif> », pastille « En cours » puis « Traité ».

| Moment | Ligne du fil | Alerte hors de l'app |
|---|---|---|
| Il envoie | « Signalement · <motif> », puis son message | — |
| Il écrit encore | « Message », puis son texte | — |
| L'équipe répond | « Message », signé « Stay », puis la réponse | e-mail ou SMS (« Messages ») |
| Traité, quelle que soit la mesure | « Signalement traité » : « L'équipe a examiné votre signalement et pris les mesures nécessaires. Merci de nous avoir aidés. » | e-mail ou SMS (« Activité du compte ») |

Sujet de l'e-mail : « Votre signalement de <membre ou titre de l'annonce> ». Il ne voit rien des fils du membre
signalé.

### Les rappels de règle, un par motif

| Motif | Rappel |
|---|---|
| Comportement inapproprié | Sur Stay, chaque membre est traité avec respect : pas d'insultes, de menaces, de harcèlement ni de discrimination. |
| Fraude ou arnaque | Sur Stay, on ne demande jamais de paiement, d'acompte ou de document en dehors de ce qui est convenu, ni de quitter l'app pour échapper à ses règles. |
| Contenu inapproprié | Les photos, textes et messages publiés sur Stay doivent rester décents et respectueux, sans contenu choquant, violent ou illégal. |
| Informations fausses | Une annonce doit dire vrai : prix, adresse, caractéristiques et photos doivent correspondre à ce qui est proposé. |
| Autre | Chaque membre s'engage à respecter les règles d'utilisation de Stay. |

### Avertissement

- **Carte dans Messages** : « Avertissement · Stay », puis « <motif> ».
- **En tête du fil** : « Avertissement », sous-titre « <motif> », pastille orange « Avertissement ».
- **Lignes du fil** :
  1. Stay, « Avertissement · <motif> » : « Votre compte a été signalé à l'équipe Stay, qui a constaté un manquement à
     nos règles : **<motif>**. <rappel de la règle> Si cela se reproduit, votre compte pourra être suspendu ou fermé. »
  2. Stay, « Message de l'équipe » : le message saisi au back-office, prérempli : « Merci de respecter ces règles à
     l'avenir. Vous pouvez nous répondre ici si vous souhaitez vous expliquer. »
  3. Le membre (« Écrire ») et l'équipe (panneau « Messages » du signalement) échangent ensuite : « Message ».
- **Alertes** : à l'envoi, une seule alerte pour les lignes 1 et 2 (« Avertissement de l'équipe Stay », « Retrouvez le
  détail dans l'app, onglet Messages. »), selon « Activité du compte » ; chaque réponse de l'équipe, selon « Messages » ;
  chaque message du membre, au compteur du bouton « Messages » du signalement, au back-office.

### Annonce désactivée

- **Carte dans Messages** : « Annonce désactivée · Désactivée » (puis « Réactivée »), puis « <titre> · <motif> ».
- **En tête du fil** : « Annonce désactivée », sous-titre « <titre> · <motif> », pastille rouge « Désactivée », puis
  verte « Réactivée ».
- **Lignes du fil** :
  1. Stay, « Annonce désactivée · <motif> » : « Votre annonce « <titre> » a été signalée à l'équipe Stay, qui a
     constaté un manquement à nos règles : **<motif>**. <rappel de la règle> Elle est désactivée : elle n'est plus
     visible ni réservable. Vous pouvez la modifier ; seule l'équipe peut la remettre en ligne. Répondez ici une fois
     corrigée, ou pour vous expliquer. »
  2. Stay, « Message de l'équipe » : prérempli « Corrigez votre annonce, puis écrivez-nous ici : nous la vérifierons. »
  3. Les échanges, comme pour un avertissement.
  4. Stay, « Annonce réactivée » : « Votre annonce « <titre> » est de nouveau en ligne. »
- **Dans « Mes annonces »** : la pastille « Désactivée par l'équipe » ; la carte mène à ce fil.
- **Alertes** : à l'envoi, « Votre annonce « <titre> » a été désactivée », « Retrouvez le détail dans l'app, onglet
  Messages. » (« Activité du compte ») ; à la réactivation, la ligne 4 (« Activité du compte ») ; les réponses, comme
  pour un avertissement.

### Compte suspendu

- **Alerte à la suspension**, par e-mail, ou par SMS sans e-mail vérifié, **quelles que soient ses préférences** (il
  ne peut plus ouvrir l'app) ; sans le motif interne de l'équipe : « Votre compte Stay est suspendu pendant que l'équipe
  examine un manquement à nos règles. Pour toute question, écrivez-nous à <adresse de contact>. »
- **Fil « Compte suspendu »**, lu à son retour :
  1. Stay, « Compte suspendu · <motif> » : « Votre compte a été suspendu par l'équipe Stay pour manquement à nos
     règles : **<motif>**. <rappel de la règle> Pendant la suspension, votre profil et vos annonces ne sont plus
     visibles. »
  2. Stay, « Compte réactivé », à la réactivation : « Votre compte est de nouveau actif. Merci de respecter les règles
     de Stay. » ; alerte par e-mail ou SMS selon « Activité du compte ».

### Compte supprimé

- **E-mail, quelles que soient ses préférences** (SMS sans e-mail vérifié, réduit à l'essentiel) :
  « Votre compte Stay a été fermé » — « Bonjour <prénom>, Après examen d'un signalement, l'équipe Stay a fermé votre
  compte pour manquement à nos règles : **<motif>**. <rappel de la règle> Vos annonces ne sont plus en ligne et vos
  réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte. Si vous pensez
  qu'il s'agit d'une erreur, écrivez-nous à <adresse de contact> dans les 30 jours. L'équipe Stay »
- **Fil « Compte fermé »**, pour une restauration : une ligne « Compte fermé · <motif> » au texte de l'e-mail ; la
  restauration ajoute « Compte restauré par l'équipe ».
- **L'autre membre d'une réservation annulée** : dans le fil de la réservation, « Annulée par l'équipe » : « Cette
  réservation a été annulée par l'équipe Stay : le compte de <nom> a été fermé. Nous sommes désolés pour ce
  contretemps. » ; alerte par e-mail ou SMS selon ses préférences.

### Sans signalement

Une suspension ou une suppression décidée depuis la fiche du compte au back-office envoie les mêmes messages, sans
motif ni rappel de règle (« pour manquement à nos règles ») : le motif interne de l'équipe n'est jamais montré.

## Découpage prévu

1. Le statut `deactivated` des annonces (la colonne `status` est un texte : pas de changement de type) ; migration
   additive : sur `offers`, quand, par qui et pour quel signalement ; sur `users`, la fermeture par l'équipe (pour
   refuser la récupération seule et la réinscription).
2. Le fil du traitement : un second fil du signalement (sorte `measure`), entre le membre signalé et l'équipe ; ses
   lignes, pastilles et cartes (règle enfreinte, message, annonce désactivée, réactivation) ; la notification e-mail et
   SMS ; les fils « Compte suspendu » et « Compte fermé » ; l'alerte obligatoire de suspension et de fermeture.
3. « Marquer traité » : les mesures selon ce qui est signalé (« Annonce désactivée » pour une annonce seulement, plus de
   « Contenu retiré ») ; les champs selon la mesure (message, confirmation) ; un service unique des mesures, qui garde la
   suspension actuelle.
4. L'annonce désactivée : hors des listes et non réservable ; dans « Mes annonces », la pastille et le filtre ; le statut absent des choix du
   formulaire (lecture seule pour une annonce désactivée) ; publier,
   dépublier, archiver, dupliquer, prolonger et prendre un pack refusés ; retrait de ses packs et hors des annonces
   éligibles ; au back-office, le filtre, « Réactiver » (vers publiée) et le nombre d'annonces désactivées d'un membre.
5. Le refus d'inscription avec l'e-mail ou le numéro d'un compte suspendu.
6. La fermeture du compte : annulation des réservations à venir (étape « Annulée par l'équipe », l'autre partie
   prévenue), annonces désactivées, e-mail au membre, refus de réinscription et de récupération seule, restauration
   par l'équipe.
7. Textes fr, en, de (dont les rappels de règle par motif) ; tests ; vérification dans l'app (captures).

## Critères de succès

- « Avertissement » : le membre signalé reçoit un fil à lui, avec la règle enfreinte et le message de l'équipe, et une
  alerte selon ses préférences ; il peut répondre ; il ne sait pas qui l'a signalé.
- « Annonce désactivée » : proposée pour une annonce signalée seulement ; l'annonce passe au statut « Désactivée par
  l'équipe », n'est plus visible des autres ni réservable ; l'annonceur ne peut ni changer ce statut, ni la dupliquer,
  ni la mettre dans un pack ; elle a quitté ses packs ; seule l'équipe la réactive (publiée).
- « Compte suspendu » : aucun compte ne peut être créé avec son e-mail ni son numéro tant qu'il est suspendu.
- Le signalement d'un membre ne propose plus « Contenu retiré » ; un ancien traitement garde son libellé.
- « Compte supprimé » : le compte ne se connecte plus, ses réservations à venir sont annulées et l'autre partie
  prévenue, ses annonces sont désactivées, il reçoit un e-mail, il ne peut ni se réinscrire ni récupérer son compte
  seul ; l'équipe peut le restaurer pendant le délai de grâce.
- « Aucune » se comporte comme aujourd'hui ; « Compte suspendu » prévient le membre (alerte et fil, ci-dessus) ; l'auteur du signalement reçoit le même message de
  traitement quelle que soit la mesure.
- L'app n'a pas besoin d'une nouvelle version (fils, pastille et refus servis par le serveur).
- Le super administrateur peut tout faire ; les tests des modules Auth, Offer et Conversation passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Une seule mesure par traitement** (défaut) : « Annonce désactivée » vaut aussi avertissement.
- **Les partenaires** du membre : non concernés (défaut) ; un partenaire se retire déjà depuis sa fiche.
- **Réservations en cours** (séjour commencé) lors d'une fermeture : laissées telles quelles (défaut), seules les
  réservations à venir sont annulées.
- **Le texte type des rappels de règle** : une phrase par motif (ci-dessus), relue avec vous le 2026-12-21.
- **Suspension et fermeture** : alerte envoyée quelles que soient les préférences (e-mail, sinon SMS), retenu le
  2026-12-21.

## Ce que j'ai décidé seul

- **Un modèle `MemberMeasure`** (table `member_measures`) porte chaque mesure et son fil (sorte `measure`), plutôt qu'un
  second fil du signalement : la suspension et la fermeture peuvent venir sans signalement, et chaque mesure a ainsi son
  propre fil, comme voulu (« un fil par traitement »).
- **Le module Auth ne connaît pas les annonces** : le contrat `MemberModeration`, fourni par le module Offer
  (`OfferModerationService`), désactive l'annonce signalée, ferme le côté annonces et réservations d'un compte et compte
  ses annonces désactivées.
- **Les identifiants bloqués** : ceux d'un compte suspendu le sont tant qu'il l'est (il les porte encore) ; ceux d'un
  compte fermé sont gardés en empreinte (HMAC-SHA256, jamais en clair, table `blocked_identifiers`), pour survivre à la
  purge. Le refus vient avant tout code, et à chaque prise d'un identifiant (`Challenges::ensureFree`). Un compte
  suspendu qui tape son propre e-mail à l'inscription apprend qu'il est suspendu, comme aujourd'hui.
- **Supprimer depuis la fiche du compte** au back-office ferme le compte (même service, sans motif) ; la suppression de
  plusieurs comptes depuis la liste reste une suppression simple.
- **Fermeture** : toutes ses annonces non désactivées (brouillons et archivées comprises) passent « Désactivée par
  l'équipe ». Une restauration ne les réactive pas (une à une, « Réactiver »), ni les réservations annulées.
- **L'adresse pour contester** : `AUTH_CONTACT_EMAIL`, à défaut l'adresse d'envoi des e-mails (aucun réglage n'existait).
- **Alertes** : avertissement, annonce désactivée et leur fin selon « Activité du compte » ; une réponse de l'équipe
  selon « Messages » ; suspension et fermeture obligatoires ; la restauration d'un compte n'envoie rien hors de son fil.
- Les liens « Membre signalé » au back-office : un second bouton sur la page du signalement, seulement pour un
  avertissement ou une annonce désactivée.

## Ce qui a été fait

- Migrations additives (lancées en local) : `offers` (désactivation : quand, par qui, signalement), `member_measures`,
  `users.closed_at`/`closed_by` et `blocked_identifiers`.
- Statut `deactivated` (« Désactivée par l'équipe ») : jamais parmi les choix du membre (formulaire, en lecture seule
  pour une annonce désactivée ; filtre de « Mes annonces » s'il en a une) ; publier, dépublier, dupliquer, prolonger et
  prendre un pack refusés ; retirée de ses packs ; carte vers sa page, le fil dans ses « Messages » ; au back-office, le statut ni choisi ni modifiable,
  « Réactiver » sur sa fiche.
- « Marquer traité » : les mesures selon ce qui est signalé, le message au membre prérempli, la confirmation de la
  suppression ; avertissement, annonce désactivée, suspension et fermeture agissent ; « Membre signalé ».
- Fils, pastilles, cartes, textes (fr, en, de) et alertes du contrat ; « Annulée par l'équipe » dans le fil d'une
  réservation ; onglet « Mesures » sur la fiche d'un membre ; documentation `docs/blocage-et-suspension.md`.
- Preuves : `MemberMeasureTest` (4), `ClosedAndSuspendedIdentifiersApiTest` (2), `OfferMeasureApiTest` (2),
  `OfferReactivationTest` (1) ; toute la suite web : 1350 tests verts ; Pint propre.

## Ce que je n'ai pas vérifié

- L'app à l'écran (fils, pastille, formulaire en lecture seule, carte vers le fil) : vérifié par les réponses servies
  seulement ; pas de capture, pour ne pas toucher aux données locales ni au simulateur sans votre accord.
- Le back-office à l'écran (le panneau de navigateur refuse yamo.ddev.site) : tests Livewire seulement.
- Les e-mails et SMS réels (contenu vérifié dans les notifications, pas leur rendu) ; les textes en et de, relus par moi
  seulement ; l'agrégat de comptage sur MariaDB (tests sur SQLite).

## Ce qui reste en suspens

- `AUTH_CONTACT_EMAIL` est à poser dans le `.env` de chaque environnement (ajouté à `.env.example`).
- La suppression de plusieurs comptes depuis la liste du back-office ne ferme pas les comptes (suppression simple).
