<?php

namespace Dimer47\LaravelFileDatabase\Services;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

abstract class FileDatabase
{
    protected array $data;

    private const SPECIAL_PARAMS = [
        '_select', '_limit', '_offset', '_per_page', '_page', '_first', '_last', '_count', '_unique',
        '_sortByAsc', '_sortByDesc', '_discovery',
    ];

    private const OPERATOR_NOT_EQUAL = '_NE';

    private const OPERATOR_LESS_THAN = '_LT';

    private const OPERATOR_LESS_THAN_EQUAL = '_LTE';

    private const OPERATOR_GREATER_THAN = '_GT';

    private const OPERATOR_GREATER_THAN_EQUAL = '_GTE';

    private const OPERATOR_LIKE = '_LIKE';

    private function isComparisonOperator(string $key): bool
    {
        return collect([
            self::OPERATOR_NOT_EQUAL,
            self::OPERATOR_LESS_THAN,
            self::OPERATOR_LESS_THAN_EQUAL,
            self::OPERATOR_GREATER_THAN,
            self::OPERATOR_GREATER_THAN_EQUAL,
            self::OPERATOR_LIKE,
        ])->contains(fn ($operator) => str_ends_with($key, $operator));
    }

    private function applyComparisonFilter($key, $value, $item): bool
    {
        $operators = [
            self::OPERATOR_NOT_EQUAL => fn ($current, $value) => $current != $value,
            self::OPERATOR_LESS_THAN => function ($current, $value) {
                if ($current === null) {
                    return false;
                }

                return $current < $value;
            },
            self::OPERATOR_LESS_THAN_EQUAL => function ($current, $value) {
                if ($current === null) {
                    return false;
                }

                return $current <= $value;
            },
            self::OPERATOR_GREATER_THAN => function ($current, $value) {
                if ($current === null) {
                    return false;
                }

                return $current > $value;
            },
            self::OPERATOR_GREATER_THAN_EQUAL => function ($current, $value) {
                if ($current === null) {
                    return false;
                }

                return $current >= $value;
            },
            self::OPERATOR_LIKE => function ($current, $value) {
                if ($current === null) {
                    return false;
                }
                $target = Str::lower((string) $current);
                $pattern = preg_quote(Str::lower($value), '/');
                $pattern = str_replace('%', '.*', $pattern);

                return preg_match("/^$pattern$/", $target);
            },
        ];

        foreach ($operators as $suffix => $operation) {
            if (str_ends_with($key, $suffix)) {
                $realKey = Str::beforeLast($key, $suffix);
                $currentValue = data_get($item, $realKey);

                if (! $operation($currentValue, $value)) {
                    return false;
                }
            }
        }

        return true; // Default exact match
    }

    const CONFLICTING_PAIRS_SPECIAL_PARAMS = [
        ['first', 'last'],
        ['limit', 'per_page'],
        ['limit', 'first'],
        ['limit', 'last'],
        ['per_page', 'first'],
        ['per_page', 'last'],
        ['first', 'offset'],
        ['last', 'offset'],
    ];

    final public function query(Request $request, $path = null): array
    {
        try {
            $path = $path ? explode('/', $path) : [];
            $queryParams = $this->filterSpecialParams($request->query());

            $this->checkMalformedQuery($queryParams);

            $subData = empty($path) ? $this->data : Arr::get($this->data, implode('.', $path), []);
            $collection = collect($subData);
            $originalCollection = clone $collection;

            if (! $collection->isNotEmpty()) {
                return $this->buildResponse(404, [], $originalCollection, $path, $queryParams, [], ['message' => 'No data found at the given path.']);
            }

            $inObject = $this->isObject($collection);
            $inCollection = $this->isCollection($collection);

            if ($queryParams['discovery']) {
                return $this->handleDiscovery($collection, $originalCollection, $inCollection, $path, $queryParams);
            }

            if (! empty($queryParams['filters'])) {
                $collection = $this->applyFilters($collection, $queryParams['filters']);
            }

            if ($queryParams['count']) {
                return $this->buildResponse(200, $collection->count(), $originalCollection, $path, $queryParams);
            }

            $collection = $this->addIds($collection);
            $collection = $this->applySelect($collection, $queryParams['select'], $inObject);
            $collection = $this->applyUnique($collection, $queryParams['unique'], $inObject);
            $collection = $this->applySorting($collection, $queryParams['sortAsc'], $queryParams['sortDesc']);
            $collection = $this->applyLimits($collection, $queryParams);

            $data = $inObject ? $collection : $collection->values();

            return $this->buildResponse(200, $data, $originalCollection, $path, $queryParams);
        } catch (InvalidArgumentException $e) {
            return $this->buildResponse(400, null, null, $path, $queryParams, [], ['message' => $e->getMessage()]);
        } catch (Exception $e) {
            return $this->buildResponse(500, null, null, $path, $queryParams, [], ['message' => 'Internal server error: '.$e->getMessage()]);
        }
    }

    private function undot_array_or_object(array|object $input): array
    {
        if (is_object($input)) {
            $input = json_decode(json_encode($input), true);
        }

        $result = [];

        foreach ($input as $key => $value) {
            Arr::set($result, $key, $value);
        }

        return $result;
    }

    private function filterSpecialParams(array $query): array
    {
        $specialParams = array_intersect_key($query, array_flip(self::SPECIAL_PARAMS));
        $filters = Arr::dot(array_diff_key($query, $specialParams));

        return [
            'select' => $specialParams['_select'] ?? null,
            'limit' => isset($specialParams['_limit']) && $specialParams['_limit'] !== '' ? (int) $specialParams['_limit'] : null,
            'offset' => isset($specialParams['_offset']) && $specialParams['_offset'] !== '' ? (int) $specialParams['_offset'] : null,
            'per_page' => isset($specialParams['_per_page']) && $specialParams['_per_page'] !== '' ? (int) $specialParams['_per_page'] : null,
            'page' => isset($specialParams['_page']) && $specialParams['_page'] !== '' ? (int) $specialParams['_page'] : null,
            'discovery' => array_key_exists('_discovery', $specialParams),
            'first' => array_key_exists('_first', $specialParams) ? isset($specialParams['_first']) ? (int) $specialParams['_first'] : 1 : null,
            'last' => array_key_exists('_last', $specialParams) ? isset($specialParams['_last']) ? (int) $specialParams['_last'] : 1 : null,
            'count' => array_key_exists('_count', $specialParams),
            'unique' => array_unique(isset($specialParams['_unique']) ? explode(',', $specialParams['_unique']) : []),
            'sortAsc' => array_unique(isset($specialParams['_sortByAsc']) ? explode(',', $specialParams['_sortByAsc']) : []),
            'sortDesc' => array_unique(isset($specialParams['_sortByDesc']) ? explode(',', $specialParams['_sortByDesc']) : []),
            'filters' => $filters,
        ];
    }

    private function isObject(Collection $collection): bool
    {
        return $collection->keys()->every(fn ($key) => ! is_numeric($key));
    }

    private function isCollection(Collection $collection): bool
    {
        return $collection->keys()->every(fn ($key) => is_numeric($key));
    }

    private function handleDiscovery(Collection $collection, Collection $originalCollection, $inCollection, $path, $queryParams): array
    {
        if ($inCollection) {
            return ['status' => 400, 'message' => 'Discovery is not supported for this path'];
        }

        $collection = $collection->keys();
        $collection = $this->applyLimits($collection, $queryParams);

        return $this->buildResponse(200, $collection, $originalCollection, $path, $queryParams);
    }

    private function applyFilters(Collection $collection, $filters): Collection
    {
        return $collection->filter(function ($item) use ($filters) {
            foreach ($filters as $key => $value) {
                $value = $this->autoCastValue($value);

                if ($this->isComparisonOperator($key)) {
                    // Pour les opérateurs de comparaison, on garde la logique existante
                    if (! $this->applyComparisonFilter($key, $value, $item)) {
                        return false;
                    }
                } else {
                    // Pour le filtrage exact, on utilise data_get directement
                    $current = data_get($item, $key);

                    if (is_string($current) && is_numeric($current)) {
                        $current += 0;
                    }

                    if ((string) $current !== (string) $value) {
                        return false;
                    }
                }
            }

            return true;
        });
    }

    private function autoCastValue($value): float|bool|int|string|null
    {
        return match (true) {
            $value === 'true' => true,
            $value === 'false' => false,
            $value === 'null' => null,
            is_numeric($value) => $value + 0,
            default => $value,
        };
    }

    private function addIds(Collection $collection): Collection
    {
        return $collection->map(function ($item, $key) {
            if (is_array($item) && is_numeric($key)) {
                return [
                    '_id' => $key,
                    ...$item,
                ];
            }

            return $item;
        });
    }

    private function applySelect(Collection $collection, $select, $inObject): Collection
    {
        if (! $select) {
            return $collection;
        }

        $fields = explode(',', $select);

        return $inObject
            ? $collection->only($fields)
            : $collection->map(function ($item) use ($fields) {
                $result = [];
                foreach ($fields as $field) {
                    $value = data_get($item, $field);
                    if ($value !== null) {
                        $keys = explode('.', $field);
                        $current = &$result;
                        foreach ($keys as $i => $key) {
                            if ($i === count($keys) - 1) {
                                $current[$key] = $value;
                            } else {
                                if (! isset($current[$key])) {
                                    $current[$key] = [];
                                }
                                $current = &$current[$key];
                            }
                        }
                    }
                }

                return $result;
            });
    }

    private function applySorting(Collection $collection, $sortAsc, $sortDesc): Collection
    {
        foreach ($sortAsc as $key) {
            $collection = $collection->sortBy(function ($item) use ($key) {
                $value = data_get($item, $key);

                return $value === null ? PHP_FLOAT_MAX : $value;
            });
        }

        foreach ($sortDesc as $key) {
            $collection = $collection->sortByDesc(function ($item) use ($key) {
                $value = data_get($item, $key);

                return $value === null ? PHP_FLOAT_MIN : $value;
            });
        }

        return $collection;
    }

    private function applyUnique(Collection $collection, $unique, $inObject): Collection
    {
        if (! $unique || ! $collection->isNotEmpty() || $inObject) {
            return $collection;
        }

        return $collection->unique($unique);
    }

    private function applyLimits(Collection $collection, $queryParams): Collection
    {
        if (! is_null($queryParams['limit'])) {
            return $collection->slice($queryParams['offset'] ?? 0, $queryParams['limit']);
        } elseif (! is_null($queryParams['per_page'])) {
            $queryParams['page'] = $queryParams['page'] ?? 1;
            $offset = ($queryParams['page'] - 1) * $queryParams['per_page'];

            return $collection->slice($offset, $queryParams['per_page']);
        } elseif (! is_null($queryParams['first'])) {
            return $collection->slice(0, $queryParams['first']);
        } elseif (! is_null($queryParams['last'])) {
            return $collection->slice(-$queryParams['last']);
        }

        return $collection;
    }

    private function buildResponse(
        int $status,
        array|Collection|string|int|float|null $data,
        array|Collection|null $originalCollection,
        array $path,
        array $queryParams,
        array $meta = [],
        array $others = []
    ): array {
        return array_merge([
            'status' => $status,
            'data' => $data,
            'query' => $queryParams['filters'],
            'path' => implode('/', $path),
            'meta' => (function () use ($originalCollection, $queryParams, $meta, $data) {
                $d = [];

                if (is_countable($data) && is_countable($originalCollection)) {
                    $d['count'] = count($data);
                    $d['total'] = count($originalCollection);

                    if ($queryParams['limit'] !== null) {
                        $d['limit'] = $queryParams['limit'];
                    }
                    if ($queryParams['offset'] !== null) {
                        $d['offset'] = $queryParams['offset'];
                    }
                    if ($queryParams['per_page'] !== null) {
                        $d['per_page'] = $queryParams['per_page'];
                    }
                    if ($queryParams['page'] !== null) {
                        $d['page'] = $queryParams['page'];
                    }
                    if ($queryParams['first'] !== null) {
                        $d['first'] = $queryParams['first'] === 1 ? true : $queryParams['first'];
                    }
                    if ($queryParams['last'] !== null) {
                        $d['last'] = $queryParams['last'] === 1 ? true : $queryParams['last'];
                    }
                }

                if ($queryParams['discovery']) {
                    $d['discovery'] = true;
                }
                if ($queryParams['select']) {
                    $d['select'] = explode(',', $queryParams['select']);
                }
                if ($queryParams['unique']) {
                    $d['unique'] = $queryParams['unique'];
                }
                if ($queryParams['sortAsc']) {
                    $d['sortAsc'] = $queryParams['sortAsc'];
                }
                if ($queryParams['sortDesc']) {
                    $d['sortDesc'] = $queryParams['sortDesc'];
                }

                return array_merge($d, $meta);
            })(),
        ], $others);
    }

    private function checkMalformedQuery(array $queryParams): void
    {
        foreach (self::CONFLICTING_PAIRS_SPECIAL_PARAMS as [$param1, $param2]) {
            if (! empty($queryParams[$param1]) && ! empty($queryParams[$param2])) {
                throw new InvalidArgumentException("Both _$param1 and _$param2 cannot be set at the same time.");
            }
        }

        if (! is_null($queryParams['page'])) {
            if ($queryParams['page'] <= 0) {
                throw new InvalidArgumentException('Page must be greater than 0.');
            }
        }
        if (! is_null($queryParams['per_page'])) {
            if ($queryParams['per_page'] <= 0) {
                throw new InvalidArgumentException('Per_page must be greater than 0.');
            }
        }
    }

    public function getData(): array
    {
        return $this->data;
    }

    protected function getFilePath(string $file_path): string
    {
        return base_path($file_path);
    }
}
