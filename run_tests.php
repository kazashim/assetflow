<?php

/**
 * AssetFlow Test Runner
 *
 * This script runs all unit tests for the AssetFlow library.
 * Run from command line: php run_tests.php
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "========================================\n";
echo "  AssetFlow Library Test Suite\n";
echo "========================================\n\n";

use App\Libraries\AssetFlow\AssetManager;
use App\Libraries\AssetFlow\Adapters\Bootstrap5;
use App\Libraries\AssetFlow\Adapters\Tailwind;
use App\Libraries\AssetFlow\Adapters\Bulma;
use App\Libraries\AssetFlow\Adapters\Materialize;
use App\Libraries\AssetFlow\Adapters\RetroNES;
use App\Libraries\AssetFlow\Adapters\GlassUi;
use App\Libraries\AssetFlow\Adapters\CyberPunk;
use App\Libraries\AssetFlow\Drivers\Minifier;
use App\Libraries\AssetFlow\Drivers\Cacher;

$passed = 0;
$failed = 0;
$tests = [];

function test($name, $condition, $message = '') {
    global $passed, $failed, $tests;
    if ($condition) {
        $passed++;
        $tests[] = ['name' => $name, 'status' => 'PASS', 'message' => $message];
        echo "  ✓ {$name}\n";
    } else {
        $failed++;
        $tests[] = ['name' => $name, 'status' => 'FAIL', 'message' => $message];
        echo "  ✗ {$name}" . ($message ? " - {$message}" : "") . "\n";
    }
}

echo "1. Adapter Registration Tests\n";
echo "------------------------------\n";

$manager = new AssetManager(['auto_initialize' => false]);
$adapters = $manager->getRegisteredAdapters();
test('Built-in adapters count', count($adapters) >= 7, 'Found ' . count($adapters) . ' adapters');

$customAdapter = new Bootstrap5();
$manager->registerAdapter('custom_test', $customAdapter);
test('Custom adapter registration', in_array('custom_test', $manager->getRegisteredAdapters()));

echo "\n2. Adapter Switching Tests\n";
echo "---------------------------\n";

$manager = new AssetManager();
test('Adapter initialized', $manager->hasAdapter());
test('Default adapter is Bootstrap', str_contains($manager->getAdapterName(), 'Bootstrap'));

$manager->setAdapter('tailwind');
test('Switch to Tailwind', str_contains($manager->getAdapterName(), 'Tailwind'));

$manager->setAdapter('bulma');
test('Switch to Bulma', str_contains($manager->getAdapterName(), 'Bulma'));

$manager->setAdapter('materialize');
test('Switch to Materialize', str_contains($manager->getAdapterName(), 'Materialize'));

$manager->setAdapter('retrones');
test('Switch to RetroNES', str_contains($manager->getAdapterName(), 'NES'));

$manager->setAdapter('glassui');
test('Switch to GlassUI', str_contains($manager->getAdapterName(), 'Glass'));

$manager->setAdapter('cyberpunk');
test('Switch to CyberPunk', str_contains($manager->getAdapterName(), 'Cyber'));

echo "\n3. Version Management Tests\n";
echo "----------------------------\n";

$adapter = new Bootstrap5();
test('Default version set', !empty($adapter->getVersion()));
test('Set version', $adapter->setVersion('5.2.3')->getVersion() === '5.2.3');
test('Available versions returned', is_array($adapter->getAvailableVersions()) && count($adapter->getAvailableVersions()) > 0);
test('Latest version available', in_array('5.3.2', $adapter->getAvailableVersions()));

echo "\n4. Theme Variables Tests\n";
echo "-------------------------\n";

$theme = ['primary' => '#6366f1', 'secondary' => '#8b5cf6'];
$variables = $adapter->getThemeVariables($theme);
test('Bootstrap theme variables', str_contains($variables, '--bs-primary'));
test('Theme color value', str_contains($variables, '#6366f1'));

$tailwind = new Tailwind();
$twVars = $tailwind->getThemeVariables(['primary' => '#3b82f6']);
test('Tailwind theme variables', str_contains($twVars, '--color-primary'));

$bulma = new Bulma();
$bulmaVars = $bulma->getThemeVariables(['primary' => '#00d1b2']);
test('Bulma theme variables', str_contains($bulmaVars, '--bulma-primary'));

$materialize = new Materialize();
$matVars = $materialize->getThemeVariables(['primary' => '#2196f3']);
test('Materialize theme variables', str_contains($matVars, '--primary-color'));

echo "\n5. CSS Generation Tests\n";
echo "------------------------\n";

$cdnCss = $adapter->registerCss(true, true);
test('CDN CSS generated', count($cdnCss) > 0);
test('CDN URL contains jsdelivr', str_contains($cdnCss[0], 'cdn.jsdelivr.net'));

$localCss = $adapter->registerCss(true, false);
test('Local CSS path', str_contains($localCss[0], '/assets/vendor/'));

echo "\n6. JavaScript Generation Tests\n";
echo "-------------------------------\n";

$cdnJs = $adapter->registerJs(true, true);
test('JS assets generated', count($cdnJs) > 0);
test('Bootstrap bundle includes Popper', str_contains($cdnJs[0], 'bootstrap.bundle'));

$tailwindJs = $tailwind->registerJs(true, true);
test('Tailwind CDN script', str_contains($tailwindJs[0], 'cdn.tailwindcss.com'));

echo "\n7. Minifier Tests\n";
echo "-----------------\n";

$minifier = new Minifier(['css' => true, 'js' => true]);

$css = "/* Comment */\n.test { color: red; }";
$minifiedCss = $minifier->minifyCss($css);
test('CSS comments removed', !str_contains($minifiedCss, '/*'));
test('CSS braces preserved', str_contains($minifiedCss, '{'));

$js = "// Comment\nfunction test() { var x = 1; }";
$minifiedJs = $minifier->minifyJs($js);
test('JS comments removed', !str_contains($minifiedJs, '//'));
test('JS function preserved', str_contains($minifiedJs, 'function'));

echo "\n8. Cacher Tests\n";
echo "---------------\n";

$cacher = new Cacher(['enabled' => true, 'ttl' => 3600]);
$cacher->set('test_key', 'test_value');
test('Cache set and get', $cacher->get('test_key') === 'test_value');
test('Cache exists', $cacher->exists('test_key'));
$key = $cacher->buildKey('part1', 'part2');
test('Cache key generated', strlen($key) > 0);
$cacher->delete('test_key');

echo "\n9. Meta Tags Tests\n";
echo "-------------------\n";

$metaTags = $adapter->getMetaTags();
test('Meta tags contains viewport', isset($metaTags['viewport']));
test('Viewport has device width', str_contains($metaTags['viewport'], 'width=device-width'));

$tailwindMeta = $tailwind->getMetaTags();
test('Tailwind meta tags', isset($tailwindMeta['viewport']));

echo "\n10. Preconnect URLs Tests\n";
echo "-------------------------\n";

$preconnects = $adapter->getPreconnectUrls();
test('Preconnect is array', is_array($preconnects));
test('Preconnect not empty', count($preconnects) > 0);
test('Preconnect has jsdelivr', str_contains($preconnects[0], 'cdn.jsdelivr.net'));

echo "\n11. Full Workflow Tests\n";
echo "------------------------\n";

$manager = new AssetManager([
    'default_adapter' => 'bootstrap5',
    'prefer_cdn' => true,
    'theme' => ['primary' => '#6366f1'],
    'auto_initialize' => true,
]);

$head = $manager->renderHead();
$scripts = $manager->renderScripts();

test('Bootstrap head has meta', str_contains($head, 'viewport'));
test('Bootstrap head has CDN CSS', str_contains($head, 'cdn.jsdelivr.net'));
test('Bootstrap head has theme', str_contains($head, '--bs-primary'));
test('Bootstrap scripts has CDN', str_contains($scripts, 'cdn.jsdelivr.net'));

$manager2 = new AssetManager(['default_adapter' => 'tailwind', 'prefer_cdn' => true]);
$head2 = $manager2->renderHead();
test('Tailwind CDN loaded', str_contains($head2, 'cdn.tailwindcss.com'));

$manager3 = new AssetManager(['default_adapter' => 'bulma', 'prefer_cdn' => true]);
$head3 = $manager3->renderHead();
test('Bulma CDN loaded', str_contains($head3, 'bulma'));

echo "\n12. Creative Adapters Tests\n";
echo "----------------------------\n";

$retro = new RetroNES();
test('RetroNES has font', str_contains($retro->registerCss(true, true)[1], 'Press+Start+2P'));
test('RetroNES name', $retro->getName() === 'Retro NES.css');

$glass = new GlassUi();
$glassVars = $glass->getThemeVariables(['preset' => 'frost']);
test('GlassUI preset theme', str_contains($glassVars, '--glass-bg'));

$cyber = new CyberPunk();
$cyberVars = $cyber->getThemeVariables(['preset' => 'classic']);
test('CyberPunk preset theme', str_contains($cyberVars, '--cyber-primary'));

echo "\n";
echo "========================================\n";
echo "  Test Results Summary\n";
echo "========================================\n";
echo "  Passed: {$passed}\n";
echo "  Failed: {$failed}\n";
echo "  Total:  " . ($passed + $failed) . "\n";
echo "========================================\n";

if ($failed === 0) {
    echo "\n✓ All tests passed!\n";
} else {
    echo "\n✗ Some tests failed. Please review the output above.\n";
}

exit($failed > 0 ? 1 : 0);
