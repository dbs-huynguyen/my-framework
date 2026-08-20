<?php

namespace Core\Database;

class LengthAwarePaginator
{
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $currentPage,
    ) {
    }

    public function lastPage(): int
    {
        return (int) ceil($this->total / $this->perPage) ?: 1;
    }

    public function hasPage(): bool
    {
        return $this->lastPage() > 1;
    }

    public function onFirstPage(): bool
    {
        return $this->currentPage <= 1;
    }

    public function hasMorePage(): bool
    {
        return $this->currentPage < $this->lastPage();
    }

    public function previousPageUrl(): ?string
    {
        if ($this->onFirstPage()) {
            return null;
        }
        return $this->url($this->currentPage - 1);
    }

    public function nextPageUrl(): ?string
    {
        if (!$this->hasMorePage()) {
            return null;
        }
        return $this->url($this->currentPage + 1);
    }

    public function url(int $page): string
    {
        $query = $_GET;
        $query['page'] = $page;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return $path . '?' . http_build_query($query);
    }

    /**
     * Render HTML phân trang đơn giản
     */
    public function links(): string
    {
        if (!$this->hasPage()) {
            return '';
        }

        $html = '<nav style="margin-top:20px;display:flex;gap:8px;align-items:center;">';

        // Previous
        if ($this->previousPageUrl()) {
            $html .= '<a href="' . htmlspecialchars($this->previousPageUrl()) . '">&laquo; Trước</a>';
        } else {
            $html .= '<span style="color:#999">&laquo; Trước</span>';
        }

        // Page numbers (đơn giản)
        for ($i = 1; $i <= $this->lastPage(); $i++) {
            if ($i == $this->currentPage) {
                $html .= '<strong style="padding:4px 8px;background:#3b82f6;color:white;border-radius:4px;">' . $i . '</strong>';
            } else {
                $html .= '<a href="' . htmlspecialchars($this->url($i)) . '" style="padding:4px 8px;">' . $i . '</a>';
            }
        }

        // Next
        if ($this->nextPageUrl()) {
            $html .= '<a href="' . htmlspecialchars($this->nextPageUrl()) . '">Sau &raquo;</a>';
        } else {
            $html .= '<span style="color:#999">Sau &raquo;</span>';
        }

        $html .= '</nav>';
        return $html;
    }

    public function toArray(): array
    {
        return [
            'data' => array_map(fn($item) => $item->toArray(), $this->items),
            'total' => $this->total,
            'per_page' => $this->perPage,
            'current_page' => $this->currentPage,
            'last_page' => $this->lastPage(),
        ];
    }

}
