# `2026-12-05` — Page « Partenaires » : le slogan seul, plus la description à sa place

Remplace : 2026-11-24-mes-partenaires-slogan.md (en partie : la page « Partenaires »)

- **Type** : décision
- **Question posée** : « page partenaires enlever la description même s'il n'y a pas de slogan ».
- **Ce qui est retenu** : sous le nom d'une carte de la page « Partenaires » (`partner.all`), le slogan seul ; sans slogan, rien (plus la description). Même règle que « Mes partenaires » et la page du partenaire (`Partner::slogan()`) ; `Partner::cardLine()` est retirée. La recherche par description reste.
- **Motif** : demande de l'humain ; servi, aucune version de l'app.
- **Corollaires** : `PartnerApiTest::test_the_list_is_searched_by_name_or_description_in_every_language`.
- **Tranché par** : humain, 2026-12-05
