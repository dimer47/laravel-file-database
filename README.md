# 📂 Laravel File Database

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Un système de **base de données en lecture seule** basé sur des **fichiers JSON ou XML**, exposé via une API REST puissante et flexible pour Laravel.

> ⚠️ **Statut : Bêta**  
> Ce projet est actuellement en version beta. Des développements sont en cours pour améliorer les performances, la stabilité et ajouter de nouvelles fonctionnalités. Nous recommandons de ne pas l'utiliser en production pour le moment.

## 🛠 Outil de Développement

Le projet inclut un outil de développement (`devtool.sh`) pour faciliter les tâches courantes :

```bash
# Rendre le script exécutable
chmod +x devtool.sh

# Afficher l'aide
./devtool.sh help

# Commandes disponibles :
./devtool.sh test              # Exécute les tests PHPUnit
./devtool.sh test:unit         # Exécute uniquement les tests unitaires
./devtool.sh test:feature      # Exécute uniquement les tests fonctionnels
./devtool.sh test:coverage     # Exécute les tests avec couverture de code
./devtool.sh test:watch        # Exécute les tests en mode watch
./devtool.sh composer          # Exécute une commande Composer
./devtool.sh bash              # Ouvre un shell bash dans le conteneur
./devtool.sh build             # Construit le conteneur Docker (avec cache)
./devtool.sh rebuild           # Reconstruit le conteneur Docker (sans cache)
```

## 🚀 Fonctionnalités

- 📄 **Formats supportés** : Fichiers **XML** et **JSON**
- 🔁 **API REST intégrée** avec :
  - Filtres (`_LIKE`, `_GT`, `_NE`, etc.)
  - Tri (`_sortByAsc`, `_sortByDesc`)
  - Pagination (`_per_page`, `_page`, `_offset`, etc.)
  - Sélection de champs (`_select`)
  - Agrégation (`_count`, `_unique`)
  - Navigation dans les structures imbriquées
- ⚡️ **Cache obligatoire** via Redis ou Memcached
- 🔧 Intégration simple et rapide dans Laravel
- 📊 Support de plusieurs bases de données
- 🔒 Lecture seule uniquement

## 🛠 Installation

Via Composer :

```bash
composer require dimer47/laravel-file-database
```

## ⚙️ Configuration

### Configuration de plusieurs bases de données

Vous pouvez configurer plusieurs bases de données dans le fichier `config/file-database.php` :

```php
return [
    'default' => 'main',

    'databases' => [
        'main' => [
            'type' => 'json',
            'cache_key' => 'main_database',
            'file_path' => 'database/main.json',
            'memory_limit' => '1024M',
        ],
        'products' => [
            'type' => 'xml',
            'cache_key' => 'products_database',
            'file_path' => 'database/products.xml',
            'memory_limit' => '512M',
        ],
    ],
];
```

### Configuration du Cache

Dans votre fichier `.env` Laravel, assurez-vous d'avoir configuré le cache :

```env
CACHE_DRIVER=redis  # ou memcached
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## 📁 Utilisation

### Avantages de l'Implémentation

Cette implémentation permet :
- La configuration de plusieurs bases de données
- Le choix facile de la base de données à utiliser
- Une gestion de cache séparée pour chaque base
- Une configuration flexible des limites de mémoire
- Une utilisation intuitive similaire aux autres fonctionnalités de Laravel

Les utilisateurs peuvent ainsi facilement gérer plusieurs sources de données tout en gardant une interface cohérente et simple à utiliser.

### Détails des Paramètres

- **`path`** : Représente une clé ou un chemin hiérarchique à interroger dans le fichier source
- **`request`** : Permet de transmettre des paramètres pour des opérations comme le tri, la sélection ou la pagination
- **`cache_key`** : Clé utilisée pour le stockage en cache des données
- **`file_path`** : Chemin relatif vers le fichier source depuis la racine du projet Laravel

### Système de Cache

Pour garantir des performances optimales, l'utilisation d'un système de cache est **obligatoire**. Le système est conçu pour fonctionner avec :

- **Redis** (recommandé)
- **Memcached**

Sans un système de cache configuré, les performances seront significativement dégradées, particulièrement avec des fichiers volumineux. Le cache permet de :
- Réduire le temps de chargement des fichiers
- Optimiser la mémoire utilisée
- Améliorer les temps de réponse des requêtes

### Fonctionnement de la Base de Données Fichier

#### JSON comme Source de Données
Lorsque la source est un fichier **JSON**, des outils comme `JsonDatabase` permettent l'accès aux données sous une structure hiérarchique. Toutes les requêtes sont effectuées directement sur le fichier sans interaction avec une base de données relationnelle.

#### XML comme Source de Données
Pour les fichiers **XML**, la classe `XmlDatabase` offre les mêmes fonctionnalités que pour les fichiers JSON. Vous pouvez interroger des données structurées dans le fichier XML avec des options comme :
- Exploration des nœuds hiérarchiques
- Filtrage des données via des paramètres de requête

### Utilisation de base

```php
// Utiliser la base de données par défaut
$result = FileDatabase::database()->query($request, $path);

// Utiliser une base de données spécifique
$products = FileDatabase::database('products')->query($request, $path);
```

### Création d'une Route API 

#### Route avec un fichier XML :
```php
use Dimer47\FileDatabase\XmlDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/api/data/{path?}', function (Request $request, $path = null) {
    return response()->json(
        XmlDatabase::make('cache_key', storage_path('data/db.xml'), '512M')
            ->query($request, $path)
    );
})->where('path', '.*');
```

#### Route avec un fichier JSON :
```php
use Dimer47\FileDatabase\JsonDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/api/data/{path?}', function (Request $request, $path = null) {
    return response()->json(
        JsonDatabase::make('cache_key', storage_path('data/db.json'), '512M')
            ->query($request, $path)
    );
})->where('path', '.*');
```

## 📌 Paramètres de requête supportés

### Paramètres spéciaux

| Paramètre     | Description                                                           | Conflit avec                    |
|---------------|-----------------------------------------------------------------------|--------------------------------|
| `_select`     | Spécifie les champs à retourner (par ex. `_select=id,name`).          | Aucun                          |
| `_limit`      | Nombre maximum de résultats à retourner.                              | `_per_page`, `_first`, `_last` |
| `_offset`     | Décale les résultats (utilisé avec `_limit`).                         | `_first`, `_last`              |
| `_per_page`   | Retourne le nombre par page (nécessite `_page`).                      | `_limit`, `_first`, `_last`    |
| `_page`       | Spécifie la page à retourner (nécessite `_per_page`).                 | Aucun                          |
| `_first`      | Retourne les premiers résultats (nombre spécifié).                    | `_limit`, `_per_page`, `_last` |
| `_last`       | Retourne les derniers résultats (nombre spécifié).                    | `_limit`, `_per_page`, `_first`|
| `_count`      | Retourne uniquement le nombre d'éléments correspondant aux filtres.   | Aucun                          |
| `_unique`     | Retourne uniquement les valeurs uniques d'un ou plusieurs champs.     | Aucun                          |
| `_sortByAsc`  | Trie les résultats en ordre croissant selon un ou plusieurs champs.   | Aucun                          |
| `_sortByDesc` | Trie les résultats en ordre décroissant selon un ou plusieurs champs. | Aucun                          |
| `_discovery`  | Liste les clés disponibles au chemin donné.                           | Aucun                          |

### Requêtes de Filtrage

| Suffixe des Filtrages | Action                                                                        | Exemple                    |
|-----------------------|-------------------------------------------------------------------------------|----------------------------|
| `_LIKE`               | Correspond aux résultats contenant une chaîne similaire (opération SQL LIKE). | `name_LIKE=john%`         |
| `_NE`                 | Différent de la valeur cible.                                                 | `age_NE=18`               |
| `_LT`                 | Moins que la valeur cible.                                                    | `price_LT=100`            |
| `_LTE`                | Inférieur ou égal à la valeur cible.                                          | `price_LTE=100`           |
| `_GT`                 | Plus grand que la valeur cible.                                               | `age_GT=18`               |
| `_GTE`                | Supérieur ou égal à la valeur cible.                                          | `age_GTE=18`              |

## 🔍 Exemples de Requêtes API

### Requêtes de Base

#### Accès aux Données
```http
# Accéder à un enregistrement par filtre
GET /api/data?id=12

# Accéder à un sous-chemin
GET /api/data/users/0/profile
```

#### Exploration de la Structure
```http
# Lister les clés disponibles
GET /api/data?_discovery

# Explorer une structure spécifique
GET /api/data/users?_discovery
```

### Filtrage et Sélection

#### Filtres Simples
```http
# Filtrage par valeur exacte
GET /api/data?name=John

# Filtrage avec opérateurs de comparaison
GET /api/data?age_GT=18&active=true

# Filtrage avec LIKE
GET /api/data?name_LIKE=Jo%
```

#### Sélection de Champs
```http
# Sélectionner des champs spécifiques
GET /api/data?_select=id,name

# Sélectionner des champs avec filtrage
GET /api/data?_select=id,name&age_GTE=18
```

### Organisation des Résultats

#### Tri des Données
```http
# Tri ascendant
GET /api/data?_sortByAsc=name

# Tri descendant
GET /api/data?_sortByDesc=age

# Tri multiple
GET /api/data?_sortByAsc=age,name
```

#### Pagination et Limitation
```http
# Pagination simple
GET /api/data?_per_page=10&_page=2

# Limiter le nombre de résultats
GET /api/data?_limit=5

# Limiter avec offset
GET /api/data?_limit=5&_offset=10
```

### Accès aux Extrémités

#### Premiers et Derniers Résultats
```http
# Obtenir le premier résultat
GET /api/data?_first

# Obtenir les premiers résultats
GET /api/data?_first=5

# Obtenir le dernier résultat
GET /api/data?_last

# Obtenir les derniers résultats
GET /api/data?_last=5
```

### Opérations d'Agrégation

#### Comptage et Valeurs Uniques
```http
# Compter les éléments
GET /api/data?_count

# Obtenir des valeurs uniques
GET /api/data?_unique=status

# Compter avec filtres
GET /api/data?age_GT=18&_count
```

### Requêtes Avancées

#### Combinaisons de Filtres
```http
# Filtrage avec pagination
GET /api/data?age_GT=18&_per_page=10&_page=1

# Filtrage avec tri et pagination
GET /api/data?status=active&_sortByDesc=created_at&_per_page=20&_page=2
```

#### Sélection et Organisation
```http
# Sélection avec tri
GET /api/data?_select=id,name,age&_sortByAsc=age

# Sélection avec filtrage et tri
GET /api/data?_select=id,name&status=active&_sortByDesc=created_at
```

### Types de Données et Conversion

#### Valeurs Spéciales

##### Valeurs Nulles
```http
# Rechercher des valeurs nulles
GET /api/data?name=null

# Filtrer avec des valeurs nulles
GET /api/data?age_LT=30&name=null
```

##### Valeurs Booléennes
```http
# Conversion automatique des booléens
GET /api/data?active=true
GET /api/data?active=false

# Filtrage avec booléens
GET /api/data?active=true&_select=id,name
```

#### Types de Données Standards

##### Valeurs Numériques
```http
# Comparaisons numériques
GET /api/data?age=25
GET /api/data?price_LT=100
GET /api/data?score_GTE=80
```

##### Chaînes de Caractères
```http
# Recherche exacte
GET /api/data?name=John

# Recherche partielle
GET /api/data?name_LIKE=Jo%
```

## ⚠️ Gestion des Erreurs

### Codes de Statut

| Code Statut                 | Message Défault                                                |
|-----------------------------|----------------------------------------------------------------|
| `200 OK`                    | Requête réussie, données retournées avec succès.               |
| `400 Bad Request`           | Mauvaise requête ou paramètres conflictuels.                   |
| `404 Not Found`             | Chemin non trouvé ou aucune donnée disponible au chemin donné. |
| `500 Internal Server Error` | Erreur interne du serveur.                                     |

### Erreurs de Paramètres

#### Pagination
```http
# Page invalide (doit être > 0)
GET /api/data?_per_page=10&_page=0

# Per_page invalide (doit être > 0)
GET /api/data?_per_page=0&_page=1
```

#### Tri
```http
# Champ de tri inexistant
GET /api/data?_sortByAsc=inexistent_field

# Tri sur champ nul
GET /api/data?_sortByAsc=null_field
```

### Erreurs de Syntaxe

#### Sélection
```http
# Champ de sélection inexistant
GET /api/data?_select=inexistent_field

# Sélection mal formée
GET /api/data?_select=name,
```

#### Filtrage
```http
# Opérateur de comparaison invalide
GET /api/data?age_INVALID=30

# Valeur de comparaison invalide
GET /api/data?age_GT=invalid
```

Exemple de réponse d'erreur :
```json
{
    "status": 400,
    "message": "Both _limit and _first cannot be set at the same time.",
    "meta": {
        "limit": 5,
        "first": true
    }
}
```

> **Note** : Le système effectue une conversion automatique des types de données :
> - Les chaînes "true" et "false" sont converties en booléens
> - Les chaînes numériques sont converties en nombres
> - La chaîne "null" est convertie en valeur nulle
> - Les valeurs invalides génèrent une erreur 400

## 🧭 Feuille de route

### Support CRUD RESTful

Nous prévoyons d'étendre les fonctionnalités actuelles pour supporter les opérations CRUD complètes via une API RESTful :

- **Create** : Ajout de nouvelles entrées
- **Read** : Lecture des données (déjà implémenté)
- **Update** : Modification des entrées existantes
- **Delete** : Suppression d'entrées

Les endpoints RESTful suivants seront ajoutés :
```http
POST   /api/data          # Créer une nouvelle entrée
GET    /api/data/{id}     # Lire une entrée spécifique
PUT    /api/data/{id}     # Mettre à jour une entrée
DELETE /api/data/{id}     # Supprimer une entrée
```

Cette évolution permettra une utilisation plus complète du système tout en maintenant la compatibilité avec les fonctionnalités actuelles.

### Autres Améliorations Planifiées

* [ ] Support complet des opérations CRUD

## 🤝 Contributions

Les contributions sont les bienvenues via pull request ou issue sur GitHub !

## 🪪 Licence

Ce package est distribué sous la licence MIT. Voir le fichier [LICENSE](LICENSE).

