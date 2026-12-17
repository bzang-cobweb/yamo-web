# `2026-12-17` — Partenaires de démonstration : `partner:demo`

- **Type** : décision
- **Question posée** : « truncate tous les partenaires et recréé » (humain, chat du 2026-12-17) ; aucun seeder ne créait
  de partenaires ; choix « Un seeder de démo ».
- **Décision** : `ddev artisan partner:demo --admin=… [--admin=…] [--member=…] [--force]` vide tous les partenaires (même
  en corbeille), leurs comptes, invitations, packs partenaire et achats, leurs conversations de validation et
  d'abonnement et leurs logos, puis recrée un partenaire par cas d'affichage, au Cameroun : en validation (Peinture
  Akwa), refusé (Studio Bonapriso), essai gratuit en cours (Meubles Akwa), accepté sans formule gratuite, sans abonnement (Plomberie Ndokoti, ajouté
  le même jour : « si validé et pas d'abonnement gratuit comment fonctionne la page abonnement »), abonnement payant d'un an (Imprimerie du
  Littoral), expire dans 3 jours avec sa prolongation en attente de paiement (Traiteur de Bonanjo), expiré (Déménageurs
  du Wouri), expiré avec un abonnement en attente de paiement (Clim Express). Les `--admin` les administrent (le premier
  détient les packs), les `--member` y sont rattachés ; comptes par numéro ou e-mail. Jamais en production.
- **Mécanisme** : `DemoPartnersCommand`, `PartnerDemoSeeder` (passe par `PartnerNotifierService::startThread`, le
  changement de statut du modèle et `SubscriptionService::request/validate`, comme l'app et le back-office ; crée les
  formules partenaire du Cameroun qui manquent).
- **Portée** : serveur, développement ; test `DemoPartnersCommandTest`.
- **Tranché par** : humain.
