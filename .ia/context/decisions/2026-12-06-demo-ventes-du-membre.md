# `2026-12-06` — Démo : quatre ventes du compte de démonstration

Complète : 2026-12-06-demo-ventes-yaounde.md, 2026-12-06-vente-type-offre.md

- **Type** : décision
- **Question posée** : « ajouter des ventes en base locale pour awa ngono » (le compte de démonstration).
- **Ce qui est retenu** : le membre de démonstration publie, en plus de ses 20 logements, quatre offres de type « Vente » à ses adresses : un appartement à Bonapriso (négociable), une chambre à Akwa (non négociable), une maison à Bonamoussadi (négociable), un terrain titré à Bastos. Ajoutées par `DemoSeeder::memberSales` (rejouable, par titre), donc gardées après « reset booking » ; photos et période d'affichage comme les autres.
- **Motif** : demande de l'humain ; de quoi essayer « Mes offres », la fiche et le calendrier d'une vente depuis le compte de démonstration.
- **Portée** : `DemoSeeder` (`MEMBER_SALES`, `memberSales`), `DemoSeederTest`, `ResetBookingsCommandTest`.
- **Tranché par** : humain, 2026-12-06
