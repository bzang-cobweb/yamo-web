# RETEX — nuit du 2026-11-28 (deuxième)

- Ce qui a marché : l'API écrite d'abord dans le contrat a laissé le serveur et l'app avancer en parallèle sans écart
  de clés (vérifié par le qa-check et contre l'API locale).
- Deux fois de suite (nuits du 27 et du 28) : un paragraphe recopié dans la demande (résidence → contact d'urgence ;
  « téléphone » deux fois). Règle candidate : quand un paragraphe de demande est la copie d'un autre et ne s'applique
  pas à son objet, ne garder que ce qui s'y applique et le dire au contrat.
- Deux fois : `openapi.json` non régénérable (erreurs antérieures). À traiter de jour.
- Règle domiciliée : « formulaire sans bouton » est dans le paquet form (`Form::hidesSubmit()`), pas dans chaque écran ;
  le lien « Envoyer un nouveau code » est un composant partagé (`ResendCodeLink`) au lieu de deux copies.
