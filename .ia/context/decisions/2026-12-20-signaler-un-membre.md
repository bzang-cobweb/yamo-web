# `2026-12-20` — Signaler un membre, depuis sa page et son panneau

- **Type** : décision
- **Question posée** : « page profil membre ajouter lien signaler » ; choix : un formulaire enregistré pour l'équipe dans
  le back-office, le lien sur la page et le panneau ; puis « enlever le motif faux profil » (humain, chat du 2026-12-20).
- **Décision** :
  - **Le lien** « Signaler », discret (gris souligné), en bas de la page d'un membre et du panneau ouvert depuis une
    réservation, pour un autre compte connecté ; jamais sur son propre profil.
  - **Le formulaire** (`member.report`, dans un panneau) : le nom du membre sous « Signaler », dans la barre (« mettre nom
    membre comme sous-titre du panel »), ce qui se passera (l'équipe examine, le
    membre n'en sait rien), un motif obligatoire (comportement inapproprié, fraude ou arnaque, contenu inapproprié,
    autre), un message obligatoire (« message obligatoire ») de 1000 caractères au plus ; « Envoyer le signalement », puis « Merci, votre signalement a été
    transmis à l'équipe. ».
  - **Le back-office** : « Signalements » (groupe « Accès »), ceux à traiter par défaut, leur nombre dans le menu ; la
    liste dit la date, le membre signalé, qui signale, le motif, le statut, et chaque ligne ouvre son détail (« enlever la
    colonne message et le lien marqué traité de la liste, ouvrir une page de détail avec liens sur les 2 membres ») : les
    deux membres vers leur fiche, le message, qui l'a traité et quand, « Marquer traité » en haut ; lus avec la permission de voir les comptes, traités avec celle de les
    modifier ; le super administrateur a tous les droits, comme partout (« le super admin n'est pas un droit […] doit
    tout voir et faire ») ; pour les autres, ils ne se créent pas là ; ils se suppriment depuis leur page ou à plusieurs depuis la liste, avec la
    permission de supprimer des comptes (« ajouter la suppression »).
- **Mécanisme** : table `member_reports` (migration additive), `MemberReport`, `MemberReportReasonEnum`,
  `MemberReportForm`, `POST /api/v1/members/{member}/report` (10 par minute), `MemberReportPolicy`,
  `MemberReportResource` ; la page d'un membre sert `report` ; l'app l'affiche (`MemberProfileView`).
- **Pas fait** : pas d'e-mail ni de notification à l'équipe, seulement le nombre dans le menu du back-office.
- **Portée** : serveur (module Auth, `MemberController`) et app (`MemberScreen`, types), accordé par la demande ; tests
  `MemberApiTest`, `MemberReportResourceTest`, `MemberScreen.test`.
- **Tranché par** : humain.
