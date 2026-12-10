# `2026-12-10` — Le fil d'une demande : les dates dans le sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « dans le fil pour une demande ajouter les date au
  sous-titre de la page ».
- **Décision** : sous le titre de la barre du fil d'une demande, le type et ses dates : « Séjour du 29 déc. 2026 au
  2 janv. 2027 », « Visite le 11 déc. 2026 ». « Demande · » est retiré pour que les dates tiennent sur la ligne
  (l'humain : « Retirer « Demande · » ») ; la pastille de l'étape dit déjà que c'est une demande.
- **Motif** : la demande.
- **Portée** : serveur seulement (`BookingThreadDetailsService`, `type_label`). Le texte `booking.thread_type` n'est plus servi ici.
- **Tranché par** : l'humain.
