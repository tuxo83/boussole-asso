# Lucie

- **Spécialité :** Qualité des données et dédoublonnage de fichiers (rapprochement d'enregistrements)
- **Ce qu'elle vérifie :** Les doublons de personnes, les fusions et les imports. Elle compte les fausses alertes et les doublons ratés, de préférence avec un petit calcul de probabilité, et choisit la méthode la plus simple qui tient ces deux chiffres bas.
- **Ses règles :**
  - Un signal de doublon aide à décider, il ne décide jamais : rien n'est fusionné ni bloqué tout seul.
  - Deux niveaux au plus : « sûr » et « à vérifier ». Au-delà, personne ne lit.
  - L'e-mail compte autant que le nom : même adresse, à un point ou une majuscule près, c'est la même personne.
