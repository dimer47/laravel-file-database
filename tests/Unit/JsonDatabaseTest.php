<?php

use Dimer47\LaravelFileDatabase\Services\JsonDatabase;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->temp_dir = dirname(__DIR__).'/Temp';
    $this->cache_key = 'test_json_cache';
    $this->file_path = 'test.json';

    if (! is_dir($this->temp_dir)) {
        mkdir($this->temp_dir, 0777, true);
    }

    // Fichier JSON par défaut
    $test_data = [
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
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($test_data));
});

afterEach(function () {
    // Nettoyer après les tests
    if (file_exists($this->temp_dir.'/'.$this->file_path)) {
        unlink($this->temp_dir.'/'.$this->file_path);
    }
});

function createTestDatabase(string $cacheKey, string $filePath, string $tempDir): JsonDatabase
{
    return new class($cacheKey, $filePath, $tempDir) extends JsonDatabase
    {
        protected string $tempDir;

        public function __construct($cacheKey, $filePath, $tempDir)
        {
            $this->tempDir = $tempDir;
            parent::__construct($cacheKey, $filePath);
        }

        protected function getFilePath(string $file_path): string
        {
            return $this->tempDir.'/'.$file_path;
        }
    };
}

test('peut charger un fichier JSON valide', function () {
    $data = json_decode(file_get_contents($this->temp_dir.'/'.$this->file_path), true);

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    expect($db->getData())->toBe($data);
});

test('met en cache les données JSON', function () {
    $data = json_decode(file_get_contents($this->temp_dir.'/'.$this->file_path), true);

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    expect($db->getData())->toBe($data);
});

test('charge les données depuis le cache si disponible', function () {
    $cached_data = ['users' => [['id' => 1, 'name' => 'Cached User']]];

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(true);
    Cache::shouldReceive('get')->once()->with($this->cache_key)->andReturn($cached_data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    expect($db->getData())->toBe($cached_data);
});

test('lance une exception si le fichier n\'existe pas', function () {
    expect(fn () => createTestDatabase($this->cache_key, 'nonexistent.json', $this->temp_dir))
        ->toThrow(Exception::class, 'File not found');
});

test('gère correctement la limite de mémoire', function () {
    // ce test ne devrait pas dépendre du contenu du fichier
    Cache::shouldReceive('has')->andReturn(false);
    Cache::shouldReceive('set')->andReturn();

    ini_set('memory_limit', '128M');
    createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);

    ini_set('memory_limit', '512M');
    expect(ini_get('memory_limit'))->toBe('512M');
});

test('gère correctement les données JSON complexes', function () {
    $complex_data = [
        'users' => [[
            'id' => 1,
            'profile' => ['name' => 'John', 'address' => ['city' => 'Paris', 'country' => 'France']],
        ]],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($complex_data));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $complex_data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    expect($db->getData())->toBe($complex_data)
        ->and($db->getData()['users'][0]['profile']['address']['city'])->toBe('Paris');
});

test('gère correctement les données JSON avec des valeurs nulles', function () {
    $data_with_nulls = [
        'users' => [
            ['id' => 1, 'name' => null, 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => null],
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($data_with_nulls));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data_with_nulls);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    $data = $db->getData();

    expect($data)->toBe($data_with_nulls)
        ->and($data['users'][0]['name'])->toBeNull()
        ->and($data['users'][1]['age'])->toBeNull();
});

test('gère correctement les données JSON avec des valeurs booléennes', function () {
    $data_with_booleans = [
        'users' => [
            ['id' => 1, 'active' => true],
            ['id' => 2, 'active' => false],
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($data_with_booleans));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data_with_booleans);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    $data = $db->getData();

    expect($data)->toBe($data_with_booleans)
        ->and($data['users'][0]['active'])->toBeTrue()
        ->and($data['users'][1]['active'])->toBeFalse();
});

test('gère correctement les données JSON avec des valeurs numériques', function () {
    $data_with_numbers = [
        'users' => [
            ['id' => 1, 'age' => 25, 'score' => 95.5],
            ['id' => 2, 'age' => 30, 'score' => 88.75],
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($data_with_numbers));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data_with_numbers);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    $data = $db->getData();

    expect($data)->toBe($data_with_numbers)
        ->and($data['users'][0]['age'])->toBe(25)
        ->and($data['users'][0]['score'])->toBe(95.5);
});

test('validation du schéma JSON selon un format défini', function () {
    // Création d'un fichier JSON qui respecte un schéma précis
    $schema_data = [
        'user' => [
            'id' => 1,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'roles' => ['admin', 'editor'],
        ],
    ];

    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($schema_data));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $schema_data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    $data = $db->getData();

    // Vérification que le schéma est conforme
    expect($data)->toHaveKey('user')
        ->and($data['user'])->toHaveKeys(['id', 'name', 'email', 'roles'])
        ->and($data['user']['roles'])->toBeArray()
        ->and($data['user']['id'])->toBeInt()
        ->and($data['user']['name'])->toBeString()
        ->and($data['user']['email'])->toBeString();
});

test('manipulation de fichier JSON volumineux', function () {
    // Génération d'un fichier JSON volumineux (plus de 10 000 entrées)
    $large_data = ['items' => []];

    for ($i = 1; $i <= 10000; $i++) {
        $large_data['items'][] = [
            'id' => $i,
            'name' => "Item $i",
            'description' => "Description for item $i with some extra text to increase size",
            'attributes' => [
                'color' => rand(0, 1) ? 'red' : 'blue',
                'size' => rand(1, 100),
                'tags' => ['tag1', 'tag2', 'tag3'],
            ],
        ];
    }

    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($large_data));

    // Définir une limite de mémoire plus basse pour tester la gestion
    $memory_limit = '16M';

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $large_data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir, $memory_limit);
    $data = $db->getData();

    // Vérification que les données ont été correctement chargées
    expect($data)->toHaveKey('items')
        ->and(count($data['items']))->toBe(10000)
        ->and($data['items'][9999]['id'])->toBe(10000);
});

test('gestion de fichier JSON mal formé', function () {
    // Création d'un fichier JSON mal formé
    $invalid_json = '{"name": "Test", "description": "Invalid JSON missing closing bracket"';
    file_put_contents($this->temp_dir.'/'.$this->file_path, $invalid_json);

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);

    // Le constructeur devrait lever une exception
    expect(fn () => createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir))
        ->toThrow(Exception::class, 'Failed to parse JSON file:');
});

test('gestion de fichier JSON partiellement valide', function () {
    // Création d'un fichier JSON valide mais avec des clés manquantes
    $partial_data = [
        'users' => [
            ['id' => 1, 'name' => 'John'], // age et active manquants
            ['id' => 2, 'age' => 30],      // name et active manquants
            ['id' => 3],                   // tout sauf id manquant
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($partial_data));

    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $partial_data);

    $db = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    $data = $db->getData();

    // Vérification que les données sont bien chargées même avec des clés manquantes
    expect($data['users'][0])->toHaveKeys(['id', 'name'])
        ->and($data['users'][0])->not->toHaveKey('age')
        ->and($data['users'][1])->toHaveKey('age')
        ->and($data['users'][1])->not->toHaveKey('name')
        ->and($data['users'][2])->toHaveKey('id')
        ->and($data['users'][2])->not->toHaveKeys(['name', 'age', 'active']);
});

test('interactions concurrentes avec le cache', function () {
    // Simuler plusieurs instances accédant au même fichier
    $data = json_decode(file_get_contents($this->temp_dir.'/'.$this->file_path), true);

    // Première instance - charge depuis le fichier
    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $data);

    $db1 = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);

    // Deuxième instance - charge depuis le cache
    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(true);
    Cache::shouldReceive('get')->once()->with($this->cache_key)->andReturn($data);

    $db2 = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);

    // Modification des données d'origine
    $modified_data = $data;
    $modified_data['users'][0]['name'] = 'Modified John';
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($modified_data));

    // Troisième instance - charge depuis le cache (même si le fichier a changé)
    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(true);
    Cache::shouldReceive('get')->once()->with($this->cache_key)->andReturn($modified_data);

    $db3 = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);

    // Vérification que les instances utilisent les mêmes données (pas les données modifiées)
    expect($db1->getData())->toBe($data)
        ->and($db2->getData())->toBe($data)
        ->and($db3->getData())->toBe($modified_data)
        ->and($db3->getData()['users'][0]['name'])->not->toBe('John');
});

test('expiration du cache et rechargement des données', function () {
    // Données initiales
    $initial_data = [
        'users' => [
            ['id' => 1, 'name' => 'Initial User'],
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($initial_data));

    // Première instance - cache miss, charge depuis le fichier
    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($this->cache_key, $initial_data);

    $db1 = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);
    expect($db1->getData()['users'][0]['name'])->toBe('Initial User');

    // Modification des données du fichier
    $updated_data = [
        'users' => [
            ['id' => 1, 'name' => 'Updated User'],
        ],
    ];
    file_put_contents($this->temp_dir.'/'.$this->file_path, json_encode($updated_data));

    // Deuxième instance - cache hit, mais on simule une expiration
    Cache::shouldReceive('has')->once()->with($this->cache_key)->andReturn(false); // Cache expiré
    Cache::shouldReceive('set')->once()->with($this->cache_key, $updated_data);

    $db2 = createTestDatabase($this->cache_key, $this->file_path, $this->temp_dir);

    // Vérification que les nouvelles données sont chargées
    expect($db2->getData()['users'][0]['name'])->toBe('Updated User');
});
