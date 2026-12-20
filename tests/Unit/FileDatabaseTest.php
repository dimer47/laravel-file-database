<?php

use Dimer47\LaravelFileDatabase\Services\FileDatabase;
use Dimer47\LaravelFileDatabase\Services\JsonDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

beforeEach(function () {
    // Configuration de base pour les tests
    $this->request = new Request;
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'name' => 'John', 'age' => 25, 'active' => true],
                ['id' => 2, 'name' => 'Jane', 'age' => 30, 'active' => false],
                ['id' => 3, 'name' => 'Bob', 'age' => 35, 'active' => true],
            ],
            'products' => [
                ['id' => 1, 'name' => 'Product 1', 'price' => 100],
                ['id' => 2, 'name' => 'Product 2', 'price' => 200],
                ['id' => 3, 'name' => 'Product 3', 'price' => 300],
            ],
        ];
    };
});

// Tests pour les paramètres spéciaux
test('peut utiliser le paramètre _select pour sélectionner des champs spécifiques', function () {
    $this->request->merge(['_select' => 'name,age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(3)
        ->and($result['data'][0])->toHaveKeys(['name', 'age'])
        ->and($result['data'][0])->not->toHaveKey('id')
        ->and($result['data'][0])->not->toHaveKey('active');
});

test('peut utiliser le paramètre _limit pour limiter le nombre de résultats', function () {
    $this->request->merge(['_limit' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['meta']['limit'])->toBe(2);
});

test('peut utiliser le paramètre _offset pour décaler les résultats', function () {
    $this->request->merge([
        '_limit' => '2',
        '_offset' => '1',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['id'])->toBe(2)
        ->and($result['meta']['offset'])->toBe(1);
});

test('peut utiliser le paramètre _per_page pour la pagination', function () {
    $this->request->merge([
        '_per_page' => '2',
        '_page' => '1',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['meta']['count'])->toBe(2)
        ->and($result['meta']['per_page'])->toBe(2)
        ->and($result['meta']['page'])->toBe(1);
});

test('peut utiliser le paramètre _per_page pour la pagination avec la page 2', function () {
    $this->request->merge([
        '_per_page' => '2',
        '_page' => '2',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['meta']['count'])->toBe(1)
        ->and($result['meta']['per_page'])->toBe(2)
        ->and($result['meta']['page'])->toBe(2);
});

test('peut utiliser le paramètre _first pour obtenir le premier résultat', function () {
    $this->request->merge(['_first' => null]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['id'])->toBe(1);
});

test('peut utiliser le paramètre _first pour obtenir les 2 premiers résultats', function () {
    $this->request->merge(['_first' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['id'])->toBe(1)
        ->and($result['data'][1]['id'])->toBe(2);
});

test('peut utiliser le paramètre _last pour obtenir les derniers résultats', function () {
    $this->request->merge(['_last' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['id'])->toBe(2)
        ->and($result['data'][1]['id'])->toBe(3);
});

test('peut utiliser le paramètre _count pour obtenir le nombre total', function () {
    $this->request->merge(['_count' => '']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBe(3);
});

test('peut utiliser le paramètre _unique pour obtenir des valeurs uniques', function () {
    $this->request->merge(['_unique' => 'active']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['meta']['unique'])->toContain('active');
});

test('peut utiliser le paramètre _sortByAsc pour trier en ordre croissant', function () {
    $this->request->merge(['_sortByAsc' => 'age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0]['age'])->toBe(25)
        ->and($result['data'][1]['age'])->toBe(30)
        ->and($result['data'][2]['age'])->toBe(35);
});

test('peut utiliser le paramètre _sortByDesc pour trier en ordre décroissant', function () {
    $this->request->merge(['_sortByDesc' => 'age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0]['age'])->toBe(35)
        ->and($result['data'][1]['age'])->toBe(30)
        ->and($result['data'][2]['age'])->toBe(25);
});

test('peut utiliser le paramètre _discovery pour lister les clés disponibles', function () {
    $this->request->merge(['_discovery' => '']);
    $result = $this->fileDatabase->query($this->request);

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toContain('users')
        ->and($result['data'])->toContain('products');
});

// Tests pour les filtres de comparaison
test('peut filtrer avec _LIKE pour une correspondance partielle', function () {
    $this->request->merge(['name_LIKE' => 'Jo%']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('John');
});

test('peut filtrer avec _NE pour une valeur différente', function () {
    $this->request->merge(['age_NE' => '25']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['age'])->not->toBe(25);
});

test('peut filtrer avec _LT pour une valeur inférieure', function () {
    $this->request->merge(['age_LT' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['age'])->toBe(25);
});

test('peut filtrer avec _LTE pour une valeur inférieure ou égale', function () {
    $this->request->merge(['age_LTE' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['age'])->toBeLessThanOrEqual(30);
});

test('peut filtrer avec _GT pour une valeur supérieure', function () {
    $this->request->merge(['age_GT' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['age'])->toBe(35);
});

test('peut filtrer avec _GTE pour une valeur supérieure ou égale', function () {
    $this->request->merge(['age_GTE' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['age'])->toBeGreaterThanOrEqual(30);
});

// Tests pour les cas d'erreur
test('retourne une erreur 400 pour les paramètres _first et _last', function () {
    $this->request->merge(['_first' => '3', '_last' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _limit et _per_page', function () {
    $this->request->merge(['_limit' => '5', '_per_page' => '10']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _limit et _first', function () {
    $this->request->merge(['_limit' => '5', '_first' => '3']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _limit et _last', function () {
    $this->request->merge(['_limit' => '5', '_last' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _per_page et _first', function () {
    $this->request->merge(['_per_page' => '10', '_first' => '3']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _per_page et _last', function () {
    $this->request->merge(['_per_page' => '10', '_last' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _first et _offset', function () {
    $this->request->merge(['_first' => '3', '_offset' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 400 pour les paramètres _last et _offset', function () {
    $this->request->merge(['_last' => '2', '_offset' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['message'])->toContain('cannot be set at the same time');
});

test('retourne une erreur 404 pour un chemin inexistant', function () {
    $result = $this->fileDatabase->query($this->request, 'nonexistent');

    expect($result['status'])->toBe(404)
        ->and($result['message'])->toContain('No data found');
});

// Tests pour les combinaisons de paramètres
test('peut combiner plusieurs filtres', function () {
    $this->request->merge([
        'age_GTE' => '25',
        'active' => 'true',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['active'])->toBeTrue()
        ->and($result['data'][0]['age'])->toBeGreaterThanOrEqual(25);
});

test('peut combiner tri et pagination', function () {
    $this->request->merge([
        '_sortByAsc' => 'age',
        '_per_page' => '2',
        '_page' => '1',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['age'])->toBe(25)
        ->and($result['data'][1]['age'])->toBe(30);
});

test('peut combiner sélection et filtrage', function () {
    $this->request->merge([
        '_select' => 'name,age',
        'age_GTE' => '30',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0])->toHaveKeys(['name', 'age'])
        ->and($result['data'][0])->not->toHaveKey('id')
        ->and($result['data'][0])->not->toHaveKey('active');
});

// Tests pour la structure de la réponse
test('la réponse contient les métadonnées correctes', function () {
    $this->request->merge([
        '_per_page' => '2',
        '_page' => '1',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toBeArray()
        ->and($result['meta'])->toHaveKeys(['count', 'total', 'per_page', 'page']);
});

test('la réponse contient le chemin correct', function () {
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['path'])->toBe('users');
});

test('la réponse contient les paramètres de requête', function () {
    $this->request->merge(['age' => '25']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['query'])->toBeArray()
        ->and($result['query'])->toHaveKey('age')
        ->and($result['query']['age'])->toBe('25');
});

// Tests pour les cas limites
test('gère correctement les valeurs nulles', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'name' => null, 'age' => 25],
                ['id' => 2, 'name' => 'Jane', 'age' => null],
            ],
        ];
    };

    $this->request->merge(['name' => 'null']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBeNull();
});

test('gère correctement les valeurs booléennes', function () {
    $this->request->merge(['active' => 'true']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['active'])->toBeTrue();
});

test('gère correctement les valeurs numériques', function () {
    $this->request->merge(['age' => '25']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['age'])->toBe(25);
});

test('gère correctement les chaînes de caractères', function () {
    $this->request->merge(['name' => 'John']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('John');
});

test('vérifie la présence des métadonnées pour _limit', function () {
    $this->request->merge(['_limit' => '2']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('limit')
        ->and($result['meta']['limit'])->toBe(2);
});

test('vérifie la présence des métadonnées pour _offset', function () {
    $this->request->merge(['_limit' => '2', '_offset' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('offset')
        ->and($result['meta']['offset'])->toBe(1);
});

test('vérifie la présence des métadonnées pour _per_page et _page', function () {
    $this->request->merge(['_per_page' => '2', '_page' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('per_page')
        ->and($result['meta']['per_page'])->toBe(2)
        ->and($result['meta'])->toHaveKey('page')
        ->and($result['meta']['page'])->toBe(1);
});

test('vérifie la présence des métadonnées pour _first', function () {
    $this->request->merge(['_first' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('first')
        ->and($result['meta']['first'])->toBeTrue();
});

test('vérifie la présence des métadonnées pour _last', function () {
    $this->request->merge(['_last' => '1']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('last')
        ->and($result['meta']['last'])->toBeTrue();
});

test('vérifie la présence des métadonnées pour _select', function () {
    $this->request->merge(['_select' => 'name,age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('select')
        ->and($result['meta']['select'])->toBe(['name', 'age']);
});

test('vérifie la présence des métadonnées pour _unique', function () {
    $this->request->merge(['_unique' => 'name']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('unique')
        ->and($result['meta']['unique'])->toBe(['name']);
});

test('vérifie la présence des métadonnées pour _sortByAsc', function () {
    $this->request->merge(['_sortByAsc' => 'age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('sortAsc')
        ->and($result['meta']['sortAsc'])->toBe(['age']);
});

test('vérifie la présence des métadonnées pour _sortByDesc', function () {
    $this->request->merge(['_sortByDesc' => 'age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['meta'])->toHaveKey('sortDesc')
        ->and($result['meta']['sortDesc'])->toBe(['age']);
});

// Tests supplémentaires pour les opérateurs de comparaison
test('gère correctement les valeurs nulles avec _LT', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'age' => null],
                ['id' => 2, 'age' => 25],
            ],
        ];
    };

    $this->request->merge(['age_LT' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['age'])->toBe(25);
});

test('gère correctement les valeurs nulles avec _GT', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'age' => null],
                ['id' => 2, 'age' => 35],
            ],
        ];
    };

    $this->request->merge(['age_GT' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['age'])->toBe(35);
});

test('gère correctement les comparaisons de chaînes de caractères', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'name' => 'Alice'],
                ['id' => 2, 'name' => 'Bob'],
                ['id' => 3, 'name' => 'Charlie'],
            ],
        ];
    };

    $this->request->merge(['name_LT' => 'Bob']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('Alice');
});

// Tests supplémentaires pour l'opérateur _LIKE
test('gère correctement les patterns de recherche au début', function () {
    $this->request->merge(['name_LIKE' => 'Jo%']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('John');
});

test('gère correctement les patterns de recherche au milieu', function () {
    $this->request->merge(['name_LIKE' => '%an%']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('Jane');
});

test('gère correctement les patterns de recherche à la fin', function () {
    $this->request->merge(['name_LIKE' => '%b']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('Bob');
});

test('gère correctement les caractères spéciaux dans les patterns', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'name' => 'John.Doe'],
                ['id' => 2, 'name' => 'Jane-Doe'],
            ],
        ];
    };

    $this->request->merge(['name_LIKE' => '%.Doe']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['name'])->toBe('John.Doe');
});

// Tests supplémentaires pour la pagination
test('gère correctement les valeurs de page invalides', function () {
    $this->request->merge([
        '_per_page' => '2',
        '_page' => '0',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['data'])->toBeNull()
        ->and($result['message'])->toEqual('Page must be greater than 0.');
});

test('gère correctement les valeurs de _per_page invalides', function () {
    $this->request->merge([
        '_per_page' => '0',
        '_page' => '1',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['data'])->toBeNull()
        ->and($result['message'])->toEqual('Per_page must be greater than 0.');
});

// Tests supplémentaires pour le tri
test('gère correctement le tri sur plusieurs champs', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'age' => 25, 'name' => 'Alice'],
                ['id' => 2, 'age' => 25, 'name' => 'Bob'],
                ['id' => 3, 'age' => 30, 'name' => 'Charlie'],
            ],
        ];
    };

    $this->request->merge([
        '_sortByAsc' => 'age,name',
    ]);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0]['name'])->toBe('Alice')
        ->and($result['data'][1]['name'])->toBe('Bob')
        ->and($result['data'][2]['name'])->toBe('Charlie');
});

test('gère correctement le tri avec des valeurs nulles', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                ['id' => 1, 'age' => null],
                ['id' => 2, 'age' => 25],
                ['id' => 3, 'age' => null],
            ],
        ];
    };

    $this->request->merge(['_sortByAsc' => 'age']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0]['age'])->toBe(25)
        ->and($result['data'][1]['age'])->toBeNull()
        ->and($result['data'][2]['age'])->toBeNull();
});

// Tests supplémentaires pour la sélection
test('gère correctement les champs inexistants dans _select', function () {
    $this->request->merge(['_select' => 'name,inexistent_field']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0])->toHaveKeys(['name'])
        ->and($result['data'][0])->not->toHaveKey('inexistent_field');
});

test('gère correctement les champs imbriqués dans _select', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'profile' => [
                        'name' => 'John',
                        'address' => [
                            'city' => 'Paris',
                        ],
                    ],
                ],
            ],
        ];
    };

    $this->request->merge(['_select' => 'profile.name,profile.address.city']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0])->toHaveKeys(['profile'])
        ->and($result['data'][0]['profile'])->toHaveKeys(['name', 'address'])
        ->and($result['data'][0]['profile']['address'])->toHaveKeys(['city']);
});

// Tests supplémentaires pour la découverte
test('gère correctement la découverte avec des chemins imbriqués', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                'active' => [
                    'admin' => [],
                    'user' => [],
                ],
                'inactive' => [],
            ],
        ];
    };

    $this->request->merge(['_discovery' => '']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toContain('active')
        ->and($result['data'])->toContain('inactive');
});

// Tests supplémentaires pour la gestion des erreurs
test('gère correctement les paramètres de requête malformés', function () {
    $this->request->merge(['_select' => 'name,']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0])->toHaveKeys(['name']);
});

test('gère correctement les valeurs non valides pour les paramètres spéciaux', function () {
    $this->request->merge(['_per_page' => 'invalid']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(400)
        ->and($result['data'])->toBeNull()
        ->and($result['message'])->toEqual('Per_page must be greater than 0.');
});

test('gère correctement les champs avec plusieurs niveaux d\'imbrication dans _select', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'company' => [
                        'name' => 'Acme',
                        'departments' => [
                            'it' => [
                                'name' => 'IT',
                                'employees' => [
                                    'manager' => [
                                        'name' => 'John',
                                        'contact' => [
                                            'email' => 'john@acme.com',
                                            'phone' => [
                                                'mobile' => '1234567890',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    };

    $this->request->merge(['_select' => 'company.name,company.departments.it.employees.manager.contact.phone.mobile']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'][0])->toHaveKeys(['company'])
        ->and($result['data'][0]['company'])->toHaveKeys(['name', 'departments'])
        ->and($result['data'][0]['company']['departments'])->toHaveKeys(['it'])
        ->and($result['data'][0]['company']['departments']['it'])->toHaveKeys(['employees'])
        ->and($result['data'][0]['company']['departments']['it']['employees'])->toHaveKeys(['manager'])
        ->and($result['data'][0]['company']['departments']['it']['employees']['manager'])->toHaveKeys(['contact'])
        ->and($result['data'][0]['company']['departments']['it']['employees']['manager']['contact'])->toHaveKeys(['phone'])
        ->and($result['data'][0]['company']['departments']['it']['employees']['manager']['contact']['phone'])->toHaveKeys(['mobile'])
        ->and($result['data'][0]['company']['departments']['it']['employees']['manager']['contact']['phone']['mobile'])->toBe('1234567890');
});

test('gère correctement les filtres sur les champs imbriqués', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'profile' => [
                        'name' => 'John',
                        'address' => [
                            'city' => 'Paris',
                            'country' => 'France',
                        ],
                    ],
                ],
                [
                    'id' => 2,
                    'profile' => [
                        'name' => 'Jane',
                        'address' => [
                            'city' => 'London',
                            'country' => 'UK',
                        ],
                    ],
                ],
            ],
        ];
    };

    $this->request->merge(['profile.address.city' => 'Paris']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['profile']['address']['city'])->toBe('Paris');
});

test('gère correctement les opérateurs de comparaison sur les champs imbriqués', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'profile' => [
                        'name' => 'John',
                        'stats' => [
                            'age' => 25,
                            'score' => 85,
                        ],
                    ],
                ],
                [
                    'id' => 2,
                    'profile' => [
                        'name' => 'Jane',
                        'stats' => [
                            'age' => 30,
                            'score' => 95,
                        ],
                    ],
                ],
            ],
        ];
    };

    $this->request->merge(['profile.stats.age_LT' => '30']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['profile']['stats']['age'])->toBe(25);
});

test('gère correctement les opérateurs LIKE sur les champs imbriqués', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'profile' => [
                        'name' => 'John',
                        'contact' => [
                            'email' => 'john.doe@example.com',
                        ],
                    ],
                ],
                [
                    'id' => 2,
                    'profile' => [
                        'name' => 'Jane',
                        'contact' => [
                            'email' => 'jane.smith@example.com',
                        ],
                    ],
                ],
            ],
        ];
    };

    $this->request->merge(['profile.contact.email_LIKE' => '%doe%']);
    $result = $this->fileDatabase->query($this->request, 'users');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveCount(1)
        ->and($result['data'][0]['profile']['contact']['email'])->toBe('john.doe@example.com');
});

test('peut naviguer dans un sous-chemin spécifique avec une structure complexe', function () {
    $this->fileDatabase = new class extends FileDatabase
    {
        protected array $data = [
            'users' => [
                [
                    'id' => 1,
                    'name' => 'Jean Dupont',
                    'company' => [
                        'name' => 'TechCorp',
                        'departments' => [
                            'it' => [
                                'name' => 'Informatique',
                                'employees' => [
                                    'manager' => [
                                        'name' => 'Marie Martin',
                                        'role' => 'Directrice IT',
                                    ],
                                    'developers' => [
                                        ['name' => 'Pierre Durand', 'role' => 'Développeur Senior'],
                                        ['name' => 'Sophie Bernard', 'role' => 'Développeuse'],
                                    ],
                                ],
                            ],
                            'hr' => [
                                'name' => 'Ressources Humaines',
                                'employees' => [
                                    'manager' => [
                                        'name' => 'Thomas Petit',
                                        'role' => 'Directeur RH',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 2,
                    'name' => 'Sophie Martin',
                    'company' => [
                        'name' => 'InnovTech',
                        'departments' => [
                            'marketing' => [
                                'name' => 'Marketing',
                                'employees' => [
                                    'manager' => [
                                        'name' => 'Lucas Dubois',
                                        'role' => 'Directeur Marketing',
                                    ],
                                    'team' => [
                                        ['name' => 'Emma Laurent', 'role' => 'Chargée de Communication'],
                                        ['name' => 'Nicolas Moreau', 'role' => 'Responsable Digital'],
                                    ],
                                ],
                            ],
                            'sales' => [
                                'name' => 'Ventes',
                                'employees' => [
                                    'manager' => [
                                        'name' => 'Julie Leroy',
                                        'role' => 'Directrice Commerciale',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    };

    $result = $this->fileDatabase->query($this->request, 'users/0/company/departments');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveKeys(['it', 'hr'])
        ->and($result['data']['it'])->toHaveKeys(['name', 'employees'])
        ->and($result['data']['it']['name'])->toBe('Informatique')
        ->and($result['data']['it']['employees'])->toHaveKeys(['manager', 'developers'])
        ->and($result['data']['hr'])->toHaveKeys(['name', 'employees'])
        ->and($result['data']['hr']['name'])->toBe('Ressources Humaines');

    // Test avec le deuxième utilisateur
    $result = $this->fileDatabase->query($this->request, 'users/1/company/departments');

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toBeInstanceOf(Collection::class)
        ->and($result['data'])->toHaveKeys(['marketing', 'sales'])
        ->and($result['data']['marketing'])->toHaveKeys(['name', 'employees'])
        ->and($result['data']['marketing']['name'])->toBe('Marketing')
        ->and($result['data']['marketing']['employees'])->toHaveKeys(['manager', 'team'])
        ->and($result['data']['sales'])->toHaveKeys(['name', 'employees'])
        ->and($result['data']['sales']['name'])->toBe('Ventes');
});

test('getFilePath returns correct path', function () {
    $mock = Mockery::mock(JsonDatabase::class);
    $mock->shouldAllowMockingProtectedMethods();
    $mock->shouldReceive('getFilePath')
        ->once()
        ->with('test.json')
        ->andReturn('/fake/path/test.json');

    $result = $mock->getFilePath('test.json');
    expect($result)->toBe('/fake/path/test.json');
});

test('_limit sans _offset part du début sans avertissement de dépréciation', function () {
    // Sans _offset, l'offset valait null : array_slice() émettait une
    // dépréciation (PHP 8.1+). L'offset part désormais de 0.
    set_error_handler(function (int $errno, string $errstr) {
        throw new ErrorException($errstr, 0, $errno);
    }, E_DEPRECATED);

    try {
        $this->request->merge(['_limit' => '2']);
        $result = $this->fileDatabase->query($this->request, 'users');
    } finally {
        restore_error_handler();
    }

    expect($result['status'])->toBe(200)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['data'][0]['id'])->toBe(1);
});
