<?php

namespace App\Libraries\AssetFlow\Drivers;

/**
 * CriticalCssLoader
 *
 * Extracts and manages critical CSS for above-the-fold optimization.
 * Helps improve First Contentful Paint (FCP) by inlining critical styles.
 */
class CriticalCssLoader
{
    /**
     * Configuration
     */
    private array $config = [
        'enabled' => false,
        'critical_dir' => 'writable/cache/assetflow/critical',
        'inline_enabled' => true,
        'max_size' => 10240, // 10KB max inline CSS
        'extract_above_fold' => true,
    ];

    /**
     * Extracted critical CSS cache
     */
    private array $criticalCache = [];

    /**
     * Selector patterns for above-the-fold content
     */
    private const ABOVE_FOLD_SELECTORS = [
        'header', 'nav', '.hero', '.jumbotron', '.banner',
        '.above-fold', '#above-fold', '.top-section',
        '.page-header', '.main-header', '.site-header',
        '.content-first', '#hero', '.intro',
        'body > *:first-child', '.first-section',
        '[class*="hero"]', '[class*="header"]',
        'article:first-of-type', '.article:first-child',
    ];

    /**
     * Elements to extract styles for
     */
    private const CRITICAL_ELEMENTS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'a', 'button', 'input', 'select', 'textarea',
        '.btn', '.card', '.alert', '.navbar',
    ];

    /**
     * Constructor
     *
     * @param array $config Configuration options
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);

        // Ensure critical directory exists
        if (!is_dir($this->config['critical_dir'])) {
            mkdir($this->config['critical_dir'], 0755, true);
        }
    }

    /**
     * Extract critical CSS from a CSS file
     *
     * @param string $cssPath Path to CSS file
     * @param string $pageKey Unique key for the page/section
     * @param array $options Extraction options
     * @return array Critical CSS result
     */
    public function extractCritical(string $cssPath, string $pageKey = 'default', array $options = []): array
    {
        if (!$this->config['enabled']) {
            return [
                'success' => false,
                'error' => 'Critical CSS extraction is disabled',
            ];
        }

        if (!file_exists($cssPath)) {
            return [
                'success' => false,
                'error' => 'CSS file not found',
            ];
        }

        $options = array_merge($this->config, $options);
        $cacheKey = md5($cssPath . $pageKey);

        // Check cache
        if (isset($this->criticalCache[$cacheKey])) {
            return $this->criticalCache[$cacheKey];
        }

        $cssContent = file_get_contents($cssPath);

        // Parse CSS and extract critical rules
        $criticalCss = $this->parseAndExtract($cssContent, $options);

        // Cache the result
        $this->criticalCache[$cacheKey] = [
            'success' => true,
            'css' => $criticalCss,
            'size' => strlen($criticalCss),
            'original_size' => strlen($cssContent),
            'compression' => strlen($cssContent) > 0
                ? round((1 - strlen($criticalCss) / strlen($cssContent)) * 100, 2) . '%'
                : '0%',
            'file' => $cssPath,
            'page_key' => $pageKey,
        ];

        return $this->criticalCache[$cacheKey];
    }

    /**
     * Parse CSS and extract critical rules
     *
     * @param string $css Raw CSS content
     * @param array $options Options
     * @return string Extracted critical CSS
     */
    private function parseAndExtract(string $css, array $options): string
    {
        // Remove comments
        $css = preg_replace('/\/\*[\s\S]*?\*\//', '', $css);

        // Remove @import and @charset rules
        $css = preg_replace('/@(import|charset|namespace)[^;]+;/i', '', $css);

        // Parse CSS into rules
        $rules = $this->parseCssRules($css);

        // Filter critical rules
        $criticalRules = [];
        foreach ($rules as $rule) {
            if ($this->isCriticalSelector($rule['selector'], $options)) {
                $criticalRules[] = $rule['css'];
            }
        }

        return implode("\n", $criticalRules);
    }

    /**
     * Parse CSS into individual rules
     *
     * @param string $css CSS content
     * @return array Array of rules with selector and css
     */
    private function parseCssRules(string $css): array
    {
        $rules = [];
        $position = 0;
        $length = strlen($css);

        while ($position < $length) {
            // Skip whitespace
            while ($position < $length && ctype_space($css[$position])) {
                $position++;
            }

            if ($position >= $length) {
                break;
            }

            // Find selector(s)
            $selectorStart = $position;
            $braceDepth = 0;

            while ($position < $length) {
                if ($css[$position] === '{') {
                    $braceDepth++;
                } elseif ($css[$position] === '}') {
                    $braceDepth--;
                    if ($braceDepth === 0) {
                        $position++;
                        break;
                    }
                }
                $position++;
            }

            $selectorBlock = substr($css, $selectorStart, $position - $selectorStart);

            if (strpos($selectorBlock, '{') !== false) {
                [$selectors, $properties] = explode('{', $selectorBlock, 2);
                $properties = trim($properties);

                // Parse individual selectors
                $selectorList = array_map('trim', explode(',', $selectors));
                $cssRules = $this->parseProperties($properties);

                foreach ($selectorList as $selector) {
                    if (!empty(trim($selector))) {
                        $rules[] = [
                            'selector' => trim($selector),
                            'css' => $selector . ' { ' . $properties . ' }',
                            'rules' => $cssRules,
                        ];
                    }
                }
            }
        }

        return $rules;
    }

    /**
     * Parse CSS properties
     *
     * @param string $properties CSS properties string
     * @return array Properties as key-value pairs
     */
    private function parseProperties(string $properties): array
    {
        $parsed = [];
        $rules = [];

        // Split by semicolon, respecting brackets
        $depth = 0;
        $current = '';

        for ($i = 0; $i < strlen($properties); $i++) {
            $char = $properties[$i];

            if ($char === '{') {
                $depth++;
                $current .= $char;
            } elseif ($char === '}') {
                $depth--;
                $current .= $char;
            } elseif ($char === ';' && $depth === 0) {
                $rules[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }

        if (!empty(trim($current))) {
            $rules[] = trim($current);
        }

        foreach ($rules as $rule) {
            $colonPos = strpos($rule, ':');
            if ($colonPos !== false) {
                $property = trim(substr($rule, 0, $colonPos));
                $value = trim(substr($rule, $colonPos + 1));
                $parsed[$property] = $value;
            }
        }

        return $parsed;
    }

    /**
     * Check if a selector is critical
     *
     * @param string $selector CSS selector
     * @param array $options Options
     * @return bool
     */
    private function isCriticalSelector(string $selector, array $options): bool
    {
        // Check against above-the-fold selectors
        foreach (self::ABOVE_FOLD_SELECTORS as $criticalPattern) {
            if ($this->matchesPattern($selector, $criticalPattern)) {
                return true;
            }
        }

        // Check if selector contains critical elements
        foreach (self::CRITICAL_ELEMENTS as $element) {
            if (strpos($selector, $element) !== false) {
                return true;
            }
        }

        // Check for common critical classes
        $criticalClasses = [
            'container', 'wrapper', 'section', 'row', 'col',
            'text-', 'bg-', 'm-', 'p-', 'd-', 'flex-', 'grid-',
        ];

        foreach ($criticalClasses as $class) {
            if (strpos($selector, $class) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if selector matches pattern
     *
     * @param string $selector Selector to check
     * @param string $pattern Pattern to match
     * @return bool
     */
    private function matchesPattern(string $selector, string $pattern): bool
    {
        // Direct match
        if (strpos($selector, $pattern) !== false) {
            return true;
        }

        // Wildcard match
        if (strpos($pattern, '*') !== false) {
            $regex = '/^' . str_replace(['*', '.'], ['.*', '\.'], $pattern) . '$/i';
            return preg_match($regex, $selector) === 1;
        }

        return false;
    }

    /**
     * Render critical CSS for inclusion in head
     *
     * @param string $cssPath Path to CSS file
     * @param string $pageKey Unique page key
     * @param array $options Render options
     * @return string HTML style tag with critical CSS
     */
    public function renderCritical(string $cssPath, string $pageKey = 'default', array $options = []): string
    {
        if (!$this->config['inline_enabled']) {
            return '';
        }

        $result = $this->extractCritical($cssPath, $pageKey, $options);

        if (!$result['success'] || empty($result['css'])) {
            return '';
        }

        // Check size limit
        if ($result['size'] > $this->config['max_size']) {
            // Return first N characters
            $css = substr($result['css'], 0, $this->config['max_size']);
        } else {
            $css = $result['css'];
        }

        return '<style id="critical-css-' . htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8') . '">' . "\n" .
               $css . "\n" .
               '</style>';
    }

    /**
     * Render preload links for critical assets
     *
     * @param array $assets Array of asset paths
     * @param string $basePath Base path for assets
     * @return string HTML link tags
     */
    public function renderPreloadLinks(array $assets, string $basePath = ''): string
    {
        $links = [];

        foreach ($assets as $asset) {
            $extension = pathinfo($asset, PATHINFO_EXTENSION);
            $type = $this->getResourceType($extension);
            $url = ltrim($basePath . '/' . $asset, '/');

            $links[] = '<link rel="preload" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" as="' . $type . '">';
        }

        return implode("\n", $links);
    }

    /**
     * Get resource type for preload
     *
     * @param string $extension File extension
     * @return string Resource type
     */
    private function getResourceType(string $extension): string
    {
        $types = [
            'css' => 'style',
            'js' => 'script',
            'woff' => 'font',
            'woff2' => 'font',
            'ttf' => 'font',
            'eot' => 'font',
            'png' => 'image',
            'jpg' => 'image',
            'jpeg' => 'image',
            'gif' => 'image',
            'svg' => 'image',
        ];

        return $types[$extension] ?? 'style';
    }

    /**
     * Generate async loading script for non-critical CSS
     *
     * @param string $cssUrl URL to load
     * @param string $id Link element ID
     * @return string Async script
     */
    public function renderAsyncCss(string $cssUrl, string $id = 'async-css'): string
    {
        return <<<HTML
<script id="{$id}">
(function() {
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = '{$cssUrl}';
    link.media = 'print';
    link.onload = function() { this.media = 'all'; };
    document.head.appendChild(link);
})();
</script>
HTML;
    }

    /**
     * Get critical CSS for a page configuration
     *
     * @param array $pageConfig Page configuration with CSS files
     * @param string $pageKey Page identifier
     * @return array Combined critical CSS info
     */
    public function getPageCritical(array $pageConfig, string $pageKey = 'page'): array
    {
        $combinedCss = '';
        $totalOriginalSize = 0;
        $files = [];

        foreach ($pageConfig['css'] ?? [] as $cssFile) {
            $filePath = $cssFile;
            if (!file_exists($filePath)) {
                continue;
            }

            $result = $this->extractCritical($filePath, $pageKey);

            if ($result['success']) {
                $combinedCss .= $result['css'] . "\n";
                $totalOriginalSize += $result['original_size'];
                $files[] = $cssFile;
            }
        }

        return [
            'css' => $combinedCss,
            'size' => strlen($combinedCss),
            'original_size' => $totalOriginalSize,
            'files' => $files,
            'page_key' => $pageKey,
        ];
    }

    /**
     * Render complete critical CSS setup for a page
     *
     * @param array $pageConfig Page configuration
     * @param string $pageKey Page identifier
     * @param array $preloadAssets Assets to preload
     * @return string Complete HTML for head
     */
    public function renderPageSetup(array $pageConfig, string $pageKey = 'page', array $preloadAssets = []): string
    {
        $critical = $this->getPageCritical($pageConfig, $pageKey);
        $output = [];

        // Add preload links
        if (!empty($preloadAssets)) {
            $output[] = $this->renderPreloadLinks($preloadAssets, $pageConfig['base_path'] ?? '');
        }

        // Add inline critical CSS
        if (!empty($critical['css'])) {
            $output[] = $this->renderCriticalStyle($critical['css'], $pageKey);
        }

        // Add async loader for remaining CSS
        foreach ($pageConfig['css'] ?? [] as $cssFile) {
            $output[] = $this->renderAsyncCss($cssFile, 'async-' . md5($cssFile));
        }

        return implode("\n\n", $output);
    }

    /**
     * Render style tag with critical CSS
     *
     * @param string $css Critical CSS content
     * @param string $pageKey Page identifier
     * @return string HTML style tag
     */
    private function renderCriticalStyle(string $css, string $pageKey): string
    {
        return '<style id="critical-css-' . htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8') . '" data-critical="true">' . "\n" .
               $css . "\n" .
               '</style>';
    }

    /**
     * Clear critical CSS cache
     *
     * @return int Number of files deleted
     */
    public function clearCache(): int
    {
        $deleted = 0;
        $this->criticalCache = [];

        if (is_dir($this->config['critical_dir'])) {
            $files = glob($this->config['critical_dir'] . '/*');
            foreach ($files as $file) {
                if (is_file($file) && unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * Get cache statistics
     *
     * @return array Cache statistics
     */
    public function getCacheStats(): array
    {
        $totalSize = 0;
        $fileCount = 0;

        if (is_dir($this->config['critical_dir'])) {
            $files = glob($this->config['critical_dir'] . '/*');
            $fileCount = count($files);

            foreach ($files as $file) {
                $totalSize += filesize($file);
            }
        }

        return [
            'file_count' => $fileCount,
            'total_size' => $totalSize,
            'formatted_size' => $this->formatBytes($totalSize),
            'cached_items' => count($this->criticalCache),
        ];
    }

    /**
     * Format bytes to human readable
     *
     * @param int $bytes Bytes
     * @return string Formatted size
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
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
