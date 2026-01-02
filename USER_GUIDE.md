# AssetFlow User Guide

This comprehensive guide provides everything you need to know to successfully install, configure, and use AssetFlow in your CodeIgniter 4 projects. Whether you are building a simple website or a complex web application, AssetFlow simplifies the management of UI framework assets while providing flexibility to adapt to different design requirements.

AssetFlow is a CodeIgniter 4 library designed to solve the common challenge of managing frontend UI frameworks in web applications. Instead of manually including CSS and JavaScript files for frameworks like Bootstrap, Tailwind, or Materialize, AssetFlow provides a unified interface that handles asset registration, CDN fallback, caching, and theming automatically. The library supports multiple UI frameworks through an adapter pattern, allowing you to switch between frameworks or support multiple frameworks in the same application with minimal code changes.

The library was created with developer experience in mind, providing sensible defaults while allowing extensive customization when needed. All built-in adapters follow a consistent interface, ensuring predictable behavior regardless of which framework you choose. The included creative adapters for special use cases like retro gaming interfaces, glassmorphism designs, and cyberpunk aesthetics demonstrate the library's extensibility and provide ready-to-use solutions for unique project requirements.

## Quick Start

### Installation

The fastest way to get started with AssetFlow is to install it through Composer in your CodeIgniter 4 project. Open your terminal, navigate to your project directory, and run the Composer command to add AssetFlow to your dependencies. If you have already published AssetFlow to Packagist with the assetflow/asset-flow package name, use the standard Composer require command.

```bash
# Navigate to your CodeIgniter 4 project
cd /path/to/your/codeigniter/project

# Install AssetFlow via Composer
composer require assetflow/asset-flow
```

If the package is not yet available on Packagist or you want to install the latest development version from GitHub, you can configure Composer to install directly from the repository. Add the repository to your composer.json and then require the package as shown.

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/kazashim/assetflow"
        }
    ],
    "require": {
        "assetflow/asset-flow": "^1.0"
    }
}
```

After running Composer install or update, verify that the AssetFlow files are present in your application's app/Libraries/AssetFlow directory. If the library is not automatically placed in the correct location, check your Composer autoload configuration and ensure your application uses the standard CodeIgniter 4 directory structure.

### Basic Implementation

Once AssetFlow is installed, you can begin using it immediately in your controllers and views. The library requires minimal setup and provides sensible defaults that work out of the box for most use cases. The following example demonstrates the simplest possible implementation using the default configuration.

In your controller, create an instance of the AssetManager class and pass it to your view. The library is autoloaded through Composer, so you do not need to manually include any files. The default configuration uses Bootstrap 5 with CDN resources and basic theming.

```php
<?php

namespace App\Controllers;

use App\Libraries\AssetFlow\AssetManager;

class Home extends BaseController
{
    public function index()
    {
        $assets = new AssetManager();

        return view('home', [
            'assets' => $assets,
        ]);
    }
}
```

In your view file, render the asset tags in the appropriate locations within your HTML structure. The renderHead method generates all CSS links, meta tags, preconnect hints, and theme CSS variables for the document head. The renderScripts method generates JavaScript tags and framework initialization scripts. The renderBodyAttributes method returns any HTML attributes that should be applied to the body element.

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?= $assets->renderHead() ?>
</head>
<body>
    <div class="container py-5">
        <h1 class="mb-4">Welcome to AssetFlow</h1>
        <p class="lead">This page uses AssetFlow for asset management.</p>
    </div>

    <?= $assets->renderScripts() ?>
</body>
</html>
```

Load your page in a browser and verify that the framework assets are loading correctly. Inspect the page source to confirm that CSS and JavaScript tags are being generated with the correct URLs. The AssetFlow library will output Bootstrap 5 CSS in the head and the JavaScript bundle at the end of the body by default.

## Configuration

### Using the Configuration File

For projects that require specific settings, create or modify the AssetFlow configuration file in your application's app/Config directory. The configuration file provides a central location for all library settings and is the recommended approach for customizing AssetFlow behavior across your application.

If the configuration file was not created during installation, create a new file named AssetFlow.php in your app/Config directory. Copy the following template and adjust the settings to match your project requirements.

```php
<?php

namespace App\Config;

use CodeIgniter\Config\BaseConfig;

class AssetFlow extends BaseConfig
{
    // Default UI framework adapter
    public $defaultAdapter = 'bootstrap5';

    // Environment: 'development' or 'production'
    public $environment = 'development';

    // Use CDN URLs for framework assets
    public $preferCdn = true;

    // Fall back to local assets if CDN fails
    public $cdnFallback = true;

    // Enable asset caching
    public $cacheEnabled = true;

    // Cache TTL in seconds (86400 = 24 hours)
    public $cacheTtl = 86400;

    // Minify CSS assets
    public $minifyCss = true;

    // Minify JavaScript assets
    public $minifyJs = true;

    // Default theme configuration
    public $theme = [
        'primary' => '#6366f1',
        'secondary' => '#8b5cf6',
    ];
}
```

### Runtime Configuration

For situations where you need to override configuration settings at runtime, pass configuration options directly to the AssetManager constructor or use the available setter methods. Runtime configuration is useful for page-specific adjustments or when different sections of your application require different asset settings.

```php
// Constructor configuration
$assets = new AssetManager([
    'default_adapter' => 'tailwind',
    'prefer_cdn' => true,
    'theme' => [
        'primary' => '#3b82f6',
        'secondary' => '#8b5cf6',
    ],
]);

// Runtime method configuration
$assets->setAdapter('materialize')
       ->setVersion('1.0.0')
       ->setTheme([
           'primary' => '#2196f3',
           'secondary' => '#ff9800',
       ]);
```

### Environment-Based Configuration

Many applications use different configurations for development and production environments. You can implement environment-based configuration by checking environment variables or using CodeIgniter's environment detection feature. This approach ensures optimal settings for each deployment context without modifying code between environments.

```php
$environment = getenv('CI_ENVIRONMENT') ?: 'production';

$config = [
    'default_adapter' => 'bootstrap5',
    'environment' => $environment,
    'prefer_cdn' => $environment === 'production',
    'cacheEnabled' => $environment === 'production',
    'minify_css' => $environment === 'production',
    'minify_js' => $environment === 'production',
];

$assets = new AssetManager($config);
```

## Working with Adapters

### Available Adapters

AssetFlow includes seven adapters for popular and creative UI frameworks. Each adapter provides a consistent interface while implementing framework-specific asset registration and theming. Understanding the available adapters helps you choose the right framework for your project.

The Bootstrap 5 adapter is the default and provides comprehensive support for the most popular CSS framework. It includes the complete Bootstrap CSS and JavaScript bundle with Popper for positioning floating components. The adapter supports all Bootstrap 5.x versions and generates CSS variables for theming.

The Tailwind CSS adapter uses the Tailwind Play CDN for rapid development and prototyping. This adapter differs from others because Tailwind's CDN handles CSS through JavaScript rather than serving pre-built CSS files. The adapter supports custom configuration and plugins through the CDN URL parameters.

The Bulma adapter provides lightweight Flexbox-based styling without JavaScript requirements. It includes CSS custom property mappings for theming and initialization scripts for common interactive patterns like dropdowns and mobile menu toggles.

The Materialize adapter implements Google's Material Design specifications with a comprehensive component library. It includes JavaScript for all components including modals, sliders, datepickers, and form elements. The adapter provides automatic initialization of all components with data attributes.

The RetroNES adapter implements 8-bit NES-style UI components for projects requiring nostalgic or gaming-inspired aesthetics. It includes the Press Start 2P pixel font and scanline overlay effects. This adapter is particularly useful for retro gaming websites, pixel art projects, or playful interface designs.

The GlassUI adapter implements modern glassmorphism design with translucent backgrounds, blur effects, and gradient overlays. It includes JavaScript-powered gradient orb animations and hover parallax effects. The adapter supports multiple presets for different glass styling variations.

The CyberPunk adapter implements a futuristic cyberpunk aesthetic with neon glows, glitch effects, and sci-fi visual elements. It includes scanline overlays, holographic hover interactions, and typing effects. The adapter supports color presets for different cyberpunk color schemes.

### Switching Between Adapters

Changing the UI framework in your application requires only a single configuration change when using AssetFlow. The adapter pattern abstracts framework-specific details, allowing you to switch between adapters without modifying your view templates or application logic.

```php
// Use Bootstrap 5
$assets->setAdapter('bootstrap5');

// Switch to Tailwind CSS
$assets->setAdapter('tailwind');

// Switch to Materialize
$assets->setAdapter('materialize');

// Use a creative adapter
$assets->setAdapter('cyberpunk');
```

For applications that need to use multiple frameworks simultaneously, create separate AssetManager instances for each framework. This approach allows different pages or sections of your application to use different UI frameworks as needed.

```php
// Asset manager for public pages
$publicAssets = new AssetManager(['default_adapter' => 'bootstrap5']);

// Asset manager for admin panel
$adminAssets = new AssetManager(['default_adapter' => 'materialize']);

// Asset manager for marketing pages
$marketingAssets = new AssetManager(['default_adapter' => 'tailwind']);
```

### Adapter Version Management

Each adapter supports multiple framework versions, allowing you to maintain compatibility with specific component versions or gradually upgrade frameworks across your application. Use the setVersion method to specify which version to use.

```php
$adapter = new \App\Libraries\AssetFlow\Adapters\Bootstrap5();

// Set specific version
$adapter->setVersion('5.3.0');

// Get available versions
$versions = $adapter->getAvailableVersions();
// Returns: ['5.3.2', '5.3.1', '5.3.0', '5.2.3', ...]
```

## Theming

### Theme Basics

AssetFlow's theming system converts configuration values into framework-specific CSS custom properties. Each adapter interprets theme variables according to its framework's CSS architecture, ensuring that theme values are applied correctly regardless of which framework you use. This abstraction simplifies theme management while maintaining framework-specific compatibility.

The theme configuration accepts a simple key-value array where keys correspond to theme properties like colors, spacing, and typography. The adapter translates these keys into the appropriate CSS variables for its framework.

```php
$assets = new AssetManager();
$assets->setTheme([
    'primary' => '#6366f1',
    'secondary' => '#8b5cf6',
    'success' => '#22c55e',
    'danger' => '#ef4444',
    'warning' => '#f59e0b',
    'info' => '#0ea5e9',
]);
```

### Framework-Specific Theming

Each framework uses different CSS variable naming conventions, and the corresponding AssetFlow adapter translates theme keys accordingly. Understanding these mappings helps you configure themes effectively across different adapters.

For Bootstrap 5, theme keys map to Bootstrap's CSS custom properties which use the --bs- prefix. The adapter translates primary to --bs-primary, secondary to --bs-secondary, and so on. Bootstrap-specific keys like radius map to --bs-border-radius.

```php
$assets->setAdapter('bootstrap5');
$assets->setTheme([
    'primary' => '#6366f1',
    'secondary' => '#8b5cf6',
    'radius' => '0.5rem',
    'body-bg' => '#f8fafc',
    'body-color' => '#1e293b',
]);
```

For Tailwind CSS, the adapter generates a tailwind.config JavaScript object that extends the default theme. Colors and other design tokens are configured through this configuration object that the Tailwind CDN processes at runtime. The theme keys map to Tailwind's color palette extensions.

```php
$assets->setAdapter('tailwind');
$assets->setTheme([
    'primary' => '#6366f1',
    'secondary' => '#8b5cf6',
]);
```

For creative adapters, theme variables enable aesthetic customization while maintaining the adapter's distinctive visual style. The RetroNES adapter maps primary, secondary, and other keys to NES.css color variables. The CyberPunk adapter supports preset color schemes and individual neon color customization.

```php
// CyberPunk with preset
$assets->setAdapter('cyberpunk');
$assets->setTheme([
    'preset' => 'synthwave',
]);

// CyberPunk with custom colors
$assets->setTheme([
    'neon-primary' => '#00ffff',
    'neon-secondary' => '#ff00ff',
]);
```

### Preset Themes

Several adapters include preset theme configurations that provide cohesive color schemes for common design requirements. Presets simplify theme configuration by providing pre-defined values that work well together.

```php
// Use built-in presets
$assets->setPreset('dark');       // Dark mode colors
$assets->setPreset('light');      // Light mode colors
$assets->setPreset('corporate');  // Professional business colors
$assets->setPreset('startup');    // Modern tech startup colors

// Presets can be combined with custom theme values
$assets->setPreset('dark')
       ->setTheme([
           'primary' => '#6366f1',  // Override preset primary color
       ]);
```

## Adding Custom Assets

### Including Additional CSS

Beyond the framework assets managed by adapters, you can register custom CSS files that should be included on your pages. This is useful for project-specific stylesheets, third-party component libraries, or page-specific styling.

```php
$assets = new AssetManager();

// Add custom stylesheet with attributes
$assets->addCss('/css/custom-styles.css');
$assets->addCss('/css/print-styles.css', ['media' => 'print']);

// Add third-party library
$assets->addCss('https://cdn.example.com/libs/highlight.css');
```

### Including Additional JavaScript

Custom JavaScript files can be registered similarly to CSS files. You can specify additional attributes like defer, async, or custom data attributes for advanced loading configurations.

```php
$assets = new AssetManager();

// Add custom scripts
$assets->addJs('/js/main.js');
$assets->addJs('/js/analytics.js', ['defer' => true]);

// Add third-party scripts
$assets->addJs('https://cdn.example.com/tracker.js', ['async' => true]);
```

### Conditional Asset Loading

For applications that require different assets on different pages, consider creating separate AssetManager instances or configuring assets conditionally based on the current route. This approach keeps asset loading efficient by including only necessary resources.

```php
// In a base controller
class BaseController extends Controller
{
    protected $assets;

    protected function setupAssets()
    {
        $this->assets = new AssetManager([
            'default_adapter' => 'bootstrap5',
        ]);
    }
}

// In a page-specific controller
class Blog extends BaseController
{
    public function index()
    {
        // Blog uses default assets
        $this->setupAssets();
        
        return view('blog/index', [
            'assets' => $this->assets,
        ]);
    }

    public function admin()
    {
        // Admin uses different adapter
        $this->assets = new AssetManager([
            'default_adapter' => 'materialize',
        ]);
        
        return view('blog/admin', [
            'assets' => $this->assets,
        ]);
    }
}
```

## Caching and Performance

### Understanding Cache Behavior

AssetFlow includes a caching system that stores compiled HTML output to minimize processing overhead on subsequent requests. When caching is enabled, the library generates asset tags once and stores the result in the configured cache backend. Subsequent requests retrieve the cached output without regenerating it.

The cache system is particularly beneficial in production environments where the same asset configuration is used across many requests. Cached output is automatically invalidated when configuration changes or when new versions are released, ensuring users always receive current asset information.

```php
$config = [
    'cacheEnabled' => true,
    'cacheTtl' => 86400,      // 24 hours
    'cacheDriver' => 'file',  // file, redis, memcached
];

$assets = new AssetManager($config);
```

### Cache Management

You can clear the cache manually when needed, such as after deploying changes or when troubleshooting asset loading issues. The clearCache method invalidates all cached asset output, forcing regeneration on the next request.

```php
$assets = new AssetManager();

// Clear all cached assets
$assets->clearCache();

// Check cache statistics
$stats = $assets->getCacheStats();
// Returns: ['hits' => 100, 'misses' => 5, 'hit_rate' => '95.2%']
```

### Performance Recommendations

For optimal performance in production environments, enable all performance-related settings. Minification reduces file sizes for faster downloads, caching reduces server processing, and CDN usage improves global availability and reduces latency.

```php
$productionConfig = [
    'environment' => 'production',
    'prefer_cdn' => true,
    'cdnFallback' => true,
    'cacheEnabled' => true,
    'cacheTtl' => 86400,
    'minifyCss' => true,
    'minifyJs' => true,
];
```

## CDN and Fallback

### CDN Configuration

AssetFlow can use CDN resources for framework assets instead of local files, which provides several benefits including better caching, improved global availability, and reduced server load. CDN usage is recommended for production environments.

```php
$config = [
    'preferCdn' => true,     // Use CDN URLs
    'cdnFallback' => true,   // Fall back to local if CDN fails
];

$assets = new AssetManager($config);
```

### Local Asset Fallback

When CDN fallback is enabled, AssetFlow automatically loads local assets if CDN resources fail to load. This ensures your application remains functional even when CDN services are unavailable or when users have restricted internet access.

To use local assets, download the framework files to your public/assets/vendor directory using the structure expected by AssetFlow. For example, Bootstrap 5 files should be placed at public/assets/vendor/bootstrap5/{version}/css/bootstrap.min.css and public/assets/vendor/bootstrap5/{version}/js/bootstrap.bundle.min.js.

```bash
# Example directory structure for local assets
public/
└── assets/
    └── vendor/
        ├── bootstrap5/
        │   └── 5.3.2/
        │       ├── css/
        │       │   └── bootstrap.min.css
        │       └── js/
        │           └── bootstrap.bundle.min.js
        └── tailwind/
            └── 3.4.0/
                └── tailwind.js
```

## Common Use Cases

### Multi-Page Application

For applications with multiple pages using the same UI framework, create the AssetManager in a base controller and pass it to all views. This ensures consistent asset loading across your application while allowing page-specific customization.

```php
// app/Controllers/BaseController.php
abstract class BaseController extends Controller
{
    protected $assets;

    protected function initAssets()
    {
        $this->assets = new AssetManager([
            'default_adapter' => 'bootstrap5',
            'prefer_cdn' => true,
            'theme' => $this->getThemeConfig(),
        ]);
    }

    protected function getThemeConfig()
    {
        return [
            'primary' => config('App')->primaryColor ?? '#6366f1',
        ];
    }
}

// app/Controllers/Pages.php
class Pages extends BaseController
{
    public function __construct()
    {
        $this->initAssets();
    }

    public function home()
    {
        return view('home', [
            'assets' => $this->assets,
        ]);
    }

    public function about()
    {
        return view('about', [
            'assets' => $this->assets,
        ]);
    }
}
```

### Multi-Framework Application

Some applications require different UI frameworks for different sections. For example, an admin panel might use Materialize while the public site uses Bootstrap. Create separate AssetManager instances for each section.

```php
// Admin controller
class Admin extends BaseController
{
    public function dashboard()
    {
        $adminAssets = new AssetManager([
            'default_adapter' => 'materialize',
            'prefer_cdn' => true,
        ]);

        return view('admin/dashboard', [
            'assets' => $adminAssets,
        ]);
    }
}

// Public controller
class PublicSite extends BaseController
{
    public function index()
    {
        $publicAssets = new AssetManager([
            'default_adapter' => 'bootstrap5',
            'prefer_cdn' => true,
        ]);

        return view('public/home', [
            'assets' => $publicAssets,
        ]);
    }
}
```

### Theming by User Preference

Applications that allow users to choose their preferred theme can use AssetFlow to dynamically switch between adapters or color schemes based on user settings.

```php
class ThemedController extends BaseController
{
    public function index()
    {
        $userTheme = auth()->user()->theme_preference ?? 'bootstrap5';
        $userColors = auth()->user()->color_scheme ?? [];

        $assets = new AssetManager([
            'default_adapter' => $userTheme,
            'prefer_cdn' => true,
            'theme' => $userColors,
        ]);

        return view('dashboard', [
            'assets' => $assets,
        ]);
    }
}
```

## Troubleshooting

### Assets Not Loading

If framework assets are not loading correctly, first verify that your configuration is correct and that the adapter name matches a registered adapter. Check that CDN URLs are accessible from your environment if using CDN mode.

```php
// Debug adapter configuration
$assets = new AssetManager();
echo 'Adapter: ' . $assets->getAdapterName();
echo 'Version: ' . $assets->getAdapter()->getVersion();
```

### Caching Issues

If changes to your configuration or theme are not reflected in the output, the cache may be serving stale content. Clear the cache using the clearCache method and verify that cacheEnabled is set correctly.

```php
$assets = new AssetManager();

// Clear cache and regenerate
$assets->clearCache();
echo $assets->renderHead();
```

### Namespace Conflicts

If you encounter autoloading errors, verify that your Composer autoloader is properly configured and that you have run composer dump-autoload after installation. Ensure you are using the correct namespace in your use statements.

```php
// Correct namespace
use App\Libraries\AssetFlow\AssetManager;
```

## Additional Resources

For more information about AssetFlow, including advanced configuration options, adapter development, and contribution guidelines, refer to the full documentation at the GitHub repository. The repository includes example code, test suites, and community resources for getting help and contributing to the project.

The AssetFlow library was authored by Kazashim Kuzasuwat, who welcomes questions, suggestions, and contributions from the developer community. For support requests, feature suggestions, or general inquiries, please contact the author at kazashimkuzasuwat@gmail.com.

---

**AssetFlow User Guide**

Author: Kazashim Kuzasuwat  
Email: kazashimkuzasuwat@gmail.com  
Repository: https://github.com/kazashim/assetflow

This guide provides comprehensive instructions for installing, configuring, and using the AssetFlow library in CodeIgniter 4 projects.
