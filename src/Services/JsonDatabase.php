<?php

namespace Dimer47\LaravelFileDatabase\Services;

use Exception;
use Illuminate\Support\Facades\Cache;

class JsonDatabase extends FileDatabase
{
    private string $cache_key;

    private string $file_path;

    /**
     * @throws \Psr\SimpleCache\InvalidArgumentException
     * @throws \Exception
     */
    public function __construct(string $cache_key, string $file_path, string $memory_limit = '1024M')
    {
        ini_set('memory_limit', $memory_limit);

        $this->cache_key = $cache_key;
        $this->file_path = $file_path;

        $file_path = $this->getFilePath($this->file_path);
        if (! file_exists($file_path)) {
            throw new Exception('File not found: '.$file_path);
        }

        if (! Cache::has($this->cache_key)) {
            $data = json_decode(file_get_contents($file_path), true);

            if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Failed to parse JSON file: '.$file_path.' - Error: '.json_last_error_msg());
            }

            Cache::set($this->cache_key, $data);
        } else {
            $data = Cache::get($this->cache_key);
        }

        $this->data = $data;
    }
}
