<?php

namespace Core\View;

use Exception;

class View
{
    protected string $viewPath;
    protected array $sections = [];
    protected array $sectionStack = [];
    protected ?string $currentSection = null;
    protected array $data = [];

    public function __construct(string $basePath)
    {
        $this->viewPath = $basePath . '/resources/views';
    }

    /**
     * Render view (hỗ trợ cả view thường + @extends)
     */
    public function render(string $view, array $data = []): string
    {
        $this->data = $data;
        $this->sections = [];
        $this->sectionStack = [];
        $this->currentSection = null;

        $content = $this->renderView($view, $data);

        // Nếu view có @enxtends thì $content lúc này đã là layout đã được yield
        return $content;
    }

    /**
     * Render một file view
     */
    protected function renderView(string $view, array $data = []): string
    {
        $file = $this->getViewFile($view);

        if (!file_exists($file)) {
            throw new Exception("View [{$view}] not found.");
        }

        // Extract data thành biến
        extract($this->data);

        // Bắt đầu buffer
        ob_start();
        include $file;
        $content = ob_get_clean();

        // Xử lý @extends nếu có
        if (preg_match('/@extends\s*\(\s*[\'"](.+?)[\'"]\s*\)/', $content, $matches)) {
            $parentView = $matches[1];

            // Xóa dòng @extends
            $content = preg_replace('/@extends\s*\(\s*[\'"](.+?)[\'"]\s*\)/', '', $content);

            // Lấy tất cả @section
            $this->parseSections($content);

            // Render layout cha (các @yield sẽ lấy từ $this->sections)
            return $this->renderView($parentView, $data);
        }

        // Xử lý @yield trong layout
        $content = $this->replaceYields($content);

        return $content;
    }

    protected function parseSections(string $content): void
    {
        // Hỗ trợ @section('name') ... @endsection
        preg_match_all(
            '/@section\s*\(\s*[\'"](.+?)[\'"]\s*\)(.*?)@endsection/s',
            $content,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            $name = $match[1];
            $sectionContent = trim($match[2]);
            $this->sections[$name] = $sectionContent;
        }

        // Hỗ trợ @section('name', 'nội dung ngắn')
        preg_match_all(
            '/@section\s*\(\s*[\'"](.+?)[\'"]\s*,\s*[\'"](.+?)[\'"]\s*\)/',
            $content,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            $this->sections[$match[1]] = $match[2];
        }
    }

    /**
     * Thay thế @yield('name') và @yield('name', 'default')
     */
    protected function replaceYields(string $content): string
    {
        // @yield('name', 'default')
        $content = preg_replace_callback(
            '/@yield\s*\(\s*[\'"](.+?)[\'"]\s*,\s*[\'"](.+?)[\'"]\s*\)/',
            function ($matches) {
                $name = $matches[1];
                $default = $matches[2];
                return $this->sections[$name] ?? $default;
            },
            $content,
        );

        // @yield('name')
        $content = preg_replace_callback(
            '/@yield\s*\(\s*[\'"](.+?)[\'"]\s*\)/',
            function ($matches) {
                $name = $matches[1];
                return $this->sections[$name] ?? '';
            },
            $content,
        );

        return $content;
    }

    protected function getViewFile(string $view): string
    {
        $view = str_replace('.', '/', $view);
        return $this->viewPath . '/' . $view . '.php';
    }

    public function exists(string $view): bool
    {
        return file_exists($this->getViewFile($view));
    }

}
