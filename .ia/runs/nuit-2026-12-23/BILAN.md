# Nuit du 2026-12-23 — Stay (web)
Branche : nuit/2026-12-23 (depuis main@2c13f363)
État : terminée avec réserves

## Ce qui attend votre attention

1. **Relire et intégrer la branche.** Rien n'est poussé ni fusionné.
2. **Regarder les écrans** : ils n'ont pas été ouverts. À voir dans l'app : « Supprimer » avec une réservation acceptée, puis avec une
   demande en attente. Au back-office : « Application », onglet « Annonces ».
3. **Mise en production** : passer les migrations avant le nouveau code. L'effacement a besoin de la tâche planifiée du serveur. Dès la
   première nuit, il efface les annonces supprimées depuis plus de 12 mois.
4. **À décider** : si l'équipe corrige une adresse, les réservations terminées affichent aussi la nouvelle. Laissé ainsi.
5. **Non testé** : deux personnes qui agissent au même instant. L'une pourrait voir une erreur technique au lieu du message prévu.

## Fait

- Contrat `specs/2026-12-23-supprimer-ou-archiver-une-annonce.md`, en entier : `abc860ce`, `2f584c98`, `7e57477a` et le commit suivant.
- 1 460 tests passent ; après la dernière correction, les 951 tests des annonces, comptes et partenaires ont été relancés.
- Essai sur MariaDB, annulé ensuite.
- Vérification indépendante : non, puis oui après corrections (`01-qa-check-supprimer-ou-archiver.md`).

## Reste à faire

Rien dans ce contrat. Les notifications push restent de côté, à votre demande.

## Décidé seul

- La liste est dans le contrat, section « Ce que j'ai décidé seul ».
- La migration `130000` a été retouchée après son passage en local (prix copié des visites), avant tout commit. Les 17 visites locales
  ont le bon prix.
- Arbre non propre au départ : `storage/junit.xml` et `Modules/Partner/app/Listeners/AddPartnerToConversation.php`, laissés tels quels.

## Défauts trouvés

- Corrigés : la carte « Messages » et les filtres de lieu lisaient encore l'annonce ; une réponse ou une annulation tardive pouvait
  remplacer un refus ; des requêtes par ligne dans les avis et au back-office.
