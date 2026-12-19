# `2026-12-19` — Contact d'une réservation : le téléphone sur la page de l'autre, plus d'e-mail de contact
Remplacée en partie par : 2026-12-19-telephone-panneau-reservation-seulement.md (où le téléphone se voit)

- **Remplace** (en partie) : `2026-11-21-contact-offre.md` (l'e-mail de contact de l'offre),
  `2026-12-08-page-demande-membre-hote.md` (« les coordonnées de l'hôte restent dans Info de la discussion », qui
  n'existait plus).
- **Type** : décision
- **Question posée** : « est-ce que email et téléphone de contact respectent les contraintes d'affichages ? » ; constat :
  le téléphone et l'e-mail de l'annonce n'étaient affichés nulle part (plus d'« Info » dans la discussion d'une
  réservation) et ceux du client étaient coupés par l'app (une seule ligne sous un bloc qui s'ouvre). Puis : « ok pour le
  téléphone mais supprimer l'email de l'annonce. et le téléphone se voit une fois la réservation acceptée dans la
  réservation quand on clique sur client ou annonceur », « on affiche les 2 notes comme texte pas comme lien »,
  « enlever lien whatsapp sur téléphone et faire lien téléphone normal », « téléphone pas affiché en entier » (humain,
  chat du 2026-12-19).
- **Décision** :
  - **Plus d'e-mail de contact sur l'annonce** : retiré du formulaire de l'app et du back-office, ignoré à l'envoi ;
    l'e-mail n'est plus montré dans une réservation, ni de l'annonceur ni du client.
  - **Le téléphone, sur la page de l'autre** : une fois une réservation acceptée (ou terminée) entre eux, le client voit
    « Téléphone » sur la page de l'annonceur (celui de l'annonce de la plus récente, sinon celui de son compte), et
    l'annonceur sur celle du client (celui de son compte) ; en entier, au format international ; le toucher appelle
    (`tel:`). Avant l'acceptation, et pour tout autre membre, rien. Même un profil caché (le minimum) le montre.
  - **Les blocs « Client » et « Annonceur »** de la page d'une réservation : le nom seul, qui ouvre cette page en panneau.
  - **Dans ce panneau** (`?panel=1`) : les notes « comme client » et « comme annonceur » en texte, sans lien ; le
    téléphone garde son lien d'appel.
- **Motif** : comme les autres services (le téléphone partagé après l'engagement, dans les deux sens ; l'e-mail caché),
  la messagerie de l'app suffisant pour écrire ; le téléphone est ce qui sert le jour de l'arrivée.
- **Règles du profil** : elles s'appliquent toujours à cette page, réservation acceptée ou non — sa ville et son pays,
  son année de naissance, sa présentation selon ses réglages ; un profil caché donne le minimum, plus le téléphone.
- **Pas fait** : la colonne `offers.email` reste en base, sans lecture ni écriture (pas de migration destructive).
- **Portée** : serveur (`OfferForm`, back-office, `OfferService`, `RentalDomain`, `BookingThreadDetailsService`,
  `BookingSpaceMenu`, `MemberProfile`, `MemberController`, textes `member.phone` et `contact_help`) ; app
  (`MemberScreen` : un lien `tel:` d'une information s'ouvre par le téléphone), accordé par la demande.
- **Tranché par** : humain.
