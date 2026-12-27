# UTT-LOKO — Département ITER : Système Web d'Évaluation des Enseignements

Application **Laravel 13** d'évaluation anonyme des enseignements pour le département **ITER** (*Informatique, Télécommunications, Électronique et Réseaux*) de l'**UTT-LOKO**, conforme au référentiel **CAMES** et à la loi ivoirienne **n° 2013-450**.

## Organisation du dépôt

- **Racine (`/`)** : application Laravel 13 (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`).
- **`documentation_projet/`** : spécifications maîtres (`.md`, `.pdf`), dossier de conception UML (`CONCEPTION_UML_LARAVEL_UTT_LOKO_ITER.*`, `conception_uml/`), questionnaire directeur (`.docx`, `.pdf`, `.md`), référentiel et jeux de données CSV (`donnees_seeders_laravel/`), emplois du temps et recherches.
- **`ancien_projet_flask/`** : archive de l'ancien prototype Python / Flask, de ses environnements et des anciens documents V1 / DevOps.

## Prérequis PHP (XAMPP)

Activer les extensions `gd` (PDF DomPDF) et `zip` (import / export Excel OpenSpout) dans `C:\xampp\php\php.ini` en retirant le `;` devant :

```ini
extension=gd
extension=zip
```

## Base de données (XAMPP / phpMyAdmin)

L'application utilise **MariaDB / MySQL** en local (`DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=utt_loko_iter_eval`, `DB_USERNAME=root`).

- Interface phpMyAdmin : `http://localhost/phpmyadmin` → base **`utt_loko_iter_eval`** (`23` tables métier + `migrations`, sans table `etudiants`).
- Les tests automatisés PHPUnit (`phpunit.xml`) s'exécutent sur SQLite en mémoire (`:memory:`) afin de ne jamais altérer la base MariaDB locale.

## Lancement manuel

1. Démarrer **MySQL / MariaDB** dans le panneau de contrôle XAMPP.
2. Lancer le serveur Laravel depuis la racine du projet :

```powershell
php artisan serve
```

3. Accès :
   - Urne étudiante (jetons anonymes à usage unique) : `http://127.0.0.1:8000/evaluer`
   - Administration (RBAC) : `http://127.0.0.1:8000/login`
   - Comptes back-office : `direction.iter`, `admin.scolarite`, `resp.info`, `resp.imt`, `resp.eea`, `ciaq.utt` (mot de passe initial défini par `UTT_INITIAL_ADMIN_PASSWORD` dans `.env`).

## Commandes utiles

```powershell
# Installer ou reconstruire la base MariaDB avec les données 2026-2027
php artisan migrate:fresh --seed

# Compiler les assets Vite (Tailwind v4, Alpine.js, Chart.js)
npm run build

# Vérifier le style PHP et exécuter les tests automatisés
php vendor/bin/pint --test
php artisan test
```
