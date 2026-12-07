# `2026-12-07` — Le pays revient dans l'adresse ; la région est facultative partout sauf pour une offre

Remplace : 2026-11-25-adresse-sans-pays.md (l'adresse n'a plus de pays à elle, la région obligatoire)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « La région n'est plus obligatoire dans la saisie de l'adresse de résidence » (« La rendre facultative ») ;
  - puis, une fois établi qu'une adresse sans région perdrait son pays : « Il faut mettre le pays dans l'adresse et
    rendre la région facultative partout sauf pour l'offre ».
- **Ce qui est retenu** :
  - **Migration `2026_12_17_110000_add_country_back_to_addresses`** :
    - `addresses.country_id` revient, obligatoire, et chaque adresse prend le pays de sa région ;
    - `region_id` devient facultatif ;
    - l'unicité porte sur le pays, la région et l'empreinte ;
    - le retour arrière est refusé s'il reste une adresse sans région.
  - **`Address`** :
    - `country()` devient un `BelongsTo` et `inCountry` filtre sur `country_id` ;
    - avec une région, le pays est toujours celui de la région, posé à l'enregistrement ;
    - `Country::addresses()` devient un `HasMany`.
  - **`AddressService`** :
    - retrouve une adresse par pays, par région (ou absence de région) et par empreinte ;
    - `countryOf()` donne le pays de la région, sinon `country_id`.
  - **Facultative** :
    - dans « Adresse de résidence » (son pays est celui choisi) ;
    - dans une adresse du compte (son pays est le pays courant) ;
    - au back-office : la fiche d'un pays (ce pays) et les adresses d'un utilisateur (un champ « Pays », obligatoire
      sans région).
  - **Obligatoire pour une offre** : rien ne change dans ses formulaires (app et back-office).
- **Motif** : une adresse de résidence peut se trouver dans un pays sans régions connues, ou être saisie sans elle.
  Sans pays dans l'adresse, elle perdrait son pays.
- **Décidé seul** :
  - **Supprimer une région supprime toujours ses adresses** : le comportement est inchangé.
  - **La règle d'unicité du back-office** tient compte du pays.
  - **Ce qui suit `address.country`** : « Ville, Pays » de la résidence dans le menu, et la politique d'une adresse du
    compte (pays courant).
- **Portée** : web (Location : migration, `Address`, `Country`, `AddressService`, `UniqueAddress`, back-office ; Auth :
  `ResidenceForm`, `UserAddressForm`, `UserAddressService`, `UserAddressPolicy`, `ProfileMenuKey`, back-office ;
  tests). Rien dans l'app : le champ n'est plus marqué obligatoire, l'app suit.
- **Tranché par** : l'humain
