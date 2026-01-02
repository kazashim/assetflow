<?php

namespace App\Libraries\AssetFlow\Drivers;

/**
 * Minifier Driver
 *
 * Handles CSS and JavaScript minification for optimized asset delivery.
 * Supports both file-based and inline content minification.
 */
class Minifier
{
    /**
     * CSS minification patterns
     * Removes whitespace, comments, and unnecessary characters
     */
    private const CSS_PATTERNS = [
        // Remove comments
        '/\/\*[\s\S]*?\*\//' => '',
        // Remove whitespace around special characters
        '/\s*([{}:;,>+~])\s*/' => '$1',
        // Remove multiple whitespace
        '/\s+/' => ' ',
        // Remove last semicolon before closing brace
        '/;}/' => '}',
        // Trim whitespace
        '/^\s+|\s+$/' => '',
    ];

    /**
     * JavaScript minification patterns (basic)
     * For production, consider using external libraries like matthiasmullie/minify
     */
    private const JS_PATTERNS = [
        // Remove single-line comments (careful with URLs containing //)
        '/\/\/[^\n]*?(?=\n|$)/' => '',
        // Remove multi-line comments
        '/\/\*[\s\S]*?\*\//' => '',
        // Remove whitespace around operators
        '/\s*([{}()\[\];,:<>+\-*\/%&=!?|^~])\s*/' => '$1',
        // Remove multiple whitespace/newlines
        '/\s+/' => ' ',
        // Trim
        '/^\s+|\s+$/' => '',
    ];

    /**
     * Current minification settings
     */
    private array $config = [
        'css' => true,
        'js' => true,
        'preserveComments' => false,
        'level' => 'basic', // basic, advanced
    ];

    /**
     * Constructor
     *
     * @param array $config Minification configuration
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Minify CSS content
     *
     * @param string $css Raw CSS content
     * @return string Minified CSS
     */
    public function minifyCss(string $css): string
    {
        if (!$this->config['css']) {
            return $css;
        }

        $minified = $css;

        if (!$this->config['preserveComments']) {
            $minified = preg_replace('/\/\*[\s\S]*?\*\//', '', $minified);
        }

        // Remove whitespace optimizations
        $patterns = [
            '/\s+/' => ' ',
            '/\s*([{}:;,>+~])\s*/' => '$1',
            '/;}/' => '}',
            '/\s*([>])\s*([{])/' => '$1$2',
            '/\s*([{])\s*([<])/' => '$1$2',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $minified = preg_replace($pattern, $replacement, $minified);
        }

        return trim($minified);
    }

    /**
     * Minify JavaScript content
     *
     * @param string $js Raw JavaScript content
     * @return string Minified JavaScript
     */
    public function minifyJs(string $js): string
    {
        if (!$this->config['js']) {
            return $js;
        }

        $minified = $js;

        if (!$this->config['preserveComments']) {
            // Remove multi-line comments
            $minified = preg_replace('/\/\*[\s\S]*?\*\//', '', $minified);
            // Remove single-line comments (simplified approach)
            $minified = preg_replace('/\/\/[^\n]*$/m', '', $minified);
        }

        // Basic whitespace removal
        $patterns = [
            '/\s+/' => ' ',
            '/\s*([{}()\[\];,:<>+\-*\/%&=!?|^~])\s*/' => '$1',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $minified = preg_replace($pattern, $replacement, $minified);
        }

        return trim($minified);
    }

    /**
     * Minify CSS file
     *
     * @param string $filePath Path to CSS file
     * @return string Minified CSS content
     */
    public function minifyCssFile(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("CSS file not found: {$filePath}");
        }

        $content = file_get_contents($filePath);
        return $this->minifyCss($content);
    }

    /**
     * Minify JS file
     *
     * @param string $filePath Path to JS file
     * @return string Minified JS content
     */
    public function minifyJsFile(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("JS file not found: {$filePath}");
        }

        $content = file_get_contents($filePath);
        return $this->minifyJs($content);
    }

    /**
     * Batch minify multiple files
     *
     * @param array $files Array of file paths
     * @param string $type 'css' or 'js'
     * @return array Array of minified content
     */
    public function batchMinify(array $files, string $type = 'css'): array
    {
        $results = [];

        foreach ($files as $name => $path) {
            try {
                if ($type === 'css') {
                    $results[$name] = $this->minifyCssFile($path);
                } else {
                    $results[$name] = $this->minifyJsFile($path);
                }
            } catch (\Exception $e) {
                $results[$name] = null;
            }
        }

        return $results;
    }

    /**
     * Merge and minify multiple CSS files
     *
     * @param array $files Array of file paths
     * @return string Merged and minified CSS
     */
    public function mergeAndMinifyCss(array $files): string
    {
        $merged = '';

        foreach ($files as $file) {
            if (file_exists($file)) {
                $merged .= file_get_contents($file) . "\n";
            }
        }

        return $this->minifyCss($merged);
    }

    /**
     * Merge and minify multiple JS files
     *
     * @param array $files Array of file paths
     * @return string Merged and minified JS
     */
    public function mergeAndMinifyJs(array $files): string
    {
        $merged = '';

        foreach ($files as $file) {
            if (file_exists($file)) {
                $merged .= file_get_contents($file) . ";\n";
            }
        }

        return $this->minifyJs($merged);
    }

    /**
     * Update configuration
     *
     * @param array $config New configuration
     * @return self
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Get current configuration
     *
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }
}
