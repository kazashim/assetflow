<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * ComponentBridge
 *
 * Provides integration support for Vue.js and React components within CodeIgniter 4.
 * Enables mounting components with props and automatic framework runtime loading.
 */
class ComponentBridge implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Component Bridge';

    /**
     * Current version (framework version placeholder)
     */
    private string $version = '1.0.0';

    /**
     * Framework type: 'vue' or 'react'
     */
    private string $framework = 'vue';

    /**
     * Registered components
     */
    private array $components = [];

    /**
     * Framework CDN URLs
     */
    private const FRAMEWORKS = [
        'vue' => [
            '2' => [
                'js' => 'https://cdn.jsdelivr.net/npm/vue@2.7.14/dist/vue.js',
                'css' => null,
            ],
            '3' => [
                'js' => 'https://unpkg.com/vue@3/dist/vue.global.js',
                'css' => null,
            ],
        ],
        'react' => [
            '18' => [
                'js' => 'https://unpkg.com/react@18/umd/react.production.min.js',
                'css' => null,
            ],
            '17' => [
                'js' => 'https://unpkg.com/react@17/umd/react.production.min.js',
                'css' => null,
            ],
        ],
    ];

    /**
     * Default component configuration
     */
    private array $config = [
        'framework' => 'vue',
        'version' => '3',
        'use_cdn' => true,
        'local_path' => '/assets/vendor/components',
        'hydrate' => false,
        'ssr' => false,
    ];

    /**
     * Global variables to check
     */
    private const GLOBAL_VARS = [
        'vue' => 'Vue',
        'react' => 'React',
    ];

    /**
     * Theme variable mappings (minimal for this adapter)
     */
    private const THEME_MAP = [
        'primary' => '--component-primary',
        'secondary' => '--component-secondary',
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
        return $this->version . ' (' . $this->framework . ' ' . $this->config['version'] . ')';
    }

    /**
     * @inheritDoc
     */
    public function setVersion(string $version): self
    {
        // Version can be framework version (e.g., '3' for Vue 3)
        if (isset(self::FRAMEWORKS[$this->config['framework']][$version])) {
            $this->config['version'] = $version;
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getAvailableVersions(): array
    {
        return array_keys(self::FRAMEWORKS[$this->config['framework']] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $frameworkConfig = $this->getFrameworkConfig();

        if ($cdn && !empty($frameworkConfig['css'])) {
            return [$frameworkConfig['css']];
        }

        // Local CSS path
        return [];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        $frameworkConfig = $this->getFrameworkConfig();

        if ($cdn) {
            return [$frameworkConfig['js']];
        }

        // Local JS path
        $suffix = $minified ? '.min.js' : '.js';
        return [$this->config['local_path'] . '/' . $this->framework . $suffix];
    }

    /**
     * Get current framework configuration
     *
     * @return array|null
     */
    private function getFrameworkConfig(): ?array
    {
        $framework = $this->config['framework'];
        $version = $this->config['version'];

        return self::FRAMEWORKS[$framework][$version] ?? null;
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
            'https://unpkg.com',
            'https://cdn.jsdelivr.net',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [
            'data-framework' => $this->config['framework'],
        ];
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
        var script = document.createElement('script');
        script.src = '{$localPath}';
        script.onload = function() {
            console.log('{$this->config['framework']} loaded from local fallback');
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
        $framework = $this->config['framework'];
        $globalVar = self::GLOBAL_VARS[$framework] ?? 'Vue';

        // Generate component initialization code
        $initCode = $this->generateComponentInit();

        return <<<JS
// Component Bridge initialization
document.addEventListener('DOMContentLoaded', function() {
    // Check if framework is loaded
    if (typeof window['{$globalVar}'] === 'undefined') {
        console.warn('{$globalVar} not found. Components will not mount.');
        return;
    }

    // Initialize registered components
    {$initCode}

    console.log('Component Bridge initialized with {$framework}');
});
JS;
    }

    /**
     * Generate component initialization JavaScript
     *
     * @return string
     */
    private function generateComponentInit(): string
    {
        $framework = $this->config['framework'];
        $initStatements = [];

        foreach ($this->components as $componentId => $component) {
            $mountPoint = '#' . $componentId;
            $props = json_encode($component['props'] ?? []);
            $template = $this->escapeTemplate($component['template'] ?? '<div></div>');

            if ($framework === 'vue') {
                if ($this->config['version'] === '2') {
                    $initStatements[] = <<<JS
if (document.querySelector('{$mountPoint}')) {
    new Vue({
        el: '{$mountPoint}',
        template: `{$template}`,
        data: {$props}
    });
}
JS;
                } else {
                    $initStatements[] = <<<JS
if (document.querySelector('{$mountPoint}')) {
    const {$componentId}App = {
        template: `{$template}`,
        data() { return {$props}; }
    };
    Vue.createApp({$componentId}App}).mount('{$mountPoint}');
}
JS;
                }
            } elseif ($framework === 'react') {
                $componentClass = ucfirst($componentId);
                $initStatements[] = <<<JS
if (document.querySelector('{$mountPoint}')) {
    const root = ReactDOM.createRoot(document.querySelector('{$mountPoint}'));
    const Component = function() { return {$props}; };
    // React components would need Babel for JSX transformation
}
JS;
            }
        }

        return implode("\n    ", $initStatements);
    }

    /**
     * Escape template for JavaScript string
     *
     * @param string $template HTML template
     * @return string Escaped template
     */
    private function escapeTemplate(string $template): string
    {
        return str_replace(
            ['`', '\\', '${', '}'],
            ['\\`', '\\\\', '\\${', '}'],
            $template
        );
    }

    /**
     * Set the framework (vue or react)
     *
     * @param string $framework Framework name
     * @return self
     */
    public function setFramework(string $framework): self
    {
        if (in_array($framework, ['vue', 'react'])) {
            $this->config['framework'] = $framework;
            $this->framework = $framework;
        }
        return $this;
    }

    /**
     * Register a component for rendering
     *
     * @param string $id Component ID (will be used as mount point)
     * @param string $template HTML template
     * @param array $props Component properties
     * @return self
     */
    public function registerComponent(string $id, string $template, array $props = []): self
    {
        $this->components[$id] = [
            'template' => $template,
            'props' => $props,
        ];
        return $this;
    }

    /**
     * Register a Vue component from .vue file
     *
     * @param string $id Component ID
     * @param string $path Path to .vue file
     * @param array $props Default props
     * @return self
     */
    public function registerVueComponent(string $id, string $path, array $props = []): self
    {
        if (file_exists($path)) {
            $content = file_get_contents($path);
            $this->components[$id] = [
                'template' => $this->extractVueTemplate($content),
                'props' => $props,
                'script' => $this->extractVueScript($content),
            ];
        }
        return $this;
    }

    /**
     * Extract template from .vue file
     *
     * @param string $content Vue file content
     * @return string Template HTML
     */
    private function extractVueTemplate(string $content): string
    {
        if (preg_match('/<template>([\s\S]*?)<\/template>/i', $content, $matches)) {
            return trim($matches[1]);
        }
        return '<div></div>';
    }

    /**
     * Extract script from .vue file
     *
     * @param string $content Vue file content
     * @return string Script content
     */
    private function extractVueScript(string $content): string
    {
        if (preg_match('/<script>([\s\S]*?)<\/script>/i', $content, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    /**
     * Render component mounting point
     *
     * @param string $id Component ID
     * @param array $attributes HTML attributes
     * @return string HTML mounting point
     */
    public function renderMountPoint(string $id, array $attributes = []): string
    {
        $attrString = '';

        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '<div id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' . $attrString . '></div>';
    }

    /**
     * Render all registered components
     *
     * @return string HTML for all component mounting points
     */
    public function renderAllMountPoints(): string
    {
        $output = [];

        foreach ($this->components as $id => $component) {
            $output[] = $this->renderMountPoint($id);
        }

        return implode("\n", $output);
    }

    /**
     * Get Vue/React render method
     *
     * @param string $componentName Component name
     * @param array $props Component props
     * @param array $options Render options
     * @return string Rendered component HTML
     */
    public function renderComponent(string $componentName, array $props = [], array $options = []): string
    {
        $id = $options['id'] ?? 'component-' . uniqid();
        $framework = $this->config['framework'];

        if ($framework === 'vue') {
            return $this->renderVueComponent($componentName, $props, $id, $options);
        } else {
            return $this->renderReactComponent($componentName, $props, $id, $options);
        }
    }

    /**
     * Render Vue component
     *
     * @param string $name Component name
     * @param array $props Props
     * @param string $id Mount point ID
     * @param array $options Options
     * @return string HTML
     */
    private function renderVueComponent(string $name, array $props, string $id, array $options): string
    {
        // Convert props to data attributes for simple components
        $dataAttrs = [];
        foreach ($props as $key => $value) {
            $kebabKey = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $key));
            $dataAttrs['data-' . $kebabKey] = is_array($value)
                ? htmlspecialchars(json_encode($value), ENT_QUOTES, 'UTF-8')
                : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }

        $attrs = array_merge([
            'id' => $id,
            'data-component' => $name,
        ], $dataAttrs);

        return $this->renderMountPoint($id, $attrs);
    }

    /**
     * Render React component
     *
     * @param string $name Component name
     * @param array $props Props
     * @param string $id Mount point ID
     * @param array $options Options
     * @return string HTML
     */
    private function renderReactComponent(string $name, array $props, string $id, array $options): string
    {
        $propsJson = json_encode($props);

        return $this->renderMountPoint($id, [
            'id' => $id,
            'data-component' => $name,
            'data-props' => $propsJson,
        ]);
    }

    /**
     * Get framework initialization script
     *
     * @return string JavaScript
     */
    public function getFrameworkInit(): string
    {
        $framework = $this->config['framework'];
        $version = $this->config['version'];

        if ($framework === 'vue') {
            return $this->getVueInit($version);
        } else {
            return $this->getReactInit($version);
        }
    }

    /**
     * Get Vue initialization script
     *
     * @param string $version Vue version
     * @return string
     */
    private function getVueInit(string $version): string
    {
        if ($version === '2') {
            return <<<JS
window.VueComponentBridge = {
    mount: function(selector, component) {
        if (typeof Vue === 'undefined') {
            console.error('Vue not loaded');
            return;
        }
        var el = document.querySelector(selector);
        if (el) {
            new Vue({
                el: el,
                ...component
            });
        }
    }
};
JS;
        } else {
            return <<<JS
window.VueComponentBridge = {
    mount: function(selector, component) {
        if (typeof Vue === 'undefined') {
            console.error('Vue not loaded');
            return;
        }
        var el = document.querySelector(selector);
        if (el) {
            Vue.createApp(component).mount(el);
        }
    }
};
JS;
        }
    }

    /**
     * Get React initialization script
     *
     * @param string $version React version
     * @return string
     */
    private function getReactInit(string $version): string
    {
        return <<<JS
window.ReactComponentBridge = {
    mount: function(selector, Component, props) {
        if (typeof React === 'undefined' || typeof ReactDOM === 'undefined') {
            console.error('React not loaded');
            return;
        }
        var el = document.querySelector(selector);
        if (el) {
            var root = ReactDOM.createRoot(el);
            root.render(React.createElement(Component, props));
        }
    }
};
JS;
    }

    /**
     * Get all registered components
     *
     * @return array
     */
    public function getComponents(): array
    {
        return $this->components;
    }

    /**
     * Clear all registered components
     *
     * @return self
     */
    public function clearComponents(): self
    {
        $this->components = [];
        return $this;
    }

    /**
     * Get configuration
     *
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Set configuration
     *
     * @param array $config New configuration
     * @return self
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        if (isset($config['framework'])) {
            $this->framework = $config['framework'];
        }
        return $this;
    }
}
