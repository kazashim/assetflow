<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * Bootstrap 5 Adapter
 *
 * Provides asset registration and theming for Bootstrap 5.x framework.
 * Supports CDN and local loading with automatic version management.
 */
class Bootstrap5 implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Bootstrap 5';

    /**
     * Current version
     */
    private string $version = '5.3.2';

    /**
     * Available versions mapping
     */
    private const VERSIONS = [
        '5.3.2' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js',
            'popper' => false, // Bundled
        ],
        '5.3.1' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js',
            'popper' => false,
        ],
        '5.3.0' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js',
            'popper' => false,
        ],
        '5.2.3' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js',
            'popper' => 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js',
        ],
        '5.2.0' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js',
            'popper' => 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js',
        ],
        '5.1.3' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js',
            'popper' => 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.10.2/dist/umd/popper.min.js',
        ],
        '5.0.2' => [
            'css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css',
            'js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js',
            'popper' => 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js',
        ],
    ];

    /**
     * CDN base URL for local asset resolution
     */
    private const LOCAL_BASE = '/assets/vendor/bootstrap';

    /**
     * Global variable to check for CDN availability
     */
    private const GLOBAL_VAR = 'bootstrap';

    /**
     * Theme variable mappings
     */
    private const THEME_MAP = [
        'primary' => '--bs-primary',
        'secondary' => '--bs-secondary',
        'success' => '--bs-success',
        'danger' => '--bs-danger',
        'warning' => '--bs-warning',
        'info' => '--bs-info',
        'light' => '--bs-light',
        'dark' => '--bs-dark',
        'body-bg' => '--bs-body-bg',
        'body-color' => '--bs-body-color',
        'border-color' => '--bs-border-color',
        'headings-color' => '--bs-headings-color',
        'link-color' => '--bs-link-color',
        'radius' => '--bs-border-radius',
        'font-family' => '--bs-font-sans-serif',
    ];

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * @inheritDoc
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * @inheritDoc
     */
    public function setVersion(string $version): self
    {
        if (isset(self::VERSIONS[$version])) {
            $this->version = $version;
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getAvailableVersions(): array
    {
        return array_keys(self::VERSIONS);
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $versionData = self::VERSIONS[$this->version] ?? self::VERSIONS['5.3.2'];

        if ($cdn) {
            return [$versionData['css']];
        }

        $suffix = $minified ? '.min.css' : '.css';
        return [self::LOCAL_BASE . '/' . $this->version . '/css/bootstrap' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        $versionData = self::VERSIONS[$this->version] ?? self::VERSIONS['5.3.2'];
        $assets = [];

        if ($cdn) {
            $assets[] = $versionData['js'];
            return $assets;
        }

        $suffix = $minified ? '.min.js' : '.js';
        $basePath = self::LOCAL_BASE . '/' . $this->version;

        // Bootstrap bundle includes Popper
        $assets[] = $basePath . '/js/bootstrap.bundle' . $suffix;

        return $assets;
    }

    /**
     * @inheritDoc
     */
    public function getThemeVariables(array $themeConfig): string
    {
        $variables = [];

        foreach ($themeConfig as $key => $value) {
            if (isset(self::THEME_MAP[$key])) {
                $variables[] = self::THEME_MAP[$key] . ': ' . $value . ';';
            }
        }

        if (empty($variables)) {
            return '';
        }

        return ':root {' . "\n  " . implode("\n  ", $variables) . "\n}";
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://cdn.jsdelivr.net',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getCdnFallback(string $localPath, string $globalVar): string
    {
        return <<<JS
<script>
(function() {
    var checkGlobal = '{$globalVar}';
    if (typeof window[checkGlobal] === 'undefined') {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{$localPath}';
        document.head.appendChild(link);
        var script = document.createElement('script');
        script.src = '{$localPath.replace('.css', '.js').replace('/css/', '/js/')}';
        script.onload = function() {
            console.log('Bootstrap loaded from local fallback');
        };
        document.head.appendChild(script);
    }
})();
</script>
JS;
    }

    /**
     * @inheritDoc
     */
    public function getInitScript(): string
    {
        return <<<JS
// Bootstrap 5 initialization
// Auto-initializes tooltips and popovers with data attributes
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Enable toast auto-dismiss
    var toastElList = [].slice.call(document.querySelectorAll('.toast'));
    var toastList = toastElList.map(function(toastEl) {
        return new bootstrap.Toast(toastEl);
    });
});
JS;
    }
}
