<?php

namespace Core\Csv;

class QueryBuilder
{
    protected string $modelClass;

    protected array $wheres = [];

    protected array $orders = [];

    protected ?int $limit = null;

    protected ?int $offset = null;

    protected array $columns = [];

    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;
    }

    public function where(string $column, $operator = null, $value = null): static
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = [
            'type' => 'basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => 'and',
        ];

        return $this;
    }

    public function orWhere(string $column, $operator = null, $value = null): static
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = [
            'type' => 'basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => 'or',
        ];

        return $this;
    }

    public function whereIn(string $column, array $values): static
    {
        $this->wheres[] = [
            'type' => 'in',
            'column' => $column,
            'values' => $values,
            'boolean' => 'and',
        ];

        return $this;
    }

    public function whereNotIn(string $column, array $values): static
    {
        $this->wheres[] = [
            'type' => 'not_in',
            'column' => $column,
            'values' => $values,
            'boolean' => 'and',
        ];

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->orders[] = [
            'column' => $column,
            'direction' => strtolower($direction) === 'desc' ? 'desc' : 'asc',
        ];

        return $this;
    }

    public function latest(string $column = 'id'): static
    {
        return $this->orderBy($column, 'desc');
    }

    public function oldest(string $column = 'id'): static
    {
        return $this->orderBy($column, 'asc');
    }

    public function limit(int $value): static
    {
        $this->limit = $value;
        return $this;
    }

    public function take(int $value): static
    {
        return $this->limit($value);
    }

    public function offset(int $value): static
    {
        $this->offset = $value;
        return $this;
    }

    public function skip(int $value): static
    {
        return $this->offset($value);
    }

    public function select(array $columns): static
    {
        $this->columns = $columns;
        return $this;
    }

    public function get(): array
    {
        $data = $this->applyFilters($this->getBaseData());

        return array_map(function ($row) {
            return new $this->modelClass($row);
        }, $data);
    }

    public function first(): ?Model
    {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function count(): int
    {
        $originalLimit = $this->limit;
        $originalOffset = $this->offset;
        $this->limit = null;
        $this->offset = null;

        $result = count($this->applyFilters($this->getBaseData()));

        $this->limit = $originalLimit;
        $this->offset = $originalOffset;

        return $result;
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function pluck(string $column): array
    {
        $data = $this->applyFilters($this->getBaseData());
        return array_column($data, $column);
    }

    public function value(string $column)
    {
        $first = $this->first();
        return $first ? $first->$column : null;
    }

    public function paginate(int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $page = $page ?? (int) ($_GET['page'] ?? 1);
        $page = max(1, $page);

        $total = $this->count();
        $this->limit($perPage)->offset(($page - 1) * $perPage);
        $items = array_map(fn($row) => new $this->modelClass($row), $this->applyFilters($this->getBaseData()));

        return new LengthAwarePaginator($items, $total, $perPage, $page);
    }


    protected function getBaseData(): array
    {
        $this->modelClass::ensureLoadedPublic();
        return $this->modelClass::getStaticCache();
    }

    protected function applyFilters(array $data): array
    {
        if (!empty($this->wheres)) {
            $data = array_filter($data, function ($row) {
                return $this->passWhere($row);
            });
            $data = array_values($data);
        }

        if (!empty($this->orders)) {
            usort($data, function ($a, $b) {
                foreach ($this->orders as $order) {
                    $col = $order['column'];
                    $dir = $order['direction'];

                    $valA = $a[$col] ?? null;
                    $valB = $b[$col] ?? null;

                    if ($valA == $valB) {
                        continue;
                    }

                    if (is_numeric($valA) && is_numeric($valB)) {
                        $cmp = $valA <=> $valB;
                    } else {
                        $cmp = strcmp((string) $valA, (string) $valB);
                    }

                    return $dir === 'desc' ? -$cmp : $cmp;
                }
                return 0;
            });
        }

        if ($this->offset !== null || $this->limit !== null) {
            $data = array_slice(
                $data,
                $this->offset ?? 0,
                $this->limit,
            );
        }

        if (!empty($this->columns)) {
            $data = array_map(function ($row) {
                $filtered = [];
                foreach ($this->columns as $col) {
                    $filtered[$col] = $row[$col] ?? null;
                }
                return $filtered;
            }, $data);
        }

        return $data;
    }

    protected function passWhere(array $row): bool
    {
        $result = true;

        foreach ($this->wheres as $where) {
            $pass = $this->evaluateWhere($row, $where);

            if ($where['boolean'] === 'and') {
                $result = $result && $pass;
            } else {
                $result = $result || $pass;
            }
        }

        return $result;
    }

    protected function evaluateWhere(array $row, array $where): bool
    {
        $column = $where['column'];
        $value = $row[$column] ?? null;

        switch ($where['type']) {
            case 'in':
                return in_array($value, $where['values']);
            case 'not_in':
                return !in_array($value, $where['values']);
            case 'basic':
            default:
                $op = $where['operator'];
                $target = $where['value'];

                return match ($op) {
                    '=', '==' => $value == $target,
                    '!=', '<>' => $value != $target,
                    '>' => $value > $target,
                    '>=' => $value >= $target,
                    '<' => $value < $target,
                    '<=' => $value <= $target,
                    'like' => $this->like($value, $target),
                    default => $value == $target,
                };
        }
    }

    protected function like($value, string $pattern): bool
    {
        $pattern = str_replace(['%', '_'], ['.*', '.'], preg_quote($pattern, '/'));
        return (bool) preg_match('/^' . $pattern . '$/i', (string) $value);
    }

}
