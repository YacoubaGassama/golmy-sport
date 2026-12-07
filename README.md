# Golmy Sport

Digitalisation du sport à Golmy : tournois, joueurs, licences, feuilles de match, diplômes et équipe nationale.
Cahier des charges : « Digitalisation du sport Golmy v2.1 ».

- **Administration** (commission sportive) : `/admin`, faite avec Filament 5.
- **Pages publiques** (sans compte) : à venir, en Blade, Livewire et Tailwind.

## Technique

| Couche | Choix |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3 minimum) |
| Base de données | MySQL 8 ou MariaDB |
| Administration | Filament 5 (Livewire 4) |
| Tests | PHPUnit (SQLite en mémoire) |

## Installation (poste de développement)

Il faut PHP 8.3 ou plus récent, Composer, Node.js et MySQL/MariaDB (par exemple celui de XAMPP).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Dans `.env`, renseignez la base (`DB_*`) et le premier administrateur (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`).
Créez ensuite la base `golmy_sport` (utf8mb4), puis :

```bash
php artisan migrate --seed   # tables + administrateur (+ données de démo en local)
php artisan storage:link     # photos des joueurs et logos
php artisan serve
```

Ouvrez http://localhost:8000/admin et connectez-vous avec le compte défini dans `.env`.

En local (`APP_ENV=local`), le seeder ajoute des données de démonstration :
- une saison et 3 terrains ;
- 8 équipes et 120 joueurs ;
- un tournoi aux inscriptions ouvertes, avec les 8 équipes inscrites (2 poules de 4).

Pour l'essayer : clôturez les inscriptions, démarrez le tournoi, puis onglet « Matchs » → « Générer le calendrier ».

## Tests

```bash
php artisan test
```

## Organisation du code

```
app/
├── Enums/                 Statuts et listes (catégories, formats, statuts de tournoi, de licence…)
├── Exceptions/            BusinessRuleException : violation d'une règle de gestion (message en français)
├── Models/                Modèles Eloquent ; les règles de gestion y sont appliquées
├── Filament/
│   ├── Concerns/          ShowsBusinessRuleErrors : affiche les règles violées en notification
│   └── Resources/         Écrans d'administration (joueurs, équipes, tournois, terrains, saisons, administrateurs)
├── Services/
│   ├── Calendar/          Génération du calendrier (RoundRobin, CalendarGenerator) et phase finale (KnockoutGenerator)
│   └── Standings/         Classements de poule (StandingsCalculator)
database/migrations/       Tables du §14 du cahier des charges, avec leurs contraintes
tests/Feature/             Tests des règles de gestion et des écrans
```

## Règles de gestion appliquées

| Règle | Où |
| --- | --- |
| RG1 : doublon de joueur signalé (nom + date de naissance ou téléphone) | `Player::possibleDuplicates`, confirmation obligatoire à la saisie |
| RG2 : un joueur dans une seule équipe par tournoi | Contrainte unique `roster_entries (tournament_id, player_id)` + message clair |
| RG3 : effectif entre le minimum et le maximum | Ajout bloqué au maximum ; démarrage du tournoi bloqué si un effectif est hors limites |
| RG4 : inscription seulement si les inscriptions sont ouvertes | `Registration` (création) |
| RG5 : pas de chevauchement sur un terrain ni pour une équipe | `Game::findConflict` (durée de match du tournoi, terrains partagés entre tournois) + contrainte unique en base ; une équipe joue au plus un match par jour à la génération |
| RG6 : barème des points par tournoi | `StandingsCalculator` |
| RG7 : départage (points, différence, buts marqués, confrontation directe, puis ordre alphabétique) | `StandingsCalculator` |
| RG8 : forfait = défaite 3-0 | `Game::recordForfeit` |
| RG9 : tournoi clôturé non modifiable | `Tournament` (mise à jour bloquée), formulaires en lecture seule |
| RG10 : téléphone et date de naissance jamais publics | `#[Hidden]` sur `Player` |
| RG12, RG14, RG16, RG18 : unicités | Contraintes uniques en base (numéros de licence, badge, diplôme, maillot…) |

## Avancement

| Sprint | Contenu | État |
| --- | --- | --- |
| S1 | Socle Laravel + Filament, toutes les tables, connexion admin (CU-A1), joueurs (CU-A2), équipes et effectifs (CU-A3), tournois (CU-A4), inscriptions et poules (CU-A5), administrateurs (CU-A9) | Fait |
| S2 | Calendrier automatique et déplacement des matchs (CU-A6, RG5), scores et forfaits (CU-A7, RG6–RG8), classements, phase finale (tableau, tours suivants, finale et 3e place), clôture avec vainqueur (CU-A8) | Fait |
| S3 | Pages publiques (CU-P1 à P5) | À faire |
| S4 | Licences, badges, vérification par QR code (CU-A10, A11, P6) | À faire |
| S5 | Feuille de match, homme du match, diplômes (CU-A12 à A14) | À faire |
