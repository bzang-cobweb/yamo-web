# `2026-12-23` — Un simple membre d'un partenaire lit tout et écrit, sans rien décider

- **Remplace** (en partie) : `2026-12-22-abonnement-au-partenaire.md` — un administrateur redevenu simple membre sortait des fils
  d'abonnement ; `2026-12-04-fil-abonnement-partenaire-a-part.md` — ce fil n'était lu que par les administrateurs.
- **Type** : décision
- **Question posée** : que voient les membres d'un partenaire, surtout quand son seul administrateur est suspendu ?
- **Réponse de l'humain** : « les membres doivent pouvoir tout lire mais ne peuvent poser aucune action à part écrire », une liste de
  sept points, « les membres ne voient que les informations », puis « Valider le contrat » (chat du 2026-12-23).
- **Ce qui est retenu** :
  - Il lit : informations, membres, validation, abonnement, en vedette, paiement, historique, statistiques.
  - Il écrit dans les trois fils et peut quitter le partenaire. Toute autre action lui est refusée, à l'écran et au serveur.
  - Seul un administrateur modifie les informations (inchangé, `2026-11-27-partenaire-modifier-admin.md`).
  - Un seul administrateur actif reste averti d'un paiement ou d'un rappel ; jamais un simple membre.
  - Au back-office, « Membre » ou « Administrateur » suit le nom de celui qui écrit.
- **Motif** : les membres suivent la vie du partenaire même sans administrateur disponible ; décider et payer restent aux administrateurs.
- **Portée** : partenaires seulement ; contrat `specs/2026-12-23-ce-que-peut-un-membre-d-un-partenaire.md`.
- **Corollaires** : `subscriptionReaders()` pour lire et écrire, `subscriptionOwners()` pour agir et être averti.
- **Tranché par** : humain.
