# `2026-12-01` — Le nom de l'application n'est jamais écrit en dur

- **Type** : décision
- **Modifie** (textes juridiques et documentation de l'API) : `2026-12-01-textes-et-accueil-stay.md`.
- **Question posée** : demande de l'humain dans le chat, le 2026-12-01 : « commite aussi le renommage des textes mais
  le nom ne doit pas être en dur ».
- **Réponse** :
  - Conditions d'utilisation et politique de confidentialité (`resources/legal/*/`) : le nom s'écrit `:app`, rempli
    par `config('app.name')` quand `LegalDocuments::markdown()` lit le texte, comme dans les fichiers de langue.
  - Documentation de l'API (`config/scramble.php`) : titre et description tirés de `APP_NAME`.
- **Motif** : la demande ; changer `APP_NAME` doit suffire à renommer tout ce qu'un membre lit, sans relivrer de texte.
- **Portée** : tout texte servi qui nomme l'application. Restent écrits : les commentaires du code et les décisions,
  qui ne sont pas lus par les membres ; le mot anglais « Stay » au sens de « séjour » (`Modules/Offer/lang/en`), qui
  n'est pas le nom.
- **Corollaires** :
  - Un nouveau texte qui nomme l'application utilise `:app` (fichiers de langue, textes juridiques) ou
    `config('app.name')`.
  - Le test `LegalConsentTest::test_the_documents_name_the_application_from_its_setting` vérifie les six textes.
  - La version des textes juridiques (`legal.version`) n'est pas relevée : le fond ne change pas.
- **Tranché par** : humain (la demande) ; le marqueur `:app`, par la session.
