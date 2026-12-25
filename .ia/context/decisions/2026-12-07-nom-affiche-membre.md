# `2026-12-07` — Un membre s'affiche par son nom d'utilisateur, à défaut son prénom

Remplace (en partie) : 2026-11-21-demandes-nom-membre.md (le prénom et le nom du membre sur une carte),
2026-11-27-message-titre-prenom.md (le prénom en titre du panneau d'un message), 2026-11-25-fiche-publiee-par
(le prénom dans « Publié par »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « à l'exception des membres d'un partenaire, appliquer
  partout là où on affiche un membre son nom d'utilisateur à défaut son prénom ».
- **Ce qui est retenu** : un attribut `User::display_name` (le `name`, à défaut le `first_name`) sert partout où un
  membre est montré à un autre :
  - qui agit dans une notification et dans le calendrier (`ActorData`) ;
  - les textes des demandes (`BookingText` : « … a envoyé une demande ») ;
  - les cartes « Demandes » et réservations (`OfferRequestItem`, `BookingItem`) ;
  - les sous-titres « Accepter », « Refuser », « Inviter à noter », le champ « Membre » de « Répondre » ;
  - la ligne « Membre » du détail d'une demande ;
  - le titre du panneau d'un message, et le nom dans la notification d'un message sur une offre ;
  - la page publique d'un membre ;
  - « Publié par » sur la fiche ;
  - l'auteur d'un avis.
  La recherche des notifications et des avis cherche aussi dans le nom d'utilisateur.
- **Exceptions** : les membres d'un partenaire gardent « Prénom Nom » (`full_name`) :
  - la liste et le panneau des membres ;
  - la fiche du partenaire ;
  - les notifications du partenaire (« X a rejoint », « modifié par »).
- **Décidé seul** :
  - **Les salutations des e-mails** (« Bonjour Awa ») gardent le prénom : elles s'adressent au lecteur, elles ne
    montrent pas un membre aux autres.
    Confirmé par l'humain le 2026-12-25 : « ok pour les mails vu qu'ils sont adressés à la personne elle même » ; partout
    ailleurs dans les messages, le nom d'utilisateur, jamais le prénom.
  - **Restent aussi en « Prénom Nom »** : « Mes informations » et le back-office.
  - **Les initiales de l'avatar** restent celles du prénom et du nom.
- **Motif** : la demande.
- **Portée** : web seulement (`User`, `ActorData`, `PartnerResource`, formulaires, listes, notifications, ressources du
  module Offer). Rien dans l'app.
- **Corollaires** :
  - `name` est obligatoire et unique en base. Le repli sur le prénom ne sert donc que pour un nom d'utilisateur vide.
  - En local, aucun compte n'en est sans.
- **Tranché par** : l'humain (demande dans le chat)
