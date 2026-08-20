<?php

namespace Core\Database;

use PDO;

class QueryBuilder
{
    protected PDO $pdo;
    protected string $table;
    protected string $modelClass;

    protected array $wheres = [];
    protected array $bindings = [];
    protected array $orders = [];
    protected array $selects = ['*'];
    protected ?int $limit = null;
    protected ?int $offset = null;
    protected array $joins = [];

    public function __construct(PDO $pdo, string $table, string $modelClass)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->modelClass = $modelClass;
    }

    // ==================== SELECT ====================

    public function select(string|array $columns): static
    {
        $this->selects = is_array($columns) ? $columns : func_get_args();
        return $this;
    }

    // ==================== WHERE ====================

    public function where(string $column, mixed $operator = null, mixed $value = null): static
    {
        // where('name', 'John') -> operator = '='
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = [
            'type' => 'AND',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
        ];

        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere(string $column, mixed $operator = null, mixed $value = null): static
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = [
            'type' => 'OR',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
        ];

        $this->bindings[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): static
    {
        if (empty($values)) {
            // whereIn rỗng -> luôn false
            $this->wheres[] = [
                'type' => 'AND',
                'column' => $column,
                'operator' => 'IN',
                'value' => [null],
                'raw' => '1 = 0',
            ];
            return $this;
        }

        $this->wheres[] = [
            'type' => 'AND',
            'column' => $column,
            'operator' => 'IN',
            'value' => $values,
        ];

        foreach ($values as $value) {
            $this->bindings[] = $value;
        }

        return $this;
    }

    // ==================== JOIN ====================

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): static
    {
        $this->joins[] = compact('type', 'table', 'first', 'operator', 'second');
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    // ==================== ORDER / LIMIT ====================

    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $this->orders[] = compact('column', 'direction');
        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): static
    {
        $this->offset = $offset;
        return $this;
    }

    // ==================== BUILD SQL ====================

    protected function buildSelect(): string
    {
        $sql = 'SELECT ' . implode(', ', $this->selects);
        $sql .= ' FROM `' . $this->table . '`';

        // JOIN
        foreach ($this->joins as $join) {
            $sql .= " {$join['type']} JOIN `{$join['table']}` ON {$join['first']} {$join['operator']} {$join['second']}";
        }

        // WHERE
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ';
            $parts = [];

            foreach ($this->wheres as $i => $where) {
                $prefix = $i === 0 ? '' : " {$where['type']}";

                if (isset($where['raw'])) {
                    $parts[] = $prefix . $where['raw'];
                    continue;
                }

                if ($where['operator'] === 'IN') {
                    $placholders = implode(', ', array_fill(0, count($where['value']), '?'));
                    $parts[] = $prefix . "`{$where['column']}` IN ({$placholders})";
                } else {
                    $parts[] = $prefix . "`{$where['column']}` {$where['operator']} ?";
                }
            }

            $sql .= implode('', $parts);
        }

        // ORDER BY
        if (!empty($this->orders)) {
            $orderParts = array_map(
                fn($o) => "`{$o['column']}` {$o['direction']}",
                $this->orders,
            );
            $sql .= ' ORDER BY ' . implode(', ', $orderParts);
        }

        // LIMIT & OFFSET
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    // ==================== EXECUTION ====================

    public function get(): array
    {
        $sql = $this->buildSelect();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->bindings);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(function ($row) {
            return $this->modelClass::newFromBuilder($row);
        }, $rows);
    }

    public function first(): ?object
    {
        $this->limit(1);
        $result = $this->get();
        return $result[0] ?? null;
    }

    public function count(): int
    {
        $originalSelects = $this->selects;
        $this->selects = ['COUNT(*) as aggregate'];

        // Tạm bỏ limit/offset khi count
        $limit = $this->limit;
        $offset = $this->offset;
        $this->limit = null;
        $this->offset = null;

        $sql = $this->buildSelect();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->bindings);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Khôi phục
        $this->selects = $originalSelects;
        $this->limit = $limit;
        $this->offset = $offset;

        return (int) ($result['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function paginate(int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $page = $page ?? (int) ($_GET['page'] ?? 1);
        $page = max(1, $page);

        $total = $this->count();

        $this->limit($perPage)->offset(($page - 1) * $perPage);
        $items = $this->get();

        return new LengthAwarePaginator($items, $total, $perPage, $page);
    }

    /**
     * Cho phép Model gọi newFromBuilder
     */
    public function allowNewFromBuilder(): void
    {
        // Chỉ để rõ ràng
    }

}
