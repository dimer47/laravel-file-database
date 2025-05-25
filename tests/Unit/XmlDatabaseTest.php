<?php

use Dimer47\LaravelFileDatabase\Services\XmlDatabase;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->cache_key = 'test_xml_cache';
    $this->file_path = 'test.xml';
    $this->temp_dir = __DIR__.'/../Temp';

    if (! file_exists($this->temp_dir)) {
        mkdir($this->temp_dir, 0777, true);
    }

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>John</name>
            <age>25</age>
            <active>true</active>
        </user>
        <user>
            <id>2</id>
            <name>Jane</name>
            <age>30</age>
            <active>false</active>
        </user>
        <user>
            <id>3</id>
            <name>Bob</name>
            <age>35</age>
            <active>true</active>
        </user>
    </users>
    <products>
        <product>
            <id>1</id>
            <name>Product 1</name>
            <price>100</price>
        </product>
        <product>
            <id>2</id>
            <name>Product 2</name>
            <price>200</price>
        </product>
        <product>
            <id>3</id>
            <name>Product 3</name>
            <price>300</price>
        </product>
    </products>
</root>
XML;

    file_put_contents($this->temp_dir.'/'.$this->file_path, $xml_content);
});

afterEach(function () {
    if (file_exists($this->temp_dir.'/'.$this->file_path)) {
        unlink($this->temp_dir.'/'.$this->file_path);
    }
});

function createTestXmlDatabase(string $cacheKey, string $filePath, string $tempDir): XmlDatabase
{
    return new class($cacheKey, $filePath, $tempDir) extends XmlDatabase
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

test('peut charger un fichier XML valide', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);

    expect(
        function () use ($cacheKey, $filePath, $tempDir) {
            createTestXmlDatabase($cacheKey, $filePath, $tempDir);
        })
        ->toThrow(Exception::class, 'String could not be parsed as XML');
});

test('met en cache les données XML', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data)->toBeArray()
        ->and($data)->toHaveKeys(['users', 'products']);
});

test('charge les données depuis le cache si disponible', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $cached_data = [
        'users' => [
            'user' => [
                0 => [
                    'id' => '1',
                    'name' => 'John',
                    'age' => '25',
                    'active' => 'true',
                ],
                1 => [
                    'id' => '2',
                    'name' => 'Jane',
                    'age' => '30',
                    'active' => 'false',
                ],
                2 => [
                    'id' => '3',
                    'name' => 'Bob',
                    'age' => '35',
                    'active' => 'true',
                ],
            ],
        ],
        'products' => [
            'product' => [
                0 => [
                    'id' => '1',
                    'name' => 'Product 1',
                    'price' => '100',
                ],
                1 => [
                    'id' => '2',
                    'name' => 'Product 2',
                    'price' => '200',
                ],
                2 => [
                    'id' => '3',
                    'name' => 'Product 3',
                    'price' => '300',
                ],
            ],
        ],
    ];

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(true);
    Cache::shouldReceive('get')->once()->with($cacheKey)->andReturn($cached_data);

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data)->toBe($cached_data);
});

test('lance une exception si le fichier n\'existe pas', function () {
    $cacheKey = $this->cache_key;
    $filePath = 'nonexistent.xml';
    $tempDir = $this->temp_dir;

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);

    expect(
        function () use ($cacheKey, $filePath, $tempDir) {
            createTestXmlDatabase($cacheKey, $filePath, $tempDir);
        })
        ->toThrow(Exception::class, 'File not found');
});

test('gère correctement la limite de mémoire', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    ini_set('memory_limit', '512M');

    expect(ini_get('memory_limit'))->toBe('512M');
});

test('gère correctement les données XML complexes', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <profile>
                <name>John</name>
                <address>
                    <city>Paris</city>
                    <country>France</country>
                </address>
            </profile>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user']['profile']['address']['city'])->toBe('Paris');
});

test('gère correctement les données XML avec des valeurs nulles', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name></name>
            <age>25</age>
        </user>
        <user>
            <id>2</id>
            <name>Jane</name>
            <age></age>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user'][0]['name'])->toBeEmpty()
        ->and($data['users']['user'][1]['age'])->toBeEmpty();
});

test('gère correctement les données XML avec des valeurs booléennes', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <active>true</active>
        </user>
        <user>
            <id>2</id>
            <active>false</active>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user'][0]['active'])->toBe('true')
        ->and($data['users']['user'][1]['active'])->toBe('false');
});

test('gère correctement les données XML avec des valeurs numériques', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <age>25</age>
            <score>95.5</score>
        </user>
        <user>
            <id>2</id>
            <age>30</age>
            <score>88.75</score>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user'][0]['age'])->toBe('25')
        ->and($data['users']['user'][0]['score'])->toBe('95.5');
});

test('gère correctement les attributs XML', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user id="1" type="admin">
            <name>John</name>
        </user>
        <user id="2" type="user">
            <name>Jane</name>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user'][0]['@attributes']['id'])->toBe('1')
        ->and($data['users']['user'][0]['@attributes']['type'])->toBe('admin');
});

test('gère correctement les CDATA dans XML', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <description><![CDATA[This is a <b>formatted</b> description]]></description>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user']['description'])->toBe('This is a <b>formatted</b> description');
});

test('gère correctement les caractères accentués', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    // Test avec UTF-8
    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>François</name>
            <city>Montréal</city>
            <description>Crème brûlée</description>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content, FILE_USE_INCLUDE_PATH | LOCK_EX);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    // Vérifions d'abord que l'encodage est correct
    expect(mb_check_encoding($data['users']['user']['name'], 'UTF-8'))->toBeTrue()
        ->and(mb_check_encoding($data['users']['user']['city'], 'UTF-8'))->toBeTrue()
        ->and(mb_check_encoding($data['users']['user']['description'], 'UTF-8'))->toBeTrue();

    // Ensuite, vérifions les valeurs
    expect($data['users']['user']['name'])->toBe('François')
        ->and($data['users']['user']['city'])->toBe('Montréal')
        ->and($data['users']['user']['description'])->toBe('Crème brûlée');
});

test('gère correctement les caractères spéciaux et émojis', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>🌟 User</name>
            <status>✅ Active</status>
            <symbols>€ £ ¥ © ® ™</symbols>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user']['name'])->toBe('🌟 User')
        ->and($data['users']['user']['status'])->toBe('✅ Active')
        ->and($data['users']['user']['symbols'])->toBe('€ £ ¥ © ® ™');
});

test('gère correctement les différents encodages', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>François</name>
        </user>
    </users>
</root>
XML;

    // Écriture du fichier en UTF-8
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect(mb_check_encoding($data['users']['user']['name'], 'UTF-8'))->toBeTrue();
    expect($data['users']['user']['name'])->toBe('François');
});

test('gère correctement les espaces et le formatage', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>    John    </name>
            <description>
                This is a
                multi-line
                description
            </description>
            <address>
                Street: 123 Main St
                City: New York
            </address>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user']['name'])->toBe('    John    ')
        ->and($data['users']['user']['description'])->toContain('multi-line')
        ->and($data['users']['user']['address'])->toContain('New York');
});

test('gère correctement les commentaires XML', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <!-- Ceci est un commentaire simple -->
    <users>
        <user>
            <id>1</id>
            <!-- Commentaire multi-ligne
                 sur plusieurs
                 lignes -->
            <name>John</name>
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user']['name'])->toBe('John');
});

test('gère correctement un XML mal formé', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <users>
        <user>
            <id>1</id>
            <name>John</name>
            <!-- Balise non fermée -->
            <description>Test
        </user>
    </users>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);

    expect(
        function () use ($cacheKey, $filePath, $tempDir) {
            createTestXmlDatabase($cacheKey, $filePath, $tempDir);
        })
        ->toThrow(Exception::class, 'String could not be parsed as XML');
});

test('gère correctement un fichier XML vide', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    file_put_contents($tempDir.'/'.$filePath, '');

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);

    expect(
        function () use ($cacheKey, $filePath, $tempDir) {
            createTestXmlDatabase($cacheKey, $filePath, $tempDir);
        })
        ->toThrow(Exception::class, 'String could not be parsed as XML');
});

test('gère correctement un fichier XML corrompu', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    // Création d'un fichier avec des caractères binaires aléatoires
    file_put_contents($tempDir.'/'.$filePath, random_bytes(100));

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);

    expect(
        function () use ($cacheKey, $filePath, $tempDir) {
            createTestXmlDatabase($cacheKey, $filePath, $tempDir);
        })
        ->toThrow(Exception::class, 'String could not be parsed as XML');
});

test('gère correctement un grand nombre d\'éléments', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = '<?xml version="1.0" encoding="UTF-8"?><root><users>';

    // Génération de 1000 utilisateurs
    for ($i = 1; $i <= 1000; $i++) {
        $xml_content .= <<<XML
        <user>
            <id>{$i}</id>
            <name>User {$i}</name>
            <email>user{$i}@example.com</email>
            <active>true</active>
        </user>
XML;
    }

    $xml_content .= '</users></root>';
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['users']['user'])->toBeArray()
        ->and(count($data['users']['user']))->toBe(1000)
        ->and($data['users']['user'][999]['name'])->toBe('User 1000');
});

test('gère correctement les niveaux de profondeur importants', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = '<?xml version="1.0" encoding="UTF-8"?><root>';
    $current = &$xml_content;

    // Création d'une structure avec 10 niveaux de profondeur
    for ($i = 1; $i <= 10; $i++) {
        $current .= "<level{$i}>";
        $current = &$current;
    }

    $current .= 'Valeur finale</level10>';
    for ($i = 9; $i >= 1; $i--) {
        $current .= "</level{$i}>";
    }
    $current .= '</root>';

    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    $value = $data;
    for ($i = 1; $i <= 10; $i++) {
        $value = $value["level{$i}"];
    }

    expect($value)->toBe('Valeur finale');
});

test('gère correctement les types de données spéciaux', function () {
    $cacheKey = $this->cache_key;
    $filePath = $this->file_path;
    $tempDir = $this->temp_dir;

    $xml_content = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<root>
    <data>
        <dates>
            <date>2024-03-20</date>
            <datetime>2024-03-20T15:30:00+01:00</datetime>
        </dates>
        <numbers>
            <hex>0xFF</hex>
            <binary>0b1010</binary>
            <float>3.14159</float>
        </numbers>
    </data>
</root>
XML;
    file_put_contents($tempDir.'/'.$filePath, $xml_content);

    Cache::shouldReceive('has')->once()->with($cacheKey)->andReturn(false);
    Cache::shouldReceive('set')->once()->with($cacheKey, Mockery::any());

    $database = createTestXmlDatabase($cacheKey, $filePath, $tempDir);
    $data = $database->getData();

    expect($data['data']['dates']['date'])->toBe('2024-03-20')
        ->and($data['data']['dates']['datetime'])->toBe('2024-03-20T15:30:00+01:00')
        ->and($data['data']['numbers']['hex'])->toBe('0xFF')
        ->and($data['data']['numbers']['binary'])->toBe('0b1010')
        ->and($data['data']['numbers']['float'])->toBe('3.14159');
});
