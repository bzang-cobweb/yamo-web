Remplacée en partie par : 2026-12-09-avis-sans-conversation.md (le bouton mène à la page de la réservation)


# `2026-12-09` — L'e-mail d'invitation à un avis ouvre le fil des avis dans l'app

- **Type** : décision
- **Complète** : 2026-12-09-fil-avis-laisser-un-avis.md, 2026-12-09-conversation-avis.md
- **Question posée** : l'humain, dans le chat, le 2026-12-09, après l'usage des plateformes de location (l'alerte d'avis
  mène au formulaire en un geste) : « garder le bouton et ajouter le lien direct dans l'e-mail ».
- **Décision** :
  - Les deux invitations (`BookingReviewInvitation` au membre, `GuestReviewInvitation` au propriétaire) portent un bouton,
    « Laisser un avis » / « Laisser votre avis », à la place de la phrase « Ouvrez l'app pour… ».
  - Le bouton mène au fil « Avis » de la demande dans l'app, où « Laisser un avis » ouvre le formulaire selon la règle
    des avis : le fil marque l'alerte lue et montre le bouton seulement s'il est encore dû.
  - Le lien est en https (`/open/conversations/<uuid>`) : le serveur redirige vers `stay://conversations/<uuid>`
    (`App\Support\AppLink`, route `app.open`), parce que beaucoup de messageries retirent les liens qui ne sont pas en
    http(s). Chemin limité à `[A-Za-z0-9/._-]`, schéma fixe.
  - Sans fil des avis (cas théorique), la phrase d'avant reste. Le SMS est inchangé.
- **Décidé seul** : vers le fil plutôt que vers le formulaire : un formulaire ouvert seul, sans page derrière, n'a pas
  de retour sûr, et le fil dit si l'avis est encore à donner.
- **Pas vérifié** : l'ouverture par `stay://` dans une vraie build. Au simulateur, l'app tourne dans Expo Go (le
  schéma `stay` n'y est pas déclaré) et Safari refuse le certificat local ; vérifié avec le lien d'Expo Go
  (`exp://…/--/conversations/<uuid>`), qui ouvre bien le fil, et la redirection par le serveur (302 vers `stay://…`).
  Sans l'app installée, le lien ne mène nulle part.
- **Portée** : web (notifications, route, `AppLink`). Rien dans l'app.
