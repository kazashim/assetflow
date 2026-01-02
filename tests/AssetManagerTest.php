<?php

namespace Tests;

use App\Libraries\AssetFlow\AssetManager;
use App\Libraries\AssetFlow\Adapters\Bootstrap5;
use App\Libraries\AssetFlow\Adapters\Tailwind;
use App\Libraries\AssetFlow\Drivers\Minifier;
use App\Libraries\AssetFlow\Drivers\Cacher;

/**
 * AssetManager Test Class
 *
 * Unit tests for the AssetFlow library functionality.
 */
class AssetManagerTest
{
    private array $testResults = [];
    private int $passed = 0;
    private int $failed = 0;

    /**
     * Run all tests
     *
     * @return array
     */
    public function runAll(): array
    {
        $this->testAdapterRegistration();
        $this->testAdapterSwitching();
        $this->testVersionManagement();
        $this->testThemeVariables();
        $this->testCssGeneration();
        $this->testJsGeneration();
        $this->testMinifier();
        $this->testCacher();
        $this->testMetaTags();
        $this->testPreconnectUrls();

        return [
            'passed' => $this->passed,
            'failed' => $this->failed,
            'results' => $this->testResults,
        ];
    }

    /**
     * Test adapter registration and retrieval
     */
    private function testAdapterRegistration(): void
    {
        $manager = new AssetManager(['auto_initialize' => false]);

        // Test built-in adapters are registered
        $adapters = $manager->getRegisteredAdapters();
        $this->assert(
            count($adapters) >= 7,
            'Built-in adapters should be registered',
            'Adapter registration'
        );

        // Test custom adapter registration
        $customAdapter = new Bootstrap5();
        $manager->registerAdapter('custom', $customAdapter);
        $this->assert(
            in_array('custom', $manager->getRegisteredAdapters()),
            'Custom adapter should be registered',
            'Custom adapter registration'
        );
    }

    /**
     * Test adapter switching
     */
    private function testAdapterSwitching(): void
    {
        $manager = new AssetManager();

        // Test initial adapter
        $this->assert(
            $manager->hasAdapter(),
            'Adapter should be initialized',
            'Adapter initialization'
        );

        $this->assert(
            str_contains($manager->getAdapterName(), 'Bootstrap'),
            'Default adapter should be Bootstrap',
            'Default adapter'
        );

        // Test switching adapters
        $manager->setAdapter('tailwind');
        $this->assert(
            str_contains($manager->getAdapterName(), 'Tailwind'),
            'Adapter should switch to Tailwind',
            'Adapter switching'
        );

        $manager->setAdapter('bulma');
        $this->assert(
            str_contains($manager->getAdapterName(), 'Bulma'),
            'Adapter should switch to Bulma',
            'Adapter switching'
        );
    }

    /**
     * Test version management
     */
    private function testVersionManagement(): void
    {
        $manager = new AssetManager(['auto_initialize' => false]);
        $adapter = new Bootstrap5();

        // Test version setting
        $adapter->setVersion('5.2.3');
        $this->assert(
            $adapter->getVersion() === '5.2.3',
            'Version should be set correctly',
            'Version setting'
        );

        // Test available versions
        $versions = $adapter->getAvailableVersions();
        $this->assert(
            is_array($versions) && count($versions) > 0,
            'Available versions should be returned',
            'Available versions'
        );

        $this->assert(
            in_array('5.3.2', $versions),
            'Latest version should be in available versions',
            'Version availability'
        );
    }

    /**
     * Test theme variable generation
     */
    private function testThemeVariables(): void
    {
        $adapter = new Bootstrap5();

        // Test Bootstrap theme variables
        $theme = [
            'primary' => '#6366f1',
            'secondary' => '#8b5cf6',
            'radius' => '0.5rem',
        ];

        $variables = $adapter->getThemeVariables($theme);
        $this->assert(
            str_contains($variables, '--bs-primary'),
            'Bootstrap theme should contain primary variable',
            'Bootstrap theme variables'
        );

        $this->assert(
            str_contains($variables, '#6366f1'),
            'Theme should contain color value',
            'Theme color value'
        );

        // Test Tailwind theme variables
        $tailwind = new Tailwind();
        $tailwindTheme = [
            'primary' => '#3b82f6',
            'secondary' => '#8b5cf6',
        ];

        $tailwindVars = $tailwind->getThemeVariables($tailwindTheme);
        $this->assert(
            str_contains($tailwindVars, '--color-primary'),
            'Tailwind theme should contain primary variable',
            'Tailwind theme variables'
        );
    }

    /**
     * Test CSS generation
     */
    private function testCssGeneration(): void
    {
        $adapter = new Bootstrap5();

        // Test CDN CSS
        $cdnCss = $adapter->registerCss(true, true);
        $this->assert(
            count($cdnCss) > 0,
            'CSS assets should be generated',
            'CSS generation'
        );

        $this->assert(
            str_contains($cdnCss[0], 'cdn.jsdelivr.net'),
            'CDN CSS should contain jsdelivr URL',
            'CDN CSS URL'
        );

        // Test local CSS
        $localCss = $adapter->registerCss(true, false);
        $this->assert(
            str_contains($localCss[0], '/assets/vendor/'),
            'Local CSS should contain asset path',
            'Local CSS path'
        );
    }

    /**
     * Test JavaScript generation
     */
    private function testJsGeneration(): void
    {
        $adapter = new Bootstrap5();

        // Test CDN JS
        $cdnJs = $adapter->registerJs(true, true);
        $this->assert(
            count($cdnJs) > 0,
            'JS assets should be generated',
            'JS generation'
        );

        $this->assert(
            str_contains($cdnJs[0], 'cdn.jsdelivr.net'),
            'CDN JS should contain jsdelivr URL',
            'CDN JS URL'
        );

        // Test that Bootstrap includes bundle (Popper included)
        $this->assert(
            str_contains($cdnJs[0], 'bootstrap.bundle'),
            'Bootstrap JS should include bundle',
            'Bootstrap bundle'
        );
    }

    /**
     * Test minifier functionality
     */
    private function testMinifier(): void
    {
        $minifier = new Minifier(['css' => true, 'js' => true]);

        // Test CSS minification
        $css = <<<CSS
/* This is a comment */
.test {
    color: red;
    background: blue;
}
CSS;

        $minified = $minifier->minifyCss($css);
        $this->assert(
            !str_contains($minified, '/*'),
            'CSS comments should be removed',
            'CSS comment removal'
        );

        $this->assert(
            str_contains($minified, '{'),
            'Minified CSS should contain braces',
            'CSS brace preservation'
        );

        // Test JS minification
        $js = <<<JS
// This is a comment
function test() {
    var x = 1;
    var y = 2;
}
JS;

        $minifiedJs = $minifier->minifyJs($js);
        $this->assert(
            !str_contains($minifiedJs, '//'),
            'JS comments should be removed',
            'JS comment removal'
        );

        $this->assert(
            str_contains($minifiedJs, 'function'),
            'Minified JS should contain function keyword',
            'JS keyword preservation'
        );
    }

    /**
     * Test cacher functionality
     */
    private function testCacher(): void
    {
        $cacher = new Cacher([
            'enabled' => true,
            'ttl' => 3600,
        ]);

        // Test set and get
        $cacher->set('test_key', 'test_value');
        $this->assert(
            $cacher->get('test_key') === 'test_value',
            'Cached value should be retrieved',
            'Cache get'
        );

        // Test existence check
        $this->assert(
            $cacher->exists('test_key'),
            'Existing key should return true',
            'Cache existence'
        );

        // Test key building
        $key = $cacher->buildKey('adapter', 'version', 'theme', 'head');
        $this->assert(
            strlen($key) > 0,
            'Cache key should be generated',
            'Cache key generation'
        );

        // Test stats
        $stats = $cacher->getStats();
        $this->assert(
            isset($stats['hits']),
            'Cache stats should contain hits',
            'Cache stats'
        );

        // Cleanup
        $cacher->delete('test_key');
    }

    /**
     * Test meta tags generation
     */
    private function testMetaTags(): void
    {
        $adapter = new Bootstrap5();
        $metaTags = $adapter->getMetaTags();

        $this->assert(
            isset($metaTags['viewport']),
            'Meta tags should contain viewport',
            'Viewport meta tag'
        );

        $this->assert(
            str_contains($metaTags['viewport'], 'width=device-width'),
            'Viewport should contain device width',
            'Viewport content'
        );
    }

    /**
     * Test preconnect URLs
     */
    private function testPreconnectUrls(): void
    {
        $adapter = new Bootstrap5();
        $preconnects = $adapter->getPreconnectUrls();

        $this->assert(
            is_array($preconnects),
            'Preconnect URLs should be an array',
            'Preconnect type'
        );

        $this->assert(
            count($preconnects) > 0,
            'Preconnect URLs should not be empty',
            'Preconnect count'
        );

        $this->assert(
            str_contains($preconnects[0], 'cdn.jsdelivr.net'),
            'Preconnect should include jsdelivr',
            'Preconnect CDN'
        );
    }

    /**
     * Asset manager full workflow test
     */
    public function testFullWorkflow(): array
    {
        $results = [];

        // Test 1: Bootstrap with CDN
        $manager = new AssetManager([
            'default_adapter' => 'bootstrap5',
            'environment' => 'development',
            'prefer_cdn' => true,
            'theme' => ['primary' => '#6366f1'],
        ]);

        $head = $manager->renderHead();
        $scripts = $manager->renderScripts();

        $results['bootstrap_cdn'] = [
            'has_meta' => str_contains($head, 'viewport'),
            'has_css' => str_contains($head, 'cdn.jsdelivr.net'),
            'has_theme' => str_contains($head, '--bs-primary'),
            'has_js' => str_contains($scripts, 'cdn.jsdelivr.net'),
        ];

        // Test 2: Tailwind with CDN
        $manager2 = new AssetManager([
            'default_adapter' => 'tailwind',
            'prefer_cdn' => true,
        ]);

        $head2 = $manager2->renderHead();
        $scripts2 = $manager2->renderScripts();

        $results['tailwind_cdn'] = [
            'has_tailwind' => str_contains($head2, 'cdn.tailwindcss.com'),
            'has_init_script' => str_contains($scripts2, 'tailwind.config'),
        ];

        // Test 3: Bulma
        $manager3 = new AssetManager([
            'default_adapter' => 'bulma',
            'prefer_cdn' => true,
        ]);

        $head3 = $manager3->renderHead();
        $results['bulma'] = [
            'has_bulma' => str_contains($head3, 'bulma'),
        ];

        // Test 4: Materialize
        $manager4 = new AssetManager([
            'default_adapter' => 'materialize',
            'prefer_cdn' => true,
        ]);

        $head4 = $manager4->renderHead();
        $results['materialize'] = [
            'has_materialize' => str_contains($head4, 'materialize'),
        ];

        return $results;
    }

    /**
     * Assert helper
     */
    private function assert(bool $condition, string $message, string $testName): void
    {
        if ($condition) {
            $this->passed++;
            $this->testResults[] = [
                'name' => $testName,
                'status' => 'PASS',
                'message' => $message,
            ];
        } else {
            $this->failed++;
            $this->testResults[] = [
                'name' => $testName,
                'status' => 'FAIL',
                'message' => $message,
            ];
        }
    }

    /**
     * Get test results
     */
    public function getResults(): array
    {
        return [
            'passed' => $this->passed,
            'failed' => $this->failed,
            'results' => $this->testResults,
        ];
    }
}
