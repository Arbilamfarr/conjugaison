# Conjugue

« Je conjugue bien, j'écris mieux » : plateforme de conjugaison (verbes des 1er et 2e groupes au présent)
pour la 5e année primaire, avec un espace élève et un espace enseignant.

Ce guide explique comment démarrer l'application **de A à Z** sur un ordinateur Windows.
Les commandes se tapent dans **PowerShell**.

## 1. Logiciels à installer (une seule fois)

| Logiciel | Version | Où le trouver |
|---|---|---|
| PHP | **8.4.1 ou plus récent** | https://php.new ou https://windows.php.net |
| Composer | 2 | https://getcomposer.org/download/ |
| MySQL | 8 | https://dev.mysql.com/downloads/installer/ |

Le plus simple pour PHP et Composer ensemble : ouvrir PowerShell et lancer

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Pendant l'installation de MySQL, notez le **mot de passe de l'utilisateur root**.

Fermez puis rouvrez PowerShell, et vérifiez :

```powershell
php -v
```

```powershell
composer -V
```

PHP doit avoir les extensions `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo` et `zip`.
La liste des extensions actives s'affiche avec `php -m`. S'il en manque une, ouvrez le fichier `php.ini`
(son chemin est donné par `php --ini`) et retirez le `;` devant la ligne `extension=...` correspondante.

> XAMPP fournit souvent un PHP trop ancien : vérifiez la version avec `php -v`.

## 2. Décompresser le projet

Décompressez le fichier ZIP (par exemple dans `C:\projets`), puis placez-vous dans le dossier :

```powershell
cd C:\projets\conjugaison
```

## 3. Installer les bibliothèques

Une connexion Internet est nécessaire. Le dossier `vendor` est créé à cette étape.

```powershell
composer install --no-dev
```

Node.js et npm ne sont **pas** nécessaires.

## 4. Créer le fichier de configuration

```powershell
copy .env.example .env
```

```powershell
php artisan key:generate
```

Ouvrez le fichier `.env` avec le Bloc-notes et renseignez votre accès MySQL :

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=conjugaison
DB_USERNAME=root
DB_PASSWORD=votre_mot_de_passe_mysql
```

## 5. Créer la base de données

Dans MySQL Workbench ou phpMyAdmin, exécutez :

```sql
CREATE DATABASE conjugaison CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Puis créez les tables, les comptes de départ et les exercices :

```powershell
php artisan migrate --seed
```

## 6. Démarrer l'application

```powershell
php artisan serve
```

Ouvrez **http://localhost:8000** dans Chrome ou Edge. Gardez la fenêtre PowerShell ouverte ;
`Ctrl + C` arrête l'application. Les jours suivants, seule cette étape est nécessaire (MySQL doit être démarré).

## 7. Première connexion

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Enseignant | `enseignant` | `prof1234` |
| Élève de démonstration | `eleve` | `eleve1234` |

**Avant toute utilisation réelle :**

1. Connectez-vous comme enseignant, ouvrez **Mon profil** et changez le mot de passe.
2. Ouvrez **Élèves et classes** : créez vos classes et vos élèves, puis supprimez l'élève de démonstration.

## 8. Ce que contient l'application

**Élève :** prétest et test d'entrée, rappels, quatre unités, test final, révisions ciblées, capsules avec voix,
activités interactives, scores, points et badges.

**Enseignant :** suivi par classe et par élève, gestion des classes et des élèves, ajout et modification
des exercices, génération de lots à valider avant publication, guide avec corrigés, profil.

## 9. Génération par l'IA (facultatif)

Ajoutez votre propre clé dans `.env` : `ANTHROPIC_API_KEY=votre_cle` (service payant d'Anthropic).
Sans clé, tout le reste fonctionne, y compris la génération automatique par règles.
L'IA n'écrit que les phrases ; aucun contenu n'est montré aux élèves avant validation par l'enseignant.

## 10. Organisation du code

| Dossier | Contenu |
|---|---|
| `app/` | Contrôleurs, modèles, correction, progression, conjugaison |
| `config/` | Étapes du parcours, onglets, grille d'évaluation, capsules |
| `database/` | Structure de la base et contenus de départ |
| `resources/views/` | Pages du site |
| `public/` | Styles, scripts, polices |
| `routes/web.php` | Adresses du site |

Une vidéo déposée dans `public/videos/unite2.mp4` (nom de l'étape) remplace la capsule animée.
Le micro utilise la reconnaissance vocale du navigateur (Chrome, Edge).

## 11. Mise en ligne

Chez un hébergeur (PHP 8.4.1 ou plus, MySQL) :

- faire pointer le site sur le dossier `public/` ;
- dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://votre-domaine` ;
- lancer `composer install --no-dev`, `php artisan key:generate` puis `php artisan migrate --seed --force` ;
- changer immédiatement les mots de passe de départ ;
- ne jamais rendre le fichier `.env` accessible sur le web.

Sur un hébergement mutualisé sans accès aux commandes, il faut préparer les fichiers et la base sur un
ordinateur, puis les envoyer par FTP et phpMyAdmin.

## 12. Problèmes fréquents

| Message | Solution |
|---|---|
| `php` ou `composer` non reconnu | Rouvrir PowerShell ; vérifier l'installation et la variable PATH |
| `your php version does not satisfy that requirement` | Installer PHP 8.4.1 ou plus récent |
| `could not find driver` | Activer `extension=pdo_mysql` dans `php.ini` |
| `Access denied for user 'root'` | Corriger `DB_PASSWORD` dans `.env` |
| `Unknown database 'conjugaison'` | Créer la base (étape 5) |
| `No application encryption key` | `php artisan key:generate` |
| `Connection refused` | Démarrer le service MySQL |
| Modification de `.env` sans effet | `php artisan config:clear` |
| Port 8000 déjà utilisé | `php artisan serve --port=8001` |
| Page en erreur 500 | Lire la fin de `storage/logs/laravel.log` |

Contenus pédagogiques sous licence CC BY-NC-SA 4.0.
"# conjugaison" 
