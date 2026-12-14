# `2026-12-14` — Fil d'un partenaire : une personne touchée ouvre son panneau de membre, sans actions

- **Type** : décision
- **Question posée** : « personne dans les fils partenaire affiche le même panel que membres mais sans les actions »
  (humain, chat du 2026-12-14).
- **Décision** : dans le fil d'un partenaire, toucher le nom d'un membre ouvre, dans un panneau, le même contenu que
  depuis la liste « Membres » (photo, nom, « Depuis le … », téléphone et e-mail qui ouvrent l'appel et l'e-mail), sans
  « Attribuer / Retirer rôle administrateur » ni « Retirer membre », même pour un administrateur. Un auteur qui n'est
  pas membre, ou un lecteur qui n'en est pas un (l'équipe du back-office), garde le comportement d'avant (sa page de
  membre ; le back-office, aucune page).
- **Mécanisme** : le formulaire servi `partner.member.card` (`PartnerMemberCardForm`, sous-classe de
  `PartnerMemberForm` sans actions) ; le sujet d'une conversation sert le lien de chaque auteur
  (`Conversable::conversationActorLink`, `null` par défaut : la page de membre) ; l'app ouvre tout lien de formulaire
  servi (`/profile/{form}?record=`) du fil dans le panneau des formulaires.
- **Motif** : un membre du partenaire voit déjà ces coordonnées dans « Membres » ; les gérer reste dans « Membres ».
- **Portée** : serveur — `PartnerMemberForm`, `PartnerMemberCardForm`, `Conversable`, `HasConversation`, `Partner`,
  `ConversationPage`, `ActorData::isBackOffice`, tests. App — `NotificationDetailScreen.go()` (accord : demande explicite
  de l'humain), test.
- **Corollaires** : le panneau du profil (`MemberSheet`) reste pour les autres fils.
- **Tranché par** : humain.
