# Contrat — Un compte supprimé est vidé, plus effacé

- **Demande** : « et si on anonymisait juste les données à la suppression ? », puis « Préparer le contrat » (humain, chat du
  2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).
- **Remplace** (en partie, une fois validé) : décision `2026-11-20-suppression-de-son-compte` (« purge définitive ») : le délai de
  30 jours, la récupération et le dernier super administrateur ne changent pas.

## Ce que j'ai compris

**30 jours après sa suppression, un compte est vidé de ses données personnelles. Son nom d'utilisateur, et ce qui concerne aussi les
autres membres ou la comptabilité, restent.**

### Ce qui ne va pas aujourd'hui (essayé sur la base locale, puis annulé)

Effacer un compte efface en cascade tout ce qui y touche. Pour l'annonceur le plus actif de la base locale :

| | Avant | Après |
|---|---|---|
| Annonces | 48 | 23 |
| Réservations, que les autres membres perdent aussi | 48 | 6 |
| Avis sur les annonces | 16 | 0 |
| Signalements | 9 | 0 |
| Achats d'abonnements | 25 | 16 |
| Photos d'annonces restées sur le serveur, sans annonce | 0 | 49 |

- **Les photos de ses annonces ne sont pas effacées**, alors que la politique de confidentialité annonce qu'elles le sont.
- **Un membre qui supprime son compte garde ses réservations à venir** : 10 avant, 10 après. L'autre membre n'est pas prévenu, et
  la réservation disparaît 30 jours plus tard. Quand c'est l'équipe qui supprime le compte, elles sont annulées et l'autre
  membre est prévenu.

- **Dans un fil, ses messages sont signés « Stay »** dès qu'il supprime son compte : l'autre membre croit lire l'équipe.

### Ce qui sera vrai, au bout des 30 jours

| Effacé pour de bon | Gardé, à son nom d'utilisateur |
|---|---|
| nom, prénom, genre, date de naissance, description | ses packs et ses achats : montant, date, référence |
| e-mail, numéros, mot de passe, appareils connectés | ses réservations, faites et reçues |
| photo de profil, pièces d'identité | les avis, donnés et reçus : les notes ne changent pas |
| destinataire et indications de ses adresses, contact d'urgence | les signalements et les mesures de l'équipe |
| favoris, listes, membres bloqués, réglages, notifications | ses messages, comme aujourd'hui |
| photos, description, téléphone, e-mail de ses annonces | de ses annonces : titre, catégorie, prix et adresse, pour que les réservations restent lisibles |

- **Ses annonces** ne se voient et ne se réservent plus ; elles restent lisibles depuis une réservation.
- **Son nom d'utilisateur s'affiche seul**, sans photo, sans lien vers un profil et sans mention « Compte supprimé » (humain, chat du
  2026-12-22), dans l'app comme au back-office.
- **E-mail et numéros** : effacés, pas remplacés par de faux. Les champs du compte et de ses annonces deviennent vides ; ses autres
  numéros, son contact d'urgence et ses codes de vérification sont supprimés. Les coordonnées d'un partenaire sont au partenaire :
  elles restent. Prénom et nom : la base refuse l'absence de valeur ; ils reçoivent un texte vide. Le reste s'efface sans toucher
  aux contraintes (essayé sur MariaDB le 2026-12-22, puis annulé).
- **La table `addresses` n'est pas touchée** (humain, chat du 2026-12-22) : ses lignes sont partagées et ne disent pas à qui elles
  sont.
  - `offer_addresses` n'est pas touchée non plus (humain, même jour) : une réservation passée garde son adresse, sur la page et sur le
    reçu.
  - `user_addresses` : les lignes du compte restent ; seuls le prénom, le nom, le genre et les indications sont vidés (corrigé par
    l'humain le 2026-12-22, après une première version qui supprimait les lignes). Le lien entre le compte et ses adresses, dont
    son domicile, reste donc : la politique de confidentialité le dit.
- **Le compte reste en suppression douce** (`deleted_at`), pour toujours : vidé, jamais effacé de la table.
- **Un séjour en cours retarde le vidage** : tant qu'une réservation acceptée, faite ou reçue, n'est pas terminée, le compte reste
  désactivé et n'est pas vidé ; il l'est la nuit qui suit la fin du dernier séjour. Sinon, l'autre membre perdrait le téléphone
  pendant son séjour. D'ici là, il reste récupérable. « Supprimer définitivement » au back-office attend aussi, et le dit.
- **Son e-mail et son numéro** redeviennent libres. Si c'est l'équipe qui a supprimé le compte, l'empreinte
  gardée empêche toujours une nouvelle inscription.
- **Un compte encore suspendu quand il est vidé** laisse la même empreinte : sinon, supprimer son compte lèverait la suspension.
- **Ses demandes d'abonnement en attente** sont refusées : elles ne restent plus dans la liste de l'équipe.
- **Partenaires** : il sort de leurs équipes et de leurs fils ; leurs packs ne bougent pas.
- **C'est sans retour** : le compte vidé ne se récupère pas, ne se connecte pas et ne reçoit plus rien.

### Dès la demande de suppression

- **Ses réservations à venir, acceptées ou sans réponse, sont annulées et l'autre membre prévenu**, comme quand l'équipe supprime
  un compte. Un séjour commencé continue. L'écran de suppression dit combien de réservations seront annulées. S'il récupère son
  compte, elles restent annulées.
- **Aucune réservation n'empêche de supprimer son compte.** Le blocage, demandé puis retiré par l'humain le 2026-12-22 (« annuler
  donc ce point »), aurait retenu un annonceur jusqu'à la fin de son dernier séjour : il ne peut pas annuler une réservation
  acceptée.

- **Son nom d'utilisateur reste partout**, tel quel, sans photo ni lien, dès ce moment et pour toujours : fils,
  avis, réservations, back-office (« il faut garder le nom dans le fil », puis « peut-être qu'il ne faut pas anonymiser le nom ? »,
  humain, chat du 2026-12-22). Jamais « Stay ». S'il récupère son compte, sa photo et son
  lien reviennent.
- **Son prénom et son nom sont effacés au bout des 30 jours** ; dans un fil de partenaire, qui les affiche, son nom d'utilisateur les
  remplace.
- **Son nom d'utilisateur n'est pas rendu** : personne d'autre ne peut le prendre, donc aucune confusion.
- **Ce n'est donc pas un anonymat complet** : il est souvent formé du prénom et du nom. La confidentialité le dit.

### Ce que voit l'autre membre sur la page de sa réservation

Aujourd'hui (essayé le 2026-12-22), la ligne « Annonceur » disparaît dès que l'annonceur supprime son compte, même pendant le
séjour : plus de nom ni de téléphone, et le client n'est pas prévenu.

| | Il voit |
|---|---|
| Réservation à venir | « Annulée », et un message qui le lui dit |
| Séjour en cours | tout comme avant : adresse, téléphone, dates, prix, messages, reçu ; un message lui dit que l'autre membre n'est plus joignable dans l'app et que sa réservation continue, comme pour un membre suspendu |
| Séjour fini, avant le vidage | tout comme avant, sans le téléphone |
| Séjour fini, après le vidage | pareil : titre de l'annonce, adresse, dates, prix, nom d'utilisateur, messages, avis et reçu |

La ligne « Annonceur » ou « Client » reste toujours, avec le nom d'utilisateur, sans lien.

### Un seul processus de suppression

Question de l'humain, chat du 2026-12-22 (« pourquoi on a 2 processus de suppression et pas un unique ? »). La suppression par le
membre date du 2026-11-20 ; celle par l'équipe, du 2026-12-21, l'appelle et y ajoute les réservations, pour elle seule.

- **Commun, écrit une seule fois** : appareils déconnectés, réservations à venir annulées et l'autre membre prévenu, 30 jours,
  puis compte vidé.
- **Propre à l'équipe**, parce que c'est une mesure : annonces désactivées, membre prévenu avec la raison, e-mail et numéro bloqués,
  restauration par l'équipe seule.
- **« Supprimer définitivement » au back-office** efface aujourd'hui le compte tout de suite, avec toute la cascade. Il videra le compte
  sans attendre les 30 jours, sauf séjour en cours, par le même code que la tâche de chaque nuit.
  Le bouton s'appelle « Vider le compte » : plus rien n'efface la ligne d'un compte.
- **Propre au membre** : raison et code de confirmation, récupération par lui-même ; ses annonces, cachées, reviennent alors.

## Découpage prévu

1. **Vider au lieu d'effacer** : un seul endroit vide le compte ; chaque module (annonces, abonnements, partenaires,
   notifications) y efface ce qui est à lui. La tâche de chaque nuit l'appelle, et peut être relancée sans risque.
2. **Son nom d'utilisateur**, sans photo ni lien, partout où un membre supprimé s'affiche.
3. **Un seul processus de suppression**, qui annule les réservations à venir ; l'équipe y ajoute seulement ce qui lui est propre.
4. **Back-office** : un compte vidé n'est plus dans la liste des utilisateurs et ne se restaure pas ; ses packs, achats et
   réservations restent consultables.
5. **Textes** : l'écran de suppression, les conditions (section 17) et la confidentialité (section 7), en français, anglais et
   allemand.
6. **Doc** : `docs/packs.md` et la documentation sur les comptes.

Côté serveur, avec au plus une migration qui ajoute la date à laquelle un compte a été vidé. Rien à changer dans l'app, à confirmer en
regardant les écrans où le membre n'a plus de profil.

## Critères de succès

- Après les 30 jours, aucune donnée de la colonne « Effacé » ne se retrouve dans la base ni sur le disque, photos comprises.
- Mêmes nombres d'annonces, de réservations, d'avis, de signalements, de packs et d'achats avant et après.
- Un autre membre ouvre sa réservation passée, son avis et sa conversation : ils s'affichent, à son nom d'utilisateur.
- Dès la demande de suppression, ses messages sont signés de son nom d'utilisateur, jamais de « Stay ».
- La note d'une annonce ne change pas quand l'auteur d'un avis supprime son compte.
- La même personne se réinscrit avec son e-mail et son numéro, sauf si l'équipe avait supprimé son compte.
- Avant les 30 jours, le compte se récupère comme aujourd'hui, avec toutes ses données, sauf les réservations annulées.
- Supprimer son compte annule ses réservations à venir et prévient chaque autre membre une seule fois ; un séjour commencé continue.
- Un compte dont un séjour est en cours n'est pas vidé au bout des 30 jours ; il l'est une fois le séjour terminé.
- Pendant un séjour en cours, l'autre membre lit toujours l'adresse et le téléphone, et il est prévenu une fois.
- Les tables `addresses` et `offer_addresses` ont les mêmes lignes avant et après.
- Une nuit interrompue ne laisse pas de compte à moitié vidé.
- La suite complète des tests passe ; l'essai est refait sur la base locale, puis annulé.

## Hors de ce contrat

- **Les textes libres** : un message ou un avis peut contenir un nom ou un numéro. Ils ne sont pas relus.
- **La durée de conservation des achats** : la référence de paiement peut permettre à l'opérateur de retrouver la personne ; ce n'est
  donc pas un anonymat parfait. Gardés sans limite, en attendant l'avis de l'avocat.
- **La validité juridique des textes** : à relire par l'avocat, comme le reste des conditions.
- **Les sauvegardes** de la base.

## Valeurs par défaut, si l'humain ne dit rien

- La raison donnée en supprimant son compte reste lisible par l'équipe, comme aujourd'hui, sans nom.
- S'il était le seul administrateur d'un partenaire, le plus ancien membre restant le devient ; sans aucun membre, le partenaire
  reste sans administrateur.
- La version des conditions reste 1.0 : elles ne sont pas encore en vigueur.

## Ce que j'ai décidé seul

- **Les instructions d'arrivée** des annonces (codes, accès au logement) sont effacées aussi ; elles n'étaient pas dans la liste.
- **Supprimer depuis la liste des utilisateurs**, à l'unité ou en lot, passait à côté de la fermeture du compte : ni annonces
  désactivées, ni e-mail. C'est maintenant le même processus que depuis la fiche.
- **Un compte récupéré** : l'autre membre d'un séjour encore en cours apprend qu'il est de nouveau joignable, comme après une
  suspension.
- **Supprimé par l'équipe**, une réservation sans réponse qui commence le jour même est annulée aussi, comme pour une suspension.
- **Les invitations de partenaires reçues** par le compte sont supprimées : elles portent son e-mail ou son numéro.
- **Le statut de ses annonces ne change pas** : hors des listes et sans réservation possible, leur fiche s'ouvre encore par un lien
  partagé, comme pour un compte suspendu.
- **Plus d'invitation à donner un avis** sur un séjour dont l'un des deux comptes est supprimé.

## Ce qui a été fait

- Un service vide le compte, chaque module y efface le sien ; la tâche de chaque nuit et le bouton « Vider le compte » l'appellent.
  Une erreur sur un compte le laisse entier et n'arrête pas les autres ; les fichiers sont supprimés après la base et repassés
  pendant 7 jours.
- Un seul processus de suppression, une migration (`2026_12_24_103000_add_emptied_at_to_users_table`), textes en trois langues,
  `docs/suppression-de-compte.md`, avec la ligne de cron à poser en production.
- Suite complète : 1 400 tests passent. Essai sur MariaDB avec deux comptes, annulé : seuls des messages s'ajoutent ; notes
  inchangées, aucune photo restante, page de réservation et fil au nom d'utilisateur.

## Ce que je n'ai pas vérifié

- Les écrans dans l'app et la fenêtre « Vider le compte » à l'œil : seules les réponses du serveur et les tests l'ont été.
- La suppression de vraies photos sur le disque : essayée sur des disques fictifs seulement.

## Ce qui reste en suspens

- La ligne de cron en production, et la migration au déploiement.
- L'avis de l'avocat : durée de conservation des achats, textes.
- L'e-mail de contact d'un partenaire reste au partenaire, même si c'est celui du compte vidé.
