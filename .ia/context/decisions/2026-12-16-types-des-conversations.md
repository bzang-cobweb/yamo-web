# `2026-12-16` — Le sujet d'une conversation par son type court

- **Type** : décision
- **Question posée** : « faire un morph map dans user_subscriptions », puis « annule-la et fais-le plutôt pour
  conversations » ; « types propres aux conversations » (humain, chat du 2026-12-16).
- **Décision** : `conversations.subject_type` garde un type court — `booking`, `offer_question`, `offer`, `partner`,
  `pack` — à la place du nom de la classe. Propre aux conversations : pas de morph map Laravel, qui aurait changé le type
  du modèle partout (`media`, `user_subscriptions`) ; ces tables gardent le nom de classe. `user_subscriptions` ne
  reçoit pas de morph map : son morph disparaîtra quand les partenaires passeront par `subscription_packs`. Le fil
  d'abonnement d'un partenaire passera alors sur son pack (`pack`) ; `partner` reste pour sa validation.
- **Mécanisme** : chaque module déclare ses sujets (`Conversation::subjectType()`), `Conversation::typeOf()` donne le
  type à écrire ou à chercher (`ConversationService`, `HasConversation::conversations()` en `hasMany` avec
  `withAttributes`, les requêtes sur `subject_type`) ; `Conversation::getActualClassNameForMorph()` et
  `ConversationSubject` (chargement groupé) le résolvent. Migration `2026_12_24_100700_conversation_subject_types`,
  réversible.
- **Portée** : serveur seulement, migration de données ; tests `ConversationSchemaTest`, `ConversationConcurrencyTest`.
- **Tranché par** : humain.
