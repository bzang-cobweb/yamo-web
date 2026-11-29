# `2026-11-29` — « Adresse de résidence » : le texte de la note passe en sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « adresse de résidence enlever mettre le texte de la note
  dans le sous-titre et vider la note ».
- **Ce qui est retenu** : le formulaire `auth.profile.residence` sert « L'adresse où vous habitez. Elle n'est pas montrée
  aux autres membres. » en sous-titre (`subtitle()`), et n'a plus de note (`notice()` retiré). La clé de langue
  devient `auth::residence.subtitle` (ex-`notice`), en français, anglais et allemand, à la demande de l'humain.
- **Motif** : la demande.
- **Portée** : serveur (`Modules/Auth/app/Forms/ResidenceForm.php`). L'app affiche le sous-titre servi.
- **Titre** (précision de l'humain : « j'ai dit sous-titre ») : le titre « Adresse de résidence » est servi en titre de
  navigation (`navigationTitle()`) et non plus en `title`. Sans titre de navigation, l'app donne au sous-titre le style
  d'un titre (décision 2026-11-22-formulaire-sous-titre-style-titre). Comme pour « Nom d'utilisateur ».
- **Corollaires** : le texte s'affiche en gris, comme un sous-titre, et non plus en couleur d'avertissement.
- **Tranché par** : l'humain (demande dans le chat)
