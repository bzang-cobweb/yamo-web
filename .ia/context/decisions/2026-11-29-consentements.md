# `2026-11-29` — Les accords du membre : ce qui est demandé, ce qui est par défaut

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « faire tous les points que nécessite cette application,
  même les textes juridiques faire une proposition », puis « l'app n'est pas encore disponible, je suis sur la première
  version », puis « fais tout ».
- **Ce qui est retenu** :
  1. **Communications commerciales** : les notifications « Offres » et « Nouveautés » sont désactivées par défaut
     (`NotificationSettings`). Le membre les active lui-même.
  2. **Conditions d'utilisation et politique de confidentialité** :
     - Textes **proposés** en fr, en et de (`resources/legal/{langue}/{terms,privacy}.md`), version 1.0. Les champs
       `[À COMPLÉTER]` (éditeur, adresse, contact, hébergeur, droit applicable) restent à remplir. **Les textes doivent
       être relus par un juriste avant la publication.**
     - Pages publiques `GET /legal/{terms|privacy}?lang=` (route `legal.show`). La version vient de `config('legal.version')`
       (`LEGAL_VERSION`, 1.0 par défaut).
     - Inscription : case obligatoire `accept_terms`, avec les deux textes en liens sous le formulaire. Le compte garde
       `terms_version` et `terms_accepted_at`.
     - Profil, sous-menu « Confidentialité » : « Conditions et confidentialité » rappelle la version acceptée et sa date,
       avec les deux liens.
     - Une action sous un formulaire peut porter une `url` : l'app l'ouvre dans son navigateur (`expo-web-browser`).
     - **Reporté** : redemander l'accord quand la version change. Il n'y a pas encore de comptes à reprendre.
  3. **Pièce d'identité** : une case obligatoire `identity_consent` dit à quoi sert la pièce, que seule l'équipe la voit
     et qu'elle est effacée 30 jours (`auth.account_deletion.grace_days`) après la suppression du compte. La première
     date d'accord est gardée (`identity_consented_at`).
  4. **Coordonnées dans une demande** : le téléphone et l'e-mail de l'autre membre ne sont montrés qu'une fois la demande
     acceptée (ou terminée). Avant, une ligne le dit.
  5. **Adresse du logement** : `address_visibility`, au choix « Toujours », « Après une demande acceptée » (défaut) ou
     « Jamais ». La ville reste toujours visible. `show_address` est tenu à jour pour l'existant.
  6. **Calendrier** : « Montrer les dates occupées » (`show_taken_dates`), par offre, activé par défaut. Désactivé, le
     calendrier de demande ne grise aucune date ; la demande reste refusée sur une date prise.
  7. **Photothèque** : le texte d'autorisation (`app.json`) cite la photo de profil, les photos des logements et la
     pièce d'identité.
- **Motif** : la demande. Ces accords sont ceux qu'attend une app de location entre particuliers (protection des données
  en Suisse et dans l'UE, stores d'Apple et de Google). Les défauts retenus sont les plus protecteurs.
- **Portée** : web (modules Auth et Offer, `app/Support/LegalDocuments.php`, `routes/web.php`, `resources/legal/`,
  `config/legal.php`, paquet form) et app (`FormActions`, cadre des pages du profil, `app.json`).
- **Corollaires** : changer un texte juridique de façon importante demande de passer `LEGAL_VERSION` à la version
  suivante, et alors de construire la nouvelle acceptation reportée au point 2.
- **Tranché par** : l'humain (validation du plan dans le chat)
