#!/bin/bash

# Fonction d'aide
show_help() {
    echo "Usage: ./devtool.sh [command] [arguments...]"
    echo ""
    echo "Commandes disponibles :"
    echo "  install           Installe les dépendances avec Composer"
    echo "  test              Exécute les tests PHPUnit"
    echo "  test:unit         Exécute uniquement les tests unitaires"
    echo "  test:feature      Exécute uniquement les tests fonctionnels"
    echo "  test:coverage     Exécute les tests avec couverture de code"
    echo "  test:watch        Exécute les tests en mode watch (surveille les changements)"
    echo "  lint              Exécute le linting avec Pint"
    echo "  composer          Exécute une commande Composer (ex: composer install)"
    echo "  bash              Ouvre un shell bash dans le conteneur"
    echo "  build             Construit le conteneur Docker (avec cache)"
    echo "  rebuild           Reconstruit le conteneur Docker (sans cache)"
    echo "  help              Affiche cette aide"
    echo ""
    echo "Exemples :"
    echo "  ./devtool.sh install"
    echo "  ./devtool.sh test"
    echo "  ./devtool.sh test:unit"
    echo "  ./devtool.sh composer install"
    echo "  ./devtool.sh composer require package/name"
    echo "  ./devtool.sh php artisan migrate"
    echo "  ./devtool.sh build"
    echo "  ./devtool.sh rebuild"
    echo "  ./devtool.sh lint"
}

# Gestion des commandes spéciales
case "$1" in
    "install")
        COMMAND="composer install"
        ;;
    "test")
        COMMAND="./vendor/bin/pest"
        ;;
    "test:unit")
        COMMAND="./vendor/bin/pest --testsuite=Unit"
        ;;
    "test:feature")
        COMMAND="./vendor/bin/pest --testsuite=Feature"
        ;;
    "test:coverage")
        COMMAND="./vendor/bin/pest --coverage"
        ;;
    "test:watch")
        COMMAND="./vendor/bin/pest --watch"
        ;;
    "lint")
        COMMAND="./vendor/bin/pint"
        ;;
    "composer")
        COMMAND="composer"
        ;;
    "bash")
        COMMAND="bash"
        ;;
    "build")
        echo "Construction du conteneur Docker..."
        docker compose build
        exit 0
        ;;
    "rebuild")
        echo "Reconstruction du conteneur Docker..."
        docker compose build --no-cache
        exit 0
        ;;
    "help"|"")
        show_help
        exit 0
        ;;
    *)
        COMMAND="$1"
        ;;
esac

# Exécuter la commande dans le conteneur
docker compose run --rm laravel.test $COMMAND "${@:2}"
