<?php

namespace Dimer47\LaravelFileDatabase\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use SimpleXMLElement;

class XmlDatabase extends FileDatabase
{
    private string $cache_key;

    private string $file_path;

    protected array $data;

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
            $fileContent = file_get_contents($file_path);

            $encoding = mb_detect_encoding($fileContent, ['UTF-8', 'ISO-8859-1', 'ASCII'], true);
            if ($encoding && $encoding !== 'UTF-8') {
                $fileContent = mb_convert_encoding($fileContent, 'UTF-8', $encoding);
            }

            try {
                $xmlElement = new SimpleXMLElement($fileContent, LIBXML_NOCDATA | LIBXML_NOERROR);
                $data = $this->convertXmlToArray($xmlElement);
            } catch (Exception $e) {
                // Loguer ou ignorer les exceptions ici si elles sont connues
                throw new Exception('Parsing error: '.$e->getMessage());
            }

            if ($data === false || ! is_array($data)) {
                throw new Exception('Failed to parse XML file: '.$file_path);
            }

            Cache::set($this->cache_key, $data);
        } else {
            $data = Cache::get($this->cache_key);
        }

        $this->data = $data;
    }

    /**
     * Convertit un objet SimpleXMLElement en tableau associatif
     */
    private function convertXmlToArray($xml): array
    {
        $array = json_decode(json_encode($xml), true);

        array_walk_recursive($array, function (&$value) {
            if (is_string($value)) {
                if (! mb_check_encoding($value, 'UTF-8')) {
                    $encoding = mb_detect_encoding($value, ['UTF-8', 'ISO-8859-1', 'ASCII'], true);
                    if ($encoding) {
                        $value = mb_convert_encoding($value, 'UTF-8', $encoding);
                    }
                }
            }
        });

        return $array;
    }
}
