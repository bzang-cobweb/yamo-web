Remplacée en partie par : 2026-11-28-profil-pages.md (tous les pays et leurs régions)

# `2026-11-28` — Adresse de résidence : le pays, la région qui en dépend, le NPA facultatif

- **Type** : décision
- **Remplace en partie** : 2026-11-27-adresse-de-residence (champs : région du seul pays courant, NPA obligatoire)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », point 5
  (`auth.profile.residence`, `auth.profile.emergency-contact`) ; « l'édition ne fournit pas les données ».
- **Ce qui est retenu** :
  - `auth.profile.residence` : `country_id` en premier (select cherchable des pays actifs, obligatoire ; défaut : le
    pays de la résidence, sinon le pays courant), puis rue, NPA facultatif, `region` (les régions actives de tous les
    pays actifs, `depends_on: country_id`, `visible_when` : tout pays offert, obligatoire), ville, indications ;
  - un NPA vide est enregistré vide (`addresses.zip` reste non nul : aucune migration) ;
  - l'édition préremplit chaque champ, la région enregistrée faisant toujours partie des options même hors du pays
    courant.
- **Décidé seul (mode nuit)** :
  - cause retenue du défaut « champs vides » : la région enregistrée hors du pays courant n'avait pas d'option, et
    sans pays courant (plusieurs pays actifs, pas d'en-tête) le formulaire répondait 422 ; le formulaire ne dépend plus
    du pays courant. Aucun autre défaut serveur trouvé : prouvé par `ResidenceApiTest` (résidence au Cameroun, espace
    suisse) et `EmergencyContactApiTest` (contact suisse, espace camerounais) ;
  - le contact d'urgence ne reçoit pas de champs d'adresse (la demande recopiait le paragraphe de la résidence) ;
  - libellé de la région : celui du pays de la résidence, sinon du pays courant (décision 2026-11-25-region-label-partout) ;
  - « Mes adresses » (`auth.address`) garde ses champs : seul le formulaire de la résidence change.
- **Motif** : une résidence peut être hors du pays où l'on navigue.
- **Portée** : module Auth (`ResidenceForm`, `UserAddressForm` : champs `streetField`, `cityField`,
  `indicationField` partagés, `UserAddressService::saveResidence`), tests `ResidenceApiTest`,
  `EmergencyContactApiTest`.
- **Corollaires** : la liste des régions servie couvre tous les pays actifs (taille du formulaire).
- **Tranché par** : session de nuit
