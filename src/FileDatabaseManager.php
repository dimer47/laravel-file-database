<?php

namespace Dimer47\LaravelFileDatabase;

use Dimer47\LaravelFileDatabase\Services\FileDatabase;
use Dimer47\LaravelFileDatabase\Services\JsonDatabase;
use Dimer47\LaravelFileDatabase\Services\XmlDatabase;
use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;

class FileDatabaseManager
{
    protected Application $app;

    protected array $databases = [];

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Get a database instance by name.
     *
     * @param string $name The name of the database configuration
     *
     * @throws InvalidArgumentException
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function database(string $name): FileDatabase
    {
        if (! isset($this->databases[$name])) {
            $this->databases[$name] = $this->createDatabase($name);
        }

        return $this->databases[$name];
    }

    /**
     * Create a new database instance.
     *
     * @param string $name The name of the database configuration
     *
     * @throws InvalidArgumentException
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    protected function createDatabase(string $name): FileDatabase
    {
        $config = $this->getDatabaseConfig($name);

        if (! isset($config['type'], $config['cache_key'], $config['file_path'], $config['memory_limit'])) {
            throw new InvalidArgumentException("Invalid database configuration for [$name].");
        }

        return match ($config['type']) {
            'json' => new JsonDatabase(
                $config['cache_key'],
                $config['file_path'],
                $config['memory_limit']
            ),
            'xml' => new XmlDatabase(
                $config['cache_key'],
                $config['file_path'],
                $config['memory_limit']
            ),
            default => throw new InvalidArgumentException("Database type [{$config['type']}] not supported."),
        };
    }

    /**
     * Get the database configuration.
     *
     * @param  string  $name  The name of the database configuration
     *
     * @throws InvalidArgumentException
     */
    protected function getDatabaseConfig(string $name): array
    {
        $config = config('file-database.databases.'.$name);

        if (is_null($config)) {
            throw new InvalidArgumentException("Database [$name] not configured.");
        }

        return $config;
    }
}
