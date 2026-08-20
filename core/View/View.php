<?php

namespace Core\View;

use Exception;

class View
{
    protected string $viewPath;
    protected array $sections = [];
    protected ?string $currentSection = null;
    protected ?string $extends = null;

    public function __construct(string $basePath)
    {
        $this->viewPath = rtrim($basePath, '/\\') . '/resources/views';
    }

    public function render(string $view, array $data = []): string
    {
        $this->sections = [];
        $this->extends = null;
        $this->currentSection = null;

        $content = $this->renderView($view, $data);

        if ($this->extends) {
            $parent = $this->extends;
            $this->extends = null;
            return $this->renderView($parent, $data);
        }

        return $content;
    }

    protected function renderView(string $view, array $data = []): string
    {
        $file = $this->getViewFile($view);

        if (!file_exists($file)) {
            throw new Exception("View [{$view}] not found.");
        }

        $content = file_get_contents($file);
        $compiled = $this->compile($content);

        return $this->evaluate($compiled, $data);
    }

    protected function compile(string $content): string
    {
        $content = $this->compileCommentSyntax($content);

        $content = $this->compileEchoSyntax($content);

        $content = $this->compilePhpSyntax($content);

        $content = $this->compileIncludeSyntax($content);

        $content = $this->compileExtendSyntax($content);

        $content = $this->compileSectionSyntax($content);

        $content = $this->compileYieldSyntax($content);

        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - {{--  --}}
     * - \<!--  --\>
     */
    protected function compileCommentSyntax(string $content): string
    {
        $content = preg_replace('/{{--\s*(.*?)\s*--}}/s', '', $content);
        $content = preg_replace('/<!--\s*(.*?)\s*-->/s', '', $content);
        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - {!!  !!}
     * - {{  }}
     */
    protected function compileEchoSyntax(string $content): string
    {
        $content = preg_replace(
            '/\{!!\s*(.+?)\s*!!\}/s',
            '<?php echo $1; ?>',
            $content,
        );
        $content = preg_replace(
            '/\{\{\s*(.+?)\s*\}\}/s',
            "<?php echo htmlspecialchars((string)($1 ?? ''), ENT_QUOTES, 'UTF-8'); ?>",
            $content,
        );
        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - @php ... @endphp
     */
    protected function compilePhpSyntax(string $content): string
    {
        $content = preg_replace(
            '/@php(.*?)@endphp/s',
            '<?php $1 ?>',
            $content,
        );
        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - @include('view')
     * - @include('view', [...])
     */
    protected function compileIncludeSyntax(string $content): string
    {
        $content = preg_replace_callback(
            '/@include\s*\(\s*[\'"]([^\'"]+)[\'"]\s*(?:,\s*(.+?)\s*)?\)/s',
            function ($m) {
                $view = $m[1];
                $extra = isset($m[2]) && trim($m[2]) !== '' ? trim($m[2]) : '[]';
                return "<?php echo \$__view->renderInclude('{$view}', array_merge(\$__data, {$extra})); ?>";
            },
            $content,
        );
        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - @extends('layout')
     */
    protected function compileExtendSyntax(string $content): string
    {
        $content = preg_replace(
            '/@extends\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/s',
            "<?php \$__view->extends = '$1'; ?>",
            $content,
        );
        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - @section('name') ... @endsection
     * - @section('name', 'value')
     */
    protected function compileSectionSyntax(string $content): string
    {
        $content = preg_replace(
            '/@section\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)(.*?)@endsection/s',
            "<?php \$__view->startSection('$1'); ?>$2<?php \$__view->endSection(); ?>",
            $content,
        );

        $content = preg_replace(
            '/@section\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*\)/s',
            "<?php \$__view->sections['$1'] = '$2'; ?>",
            $content,
        );

        return $content;
    }

    /**
     * Biên dịch cú pháp:
     * - @yield('name', 'default')
     * - @yield('name')
     */
    protected function compileYieldSyntax(string $content): string
    {
        $content = preg_replace(
            '/@yield\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*\)/s',
            "<?php echo \$__view->sections['$1'] ?? '$2'; ?>",
            $content,
        );

        $content = preg_replace(
            '/@yield\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/s',
            "<?php echo \$__view->sections['$1'] ?? ''; ?>",
            $content,
        );

        return $content;
    }

    protected function evaluate(string $compiled, array $data): string
    {
        $__view = $this;
        $__data = $data;

        extract($data);
        ob_start();
        eval ('?>' . $compiled);

        return ob_get_clean();
    }

    public function renderInclude(string $view, array $data = []): string
    {
        return $this->renderView($view, $data);
    }

    public function startSection(string $name): void
    {
        $this->currentSection = $name;
        ob_start();
    }

    public function endSection(): void
    {
        if ($this->currentSection !== null) {
            $this->sections[$this->currentSection] = ob_get_clean();
            $this->currentSection = null;
        }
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
