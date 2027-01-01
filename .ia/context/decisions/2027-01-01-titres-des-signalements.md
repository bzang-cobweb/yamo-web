# `2027-01-01` — Les titres d'un signalement disent ce qui est signalé

- **Type** : décision
- **Demande de l'humain** : « titre du panel signaler un avis (adapter pour signaler une annonce, signaler un membre, une réponse d'un avis) et enlever avis du sous-titre » ; « dans le fil signalement, titre du panel: signalement . avis/réponse avis/annonce/membre . motif et en sous-titre du panel: titre de l'annonce pour annonce et nom du membre pour les autres ».
- **Ce qui est retenu** : « Signaler un avis », « une réponse », « une annonce », « un membre », avec le nom seul en sous-titre (le titre pour une annonce) ; l'avis ou la réponse signalé n'y est rappelé que par son texte, sans auteur ni note (« juste le commentaire comme avant »), dans un champ à lire seulement au-dessus du motif (« mettre l'avis à signaler dans un textarea en lecture seule ») ; fil « Signalement · Réponse avis · Informations fausses ».
- **Motif** : le titre suffit à savoir de quoi l'on parle.
- **Corollaires** : ce champ n'est ni envoyé ni validé, et n'a pas de compteur ; un avis sans commentaire n'en a pas ; dans l'app, tout champ long en lecture seule garde son cadre, à la différence des autres champs (`2026-11-27-lecture-seule-sans-fond`) ; sur un téléphone, le titre du fil le plus long se coupe à la fin du motif.
- **Portée** : `ReviewReportForm`, `MemberReportForm`, `OfferReportForm`, `MemberReport::kind()`, `TextareaField` (app).
- **Tranché par** : l'humain.
