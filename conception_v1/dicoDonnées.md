Table User
| Champ        | Type         | Null | Contraintes / règles                             | Exemple               |
| ------------ | ------------ | ---: | ------------------------------------------------ | --------------------- |
| `id`         | int          |  Non | PK, auto-incr                                    | `1`                   |
| `email`      | varchar(180) |  Non | Unique, format email                             | `agent@test.local`    |
| `roles`      | json         |  Non | Ex: `ROLE_USER`, `ROLE_VALIDATEUR`, `ROLE_ADMIN` | `["ROLE_VALIDATEUR"]` |
| `password`   | varchar(255) |  Non | Hash (bcrypt/argon2)                             | `$argon2id$...`       |
| `created_at` | datetime     |  Non | Date création (DateTimeImmutable)                | `2026-01-04 10:15`    |


Table Demande
| Champ              | Type         | Null | Contraintes / règles                                                     | Exemple                    |
| ------------------ | ------------ | ---: | ------------------------------------------------------------------------ | -------------------------- |
| `id`               | int          |  Non | PK, auto-incr                                                            | `12`                       |
| `titre`            | varchar(255) |  Non | 5–255 caractères (recommandé)                                            | `Accès VPN`                |
| `description`      | text         |  Non | Min 10 caractères (recommandé)                                           | `Besoin d'un accès VPN...` |
| `categorie`        | varchar(80)  |  Non | Valeurs libres (ou liste future via référentiel)                         | `Accès`                    |
| `priorite`         | varchar(20)  |  Non | Enum logique : `BASSE`, `NORMALE`, `HAUTE`, `URGENTE`                    | `HAUTE`                    |
| `statut`           | varchar(20)  |  Non | Enum logique : `BROUILLON`, `SOUMISE`, `EN_COURS`, `TERMINEE`, `REJETEE` | `SOUMISE`                  |
| `created_at`       | datetime     |  Non | Initialisé à la création                                                 | `2026-01-04 10:20`         |
| `updated_at`       | datetime     |  Oui | Mis à jour lors des actions (submit/assign/close/reject/priority/edit)   | `2026-01-04 11:02`         |
| `submitted_at`     | datetime     |  Oui | Renseigné à la soumission                                                | `2026-01-04 10:25`         |
| `closed_at`        | datetime     |  Oui | Renseigné si `TERMINEE` ou `REJETEE`                                     | `2026-01-04 12:10`         |
| `rejection_reason` | varchar(255) |  Oui | Obligatoire si `statut = REJETEE`                                        | `Demande incomplète`       |
| `created_by_id`    | int          |  Non | FK → `USER.id` (créateur)                                                | `1`                        |
| `assigned_to_id`   | int          |  Oui | FK → `USER.id` (valideur)                                                | `2`                        |

