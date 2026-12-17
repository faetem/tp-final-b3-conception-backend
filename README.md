# API Infractions F1 — Symfony 7.4

API REST (JSON) sécurisée par JWT pour gérer les pénalités (points) et amendes (euros) distribuées aux pilotes et écuries de Formule 1.

## Membres du groupe

- _Prénom NOM_
- _Prénom NOM_

## Prérequis

- PHP >= 8.2 (extensions `pdo_mysql`, `openssl`)
- MySQL 8 (ou MariaDB compatible)
- Composer

## Installation

```bash
# 1. Configuration : copier le fichier d'exemple puis renseigner APP_SECRET,
#    JWT_PASSPHRASE et DATABASE_URL
cp .env.example .env

# Dépendances
composer install

# 2. Base de données : adapter DATABASE_URL si besoin dans .env
#    (par défaut : mysql://root:@127.0.0.1:3306/tp-final-b3)
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n

# 3. Données de test (écuries, pilotes, utilisateurs, infractions)
php bin/console doctrine:fixtures:load -n

# 4. Clés JWT (non versionnées)
php bin/console lexik:jwt:generate-keypair

# 5. Lancer le serveur
symfony serve        # ou : php -S 127.0.0.1:8000 -t public
```

## Comptes de test

| Email          | Mot de passe | Rôle        |
|----------------|--------------|-------------|
| admin@f1.com   | admin123     | ROLE_ADMIN  |
| user@f1.com    | user123      | ROLE_USER   |

## Authentification

Toutes les routes sont protégées par JWT, sauf la connexion.

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@f1.com","password":"admin123"}'
# => {"token":"eyJ..."}
```

Ensuite, envoyer le header `Authorization: Bearer <token>` sur chaque requête.

## Routes

| Méthode | Route                                     | Rôle   | Description |
|---------|-------------------------------------------|--------|-------------|
| POST    | `/api/login`                              | public | Connexion, renvoie un token JWT |
| GET     | `/teams`                                  | USER   | Liste des écuries avec moteur et pilotes |
| GET     | `/pilots`                                 | USER   | Liste de tous les pilotes |
| GET     | `/pilots/titulaires/{season}`             | USER   | Pilotes titulaires de la saison (ex. `2026`) avec leur écurie |
| PATCH   | `/teams/{teamId}/pilots/edit/{pilotId}`   | USER   | Modifier un pilote d'une écurie |
| POST    | `/penalty/add`                            | ADMIN  | Infliger une amende et/ou une pénalité à un pilote OU une écurie |
| GET     | `/penalty`                                | USER   | Liste des infractions, filtres `?team=`, `?pilot=`, `?date=YYYY-MM-DD` |

Les paramètres d'URL sont typés (`\d+`, `\d{4}`) : une valeur invalide renvoie `404`. Une mauvaise méthode HTTP renvoie `405`.

### Modifier un pilote — `PATCH /teams/1/pilots/edit/3`

```json
{ "firstname": "Enzo", "lastname": "Ricci", "start_date": "2023-03-05", "status": "titulaire", "team_id": 2 }
```

Tous les champs sont optionnels. Règles appliquées :
- 3 pilotes maximum par écurie ;
- 2 titulaires maximum par écurie ;
- un pilote suspendu ne peut pas changer de statut.

### Infliger une infraction — `POST /penalty/add` (ADMIN)

```json
{
  "pilot_id": 2,
  "race_name": "Grand Prix de Monaco",
  "description": "Conduite dangereuse",
  "date": "2026-05-24",
  "penalty_points": 3,
  "fine_amount": 5000
}
```

- `pilot_id` **ou** `team_id`, jamais les deux.
- `penalty_points` (1 à 12) et/ou `fine_amount` (euros).
- `date` est optionnelle (date du jour par défaut).
- Un pilote ne peut jamais dépasser 12 points d'infraction : une pénalité supérieure à ses points restants est refusée (`409`).

À l'ajout d'une infraction, `App\Service\PenaltyRegistryService` est déclenché automatiquement (listener Doctrine `prePersist`). Il retire les points de la licence du pilote, et si le pilote a **moins de 1 point**, il passe en statut **`suspendu`**.

## Codes HTTP

`200` OK, `201` créé, `400` requête invalide, `401` non authentifié, `403` rôle insuffisant, `404` ressource introuvable, `405` méthode non autorisée, `409` règle métier violée, `422` validation échouée, `500` erreur interne.

Les erreurs sont toujours renvoyées en JSON sans détail technique. Le détail est écrit dans les logs (`var/log/`).
