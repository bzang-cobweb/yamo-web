# `2027-01-01` — Trois motifs pour un avis

- **Type** : décision
- **Demande de l'humain** : « motif d'un avis a-t-on besoin de fraude ou arnaque, comportement inapproprié ? », puis « Retirer les deux ».
- **Ce qui est retenu** : pour un avis ou sa réponse, « Contenu inapproprié », « Informations fausses » et « Autre » ; en signalant comme en retirant au back-office.
- **Motif** : « Comportement inapproprié » et « Fraude ou arnaque » visent une personne, pas un texte ; on signale alors le membre.
- **Corollaires** : les deux restent pour un membre, « Fraude ou arnaque » pour une annonce ; un avis déjà retiré avec l'un d'eux garde son motif.
- **Portée** : `MemberReportReasonEnum::reviewOptions()`, `ReviewReportForm`, `ReviewActions`, `ViewMemberReport`.
- **Tranché par** : l'humain.
