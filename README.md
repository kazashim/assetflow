# AssetFlow - CodeIgniter 4 UI Asset Management Library

AssetFlow is a comprehensive CodeIgniter 4 library for managing UI framework assets with support for multiple adapters, caching, minification, and theming. It provides a clean, extensible architecture that allows developers to easily switch between different UI frameworks while maintaining consistent asset management practices across their applications.

This library was created to solve a common problem in CodeIgniter development: managing multiple UI frameworks and their associated assets across different projects. Instead of manually including CSS and JavaScript files for each framework, AssetFlow provides a unified interface that handles asset registration, CDN fallback, caching, and theming automatically. The adapter pattern makes it simple to switch between frameworks or add support for new ones without modifying the core library code.

The library supports seven UI framework adapters out of the box, including popular choices like Bootstrap 5 and Tailwind CSS, as well as creative adapters for special use cases like retro gaming interfaces, glassmorphism designs, and cyberpunk aesthetics. Each adapter implements a consistent interface, ensuring that switching between frameworks requires only a single configuration change rather than extensive code modifications.

AssetFlow was authored by Kazashim Kuzasuwat, a software developer passionate about creating clean, maintainable code solutions for common web development challenges. For questions, suggestions, or contributions, please contact the author at kazashimkuzasuwat@gmail.com.

---

## 1. Installation

### 1.1 Prerequisites

Before installing AssetFlow, ensure your development environment meets the following requirements. CodeIgniter 4.0 or higher is required, as the library leverages modern features of the framework including the configuration system, service containers, and cache handlers. PHP 8.0 or higher is recommended for optimal performance, though the library maintains compatibility with PHP 7.4 for projects that have not yet upgraded.

Your project should have Composer installed for dependency management, as AssetFlow follows modern PHP packaging practices. If you are working within an existing CodeIgniter 4 project, AssetFlow can be integrated seamlessly without requiring changes to your application's structure. For new projects, you may start with a fresh CodeIgniter 4 installation and add AssetFlow as described below.

The library includes optional dependencies for enhanced functionality. The matthiasmullie/minify package provides advanced JavaScript minification when the basic built-in minifier does not meet your requirements. For caching, AssetFlow supports multiple backends including Redis and Memcached when the corresponding PHP extensions are available. The file-based caching driver works without additional dependencies and is suitable for most use cases.

### 1.2 Installing via Composer

The recommended method for installing AssetFlow is through Composer, which handles autoloading and dependency management automatically. Open your terminal or command prompt, navigate to your CodeIgniter 4 project directory, and execute the following command to add AssetFlow to your project's dependencies.

The AssetFlow library is not yet published on Packagist at the time of this writing, so you will need to install it directly from the GitHub repository. Add the following to your composer.json file in the require section, or use the CLI command shown below to add the repository as a VCS dependency.

```bash
composer require assetflow/asset-flow
```

If the package is not yet available through Packagist, you can install it directly from the GitHub repository by adding the VCS repository to your composer.json configuration and then requiring the package.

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

After adding the repository configuration, run composer update to download and install the package along with its dependencies. Composer will automatically generate the autoloader configuration and make the AssetFlow classes available throughout your application.

### 1.3 Manual Installation

For projects that do not use Composer or for situations where you need to integrate AssetFlow without modifying your dependency configuration, manual installation is possible. Download the latest release from the GitHub repository releases page, then extract the archive to a temporary directory.

Copy the app/Libraries/AssetFlow directory to your CodeIgniter application's app/Libraries/ directory. If your application uses a different namespace for application classes, you may need to update the namespace declarations in the library files to match your configuration. Copy the app/Config/AssetFlow.php file to your application's app/Config/ directory, adjusting any configuration values as needed for your environment.

For manual installation, you must ensure that the library files are properly autoloaded by CodeIgniter's autoloader. Add the following to your app/Config/Autoload.php file in the $classmap array if you encounter any autoloading issues.

```php
$classmap = [
    'App\\Libraries\\AssetFlow\\AssetManager' => APPPATH . 'Libraries/AssetFlow/AssetManager.php',
    'App\\Libraries\\AssetFlow\\Drivers\\Minifier' => APPPATH . 'Libraries/AssetFlow/Drivers/Minifier.php',
    'App\\Libraries\\AssetFlow\\Drivers\\Cacher' => APPPATH . 'Libraries/AssetFlow/Drivers/Cacher.php',
    // Add adapter class mappings as needed
];
```

### 1.4 Directory Structure

After successful installation, your project structure should include the AssetFlow library files in the expected locations. The library is organized into logical components that separate concerns and make the codebase maintainable. Understanding this structure will help you navigate the library files when customizing adapters or extending functionality.

The main library directory contains the AssetManager class, which serves as the primary entry point for all library operations. This class coordinates the adapter system, caching, minification, and asset rendering. The Interfaces directory contains the UiAdapterInterface that all adapters must implement, ensuring consistency across different framework integrations.

The Drivers directory houses supporting functionality including the Minifier class for CSS and JavaScript compression and the Cacher class for managing cached asset output. The Adapters directory contains the concrete implementations for each supported UI framework, including both popular frameworks and creative adapters for specialized use cases.

```
your-project/
├── app/
│   ├── Config/
│   │   └── AssetFlow.php           # Library configuration
│   └── Libraries/
│       └── AssetFlow/
│           ├── AssetManager.php    # Main library class
│           ├── Interfaces/
│           │   └── UiAdapterInterface.php
│           ├── Drivers/
│           │   ├── Minifier.php
│           │   └── Cacher.php
│           └── Adapters/
│               ├── Bootstrap5.php
│               ├── Tailwind.php
│               ├── Bulma.php
│               ├── Materialize.php
│               ├── RetroNES.php
│               ├── GlassUi.php
│               └── CyberPunk.php
└── public/
    └── assets/
        └── vendor/                 # Local asset storage
```

---

## 2. Configuration

### 2.1 Basic Configuration

The AssetFlow library is configured through the App\Config\AssetFlow configuration file, which provides sensible defaults while allowing customization for specific project requirements. After installation, copy the provided configuration file to your application's config directory if it was not automatically placed there during the installation process.

The configuration file uses CodeIgniter's BaseConfig class, which provides validation and type casting for configuration values. You can modify the configuration by editing the property values directly or by setting configuration values in your controller or bootstrap files for environment-specific overrides.

The following example demonstrates a basic configuration setup for a production environment that uses CDN resources with aggressive caching enabled.

```php
<?php

namespace App\Config;

use CodeIgniter\Config\BaseConfig;

class AssetFlow extends BaseConfig
{
    public $defaultAdapter = 'bootstrap5';
    public $environment = 'production';
    public $preferCdn = true;
    public $cdnFallback = true;
    public $cacheEnabled = true;
    public $cacheTtl = 86400;
    public $minifyCss = true;
    public $minifyJs = true;
    public $theme = [
        'primary' => '#6366f1',
        'secondary' => '#8b5cf6',
    ];
}
```

### 2.2 Adapter Configuration

The defaultAdapter setting determines which UI framework is loaded when the AssetManager is instantiated without specifying an adapter explicitly. The available adapter names correspond to the adapter class names in lowercase: bootstrap5, tailwind, bulma, materialize, retrones, glassui, and cyberpunk. Choose the adapter that matches your project's primary UI framework to minimize additional configuration.

You can override the default adapter at runtime by calling the setAdapter method on the AssetManager instance. This is useful when your application needs to render different pages with different UI frameworks, such as an admin panel using Bootstrap and a marketing page using Tailwind.

```php
$assets = new AssetManager();
$assets->setAdapter('tailwind');
```

### 2.3 Environment Configuration

The environment setting controls several behaviors that affect asset delivery and performance. In development mode, assets are served unminified and local file paths are preferred over CDN URLs, making debugging easier. Production mode enables minification, prefers CDN resources for better caching, and enables aggressive caching of compiled asset output.

You can switch between environments programmatically by calling the enableDevelopment or enableProduction methods, which also clear any cached asset output to ensure the new environment settings take effect immediately.

```php
$assets = new AssetManager();

// Enable development mode
$assets->enableDevelopment();

// Enable production mode
$assets->enableProduction();
```

### 2.4 CDN Configuration

The preferCdn setting determines whether CDN URLs or local file paths are used for framework assets. When enabled, AssetFlow generates link and script tags pointing to CDN providers like jsDelivr, cdnjs, or unpkg depending on the adapter's configuration. When disabled, AssetFlow expects framework assets to be available in the public/assets/vendor/{adapter}/ directory.

The cdnFallback setting enables automatic fallback to local assets when CDN resources fail to load. This is particularly valuable for applications that must work offline or in environments with restricted internet access. When a CDN asset fails to load, the fallback mechanism injects the corresponding local asset automatically.

```php
$config = [
    'preferCdn' => true,
    'cdnFallback' => true,
    'assetPathBase' => '/assets/vendor',
];
```

### 2.5 Caching Configuration

AssetFlow includes a sophisticated caching system that stores compiled HTML output to minimize processing overhead on subsequent requests. The cacheEnabled setting toggles this functionality, while cacheTtl controls how long cached content remains valid in seconds. The default TTL of 86400 provides a full day of caching for production deployments.

The cacheDriver setting specifies which cache backend to use. AssetFlow supports file-based caching for simple deployments, Redis for distributed systems, Memcached for high-performance caching, and dummy for testing or development environments where caching should be disabled without modifying code.

```php
public $cacheEnabled = true;
public $cacheTtl = 86400;        // 24 hours
public $cacheDriver = 'file';    // file, redis, memcached, dummy
public $cachePrefix = 'assetflow_';
```

### 2.6 Theme Configuration

The theme configuration array allows you to customize the appearance of your UI framework through CSS custom properties. Each adapter interprets theme variables differently, translating them into framework-specific CSS variables that override default styling. The theme configuration is passed to the adapter's getThemeVariables method, which generates the appropriate CSS.

```php
public $theme = [
    'primary' => '#6366f1',      // Main brand color
    'secondary' => '#8b5cf6',    // Secondary color
    'radius' => '0.5rem',        // Border radius
    'body-bg' => '#f8fafc',      // Background color
    'body-color' => '#1e293b',   // Text color
];
```

The library also includes preset theme configurations for common styling scenarios. You can apply presets by calling the setPreset method with the preset name, which merges the preset values with your base theme configuration.

```php
$assets = new AssetManager();
$assets->setPreset('dark');      // Dark mode theme
$assets->setPreset('corporate'); // Professional colors
$assets->setPreset('startup');   // Modern tech aesthetic
```

---

## 3. Usage

### 3.1 Basic Usage

Using AssetFlow in your CodeIgniter application involves three main steps: initializing the AssetManager, configuring the adapter and theme, and rendering the asset tags in your views. The library is designed to be intuitive while providing powerful customization options for advanced use cases.

Begin by creating an AssetManager instance in your controller. You can pass configuration options to customize the behavior, or rely on the configuration file for default settings. The library is instantiated as a standard PHP object without requiring service container registration.

```php
<?php

namespace App\Controllers;

use App\Libraries\AssetFlow\AssetManager;

class Welcome extends BaseController
{
    public function index()
    {
        $assets = new AssetManager([
            'default_adapter' => 'bootstrap5',
            'prefer_cdn' => true,
            'theme' => [
                'primary' => '#4f46e5',
                'secondary' => '#7c3aed',
            ],
        ]);

        return view('welcome_message', [
            'assets' => $assets,
        ]);
    }
}
```

In your view file, render the asset tags in the appropriate locations. The renderHead method generates all CSS links, meta tags, preconnect hints, and theme CSS variables. The renderScripts method generates JavaScript tags and initialization scripts. The renderBodyAttributes method returns HTML attributes for the body element that may be required by certain frameworks.

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?= $assets->renderHead() ?>
</head>
<body <?= $assets->renderBodyAttributes() ?>>
    <div class="container">
        <h1>Welcome to AssetFlow</h1>
        <p>This page uses the AssetFlow library for asset management.</p>
    </div>

    <?= $assets->renderScripts() ?>
</body>
</html>
```

### 3.2 Advanced Configuration

For applications with complex asset management requirements, AssetFlow provides methods for dynamic configuration at runtime. You can chain multiple configuration calls to build the desired asset setup before rendering output.

The setVersion method allows you to specify a particular version of the UI framework to use, overriding the adapter's default version. This is useful when you need to maintain compatibility with specific component versions or when upgrading framework versions gradually across a large application.

```php
$assets = new AssetManager();
$assets->setAdapter('bootstrap5')
       ->setVersion('5.3.0')
       ->setTheme([
           'primary' => '#6366f1',
           'radius' => '0.5rem',
       ]);
```

The addCss and addJs methods allow you to register additional CSS and JavaScript assets that are not part of the primary UI framework. This is useful for page-specific scripts, third-party plugins, or custom stylesheets that need to be included alongside the framework assets.

```php
$assets = new AssetManager();

// Add custom CSS
$assets->addCss('/css/custom-styles.css', ['media' => 'screen']);
$assets->addCss('/css/print-styles.css', ['media' => 'print']);

// Add custom JavaScript
$assets->addJs('/js/page-specific.js', ['defer' => true]);
$assets->addJs('https://cdn.example.com/tracker.js', ['async' => true]);
```

### 3.3 Adapter Switching

One of AssetFlow's key features is the ability to switch between UI frameworks without modifying your view files. This is particularly valuable for applications that need to support multiple themes, offer user-customizable interfaces, or gradually migrate between frameworks.

The setAdapter method accepts the adapter name as a string and automatically reconfigures all asset generation accordingly. The adapter change takes effect immediately, and cached asset output is invalidated to ensure the new adapter's assets are used.

```php
// Switch to Tailwind CSS
$assets->setAdapter('tailwind');

// Switch to Materialize
$assets->setAdapter('materialize');

// Switch to a creative adapter
$assets->setAdapter('cyberpunk');
```

For applications that need to support multiple adapters simultaneously, such as a main site using Bootstrap and an admin panel using Materialize, you can create multiple AssetManager instances with different configurations.

```php
// For public pages
$publicAssets = new AssetManager(['default_adapter' => 'bootstrap5']);

// For admin panel
$adminAssets = new AssetManager(['default_adapter' => 'materialize']);

// For special landing pages
$landingAssets = new AssetManager(['default_adapter' => 'tailwind']);
```

### 3.4 Theming Examples

Each adapter interprets theme variables differently based on its framework's CSS architecture. Understanding these differences helps you configure themes effectively across different adapters.

For Bootstrap 5, theme variables map to Bootstrap's CSS custom properties which use the --bs- prefix. Colors, spacing, and typography settings can be customized through these variables.

```php
$assets->setTheme([
    'primary' => '#6366f1',
    'secondary' => '#8b5cf6',
    'success' => '#22c55e',
    'danger' => '#ef4444',
    'warning' => '#f59e0b',
    'info' => '#0ea5e9',
    'body-bg' => '#f8fafc',
    'body-color' => '#1e293b',
    'radius' => '0.5rem',
]);
```

For Tailwind CSS, the adapter generates a tailwind.config object that extends the default theme. Colors and other design tokens are configured through this JavaScript configuration object that the Tailwind CDN processes at runtime.

```php
$assets->setTheme([
    'primary' => '#6366f1',
    'secondary' => '#8b5cf6',
]);
```

For creative adapters like RetroNES and CyberPunk, theme variables enable aesthetic customization that maintains the adapter's distinctive visual style. These adapters are particularly useful for specialized pages or applications where visual impact is paramount.

```php
// Retro NES theme
$assets->setAdapter('retrones');
$assets->setTheme([
    'primary' => '#fe4e00',      // NES orange
    'secondary' => '#ff0055',    // Hot pink
]);

// CyberPunk theme
$assets->setAdapter('cyberpunk');
$assets->setTheme([
    'preset' => 'synthwave',     // Predefined color scheme
    'neon-primary' => '#00ffff',
    'neon-secondary' => '#ff00ff',
]);
```

---

## 4. Adapter Reference

### 4.1 Bootstrap 5 Adapter

The Bootstrap 5 adapter provides comprehensive support for the most popular CSS framework. It includes the complete Bootstrap CSS framework and the JavaScript bundle that includes Popper for positioning floating components. The adapter supports all Bootstrap 5.x versions with automatic CSS variable generation for theming.

Version management for Bootstrap 5 is straightforward, with the adapter maintaining a mapping of CDN URLs for each supported version. The available versions include 5.3.2, 5.3.1, 5.3.0, 5.2.3, 5.2.0, 5.1.3, and 5.0.2. The default version is the latest stable release.

```php
$adapter = new \App\Libraries\AssetFlow\Adapters\Bootstrap5();
$adapter->setVersion('5.3.0');

$cssAssets = $adapter->registerCss(true, true);
// Returns: ['https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css']

$jsAssets = $adapter->registerJs(true, true);
// Returns: ['https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js']
```

The adapter generates an initialization script that automatically enables Bootstrap's JavaScript components for elements with data attributes. Tooltips, popovers, toasts, and modals are automatically initialized when the DOM is ready.

### 4.2 Tailwind CSS Adapter

The Tailwind CSS adapter uses the Tailwind Play CDN for development and can be configured to use locally compiled CSS for production deployments. The CDN approach provides immediate access to all Tailwind features without a build step, making it ideal for rapid prototyping and development.

Unlike other adapters, Tailwind's CDN script handles CSS through JavaScript at runtime rather than serving pre-built CSS files. The adapter's registerJs method returns the CDN script URL, and the theme configuration is passed as query parameters to the CDN script.

```php
$adapter = new \App\Libraries\AssetFlow\Adapters\Tailwind();
$adapter->setVersion('3.4.0')
        ->setTailwindConfig([
            'colors' => [
                'primary' => '#6366f1',
                'secondary' => '#8b5cf6',
            ],
        ]);

$jsAssets = $adapter->registerJs(true, true);
// Returns: ['https://cdn.tailwindcss.com']
```

The adapter supports adding plugins that extend Tailwind's functionality. Plugins are specified as an array of plugin class names or CDN URLs that the Tailwind CDN will load and process.

### 4.3 Bulma Adapter

Bulma is a modern CSS framework based on Flexbox that provides a clean, lightweight styling foundation. The Bulma adapter provides CSS asset management with support for version switching and theme customization through CSS custom properties.

Bulma does not require JavaScript for its components, so the registerJs method returns an empty array. However, the adapter provides an initialization script for common interactive patterns like dropdown toggles and navbar burgers.

```php
$adapter = new \App\Libraries\AssetFlow\Adapters\Bulma();
$adapter->setVersion('1.0.0');

$cssAssets = $adapter->registerCss(true, true);
// Returns: ['https://cdn.jsdelivr.net/npm/bulma@1.0.0/css/bulma.min.css']
```

The adapter also provides a getSassVariables method for generating Sass variable declarations that can be used to compile a custom Bulma build with modified default values.

### 4.4 Materialize Adapter

Materialize is a responsive front-end material design framework that provides components following Google's Material Design guidelines. The Materialize adapter manages both CSS and JavaScript assets, with the JavaScript bundle including all required dependencies.

The adapter includes comprehensive initialization scripts for all Materialize components including parallax, sliders, modals, sidenav, chips, datepickers, timepickers, form selects, scrollspy, and tap targets. The AutoInit method is called automatically to initialize all components with data attributes.

```php
$adapter = new \App\Libraries\AssetFlow\Adapters\Materialize();
$adapter->setVersion('1.0.0');

$cssAssets = $adapter->registerCss(true, true);
// Returns: ['https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css']

$jsAssets = $adapter->registerJs(true, true);
// Returns: ['https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js']
```

### 4.5 Creative Adapters

AssetFlow includes three creative adapters that provide distinctive visual aesthetics for specialized use cases. These adapters demonstrate the extensibility of the adapter pattern while providing practical solutions for specific design requirements.

The RetroNES adapter implements 8-bit NES-style UI components using the NES.css library. It includes automatic loading of the Press Start 2P Google Font and provides theme variables for customizing the retro color palette. The adapter also includes a scanline overlay effect and initialization scripts for dialog interactions.

The GlassUI adapter implements modern glassmorphism design with translucent backgrounds, blur effects, and gradient overlays. It includes JavaScript-powered gradient orb animations and hover parallax effects. The adapter supports multiple presets including frost, ice, dark, and neon.

The CyberPunk adapter implements a futuristic cyberpunk aesthetic with neon glows, glitch effects, and sci-fi visual elements. It includes scanline overlay effects, holographic hover interactions, glitch text animations, and typing effects. The adapter supports color presets including classic, matrix, synthwave, tokyo, and arctic.

---

## 5. API Reference

### 5.1 AssetManager Methods

The AssetManager class provides the primary interface for all library operations. Understanding these methods enables you to leverage the full functionality of the library.

The constructor accepts an optional configuration array that overrides default settings. Configuration options passed here take precedence over values defined in the AssetFlow configuration file.

```php
public function __construct(array $configuration = [])
```

The setAdapter method switches the current UI framework adapter. The adapter name must match a registered adapter, either built-in or custom-registered.

```php
public function setAdapter(string $name): self
```

The setVersion method specifies the framework version to use. The version string must be available in the adapter's version registry.

```php
public function setVersion(string $version): self
```

The setTheme method configures theme variables that are converted to framework-specific CSS custom properties.

```php
public function setTheme(array $theme): self
```

The addCss and addJs methods register additional assets that are included alongside framework assets.

```php
public function addCss(string $path, array $attributes = []): self
public function addJs(string $path, array $attributes = []): self
```

The renderHead method generates all CSS links, meta tags, preconnect hints, and theme CSS variables for the document head.

```php
public function renderHead(): string
```

The renderScripts method generates all JavaScript tags, CDN fallback scripts, and framework initialization scripts.

```php
public function renderScripts(): string
```

The renderBodyAttributes method returns HTML attribute string for the body element if the current adapter requires any.

```php
public function renderBodyAttributes(): string
```

The clearCache method invalidates all cached asset output, forcing regeneration on the next render call.

```php
public function clearCache(): self
```

### 5.2 Adapter Interface

All adapters implement the UiAdapterInterface, which defines the contract that adapters must fulfill. This interface ensures consistency across adapters and enables the AssetManager to work with any adapter interchangeably.

```php
interface UiAdapterInterface
{
    public function getName(): string;
    public function getVersion(): string;
    public function setVersion(string $version): self;
    public function getAvailableVersions(): array;
    public function registerCss(bool $minified, bool $cdn): array;
    public function registerJs(bool $minified, bool $cdn): array;
    public function getThemeVariables(array $themeConfig): string;
    public function getMetaTags(): array;
    public function getPreconnectUrls(): array;
    public function getBodyAttributes(): array;
    public function getCdnFallback(string $localPath, string $globalVar): string;
    public function getInitScript(): string;
}
```

### 5.3 Driver Classes

The Minifier class provides CSS and JavaScript minification functionality. It uses basic pattern-based minification that is suitable for most use cases without requiring external dependencies.

```php
$minifier = new \App\Libraries\AssetFlow\Drivers\Minifier([
    'css' => true,
    'js' => true,
]);

$minifiedCss = $minifier->minifyCss($rawCss);
$minifiedJs = $minifier->minifyJs($rawJs);
```

The Cacher class manages caching of compiled asset output. It provides methods for storing, retrieving, and invalidating cached content with support for multiple cache backends.

```php
$cacher = new \App\Libraries\AssetFlow\Drivers\Cacher([
    'enabled' => true,
    'ttl' => 86400,
]);

$cacher->set('cache_key', $htmlOutput);
$cachedOutput = $cacher->get('cache_key');
$cacher->delete('cache_key');
$cacher->invalidateAll();
```

---

## 6. Publishing Documentation

### 6.1 Documentation Structure

The AssetFlow documentation follows a standard documentation structure that enables users to quickly find information and understand library capabilities. The documentation is organized into several key sections that serve different user needs.

The Getting Started section provides quick onboarding for new users with installation instructions and basic usage examples. The Configuration section details all available configuration options with explanations of their effects. The Usage section provides comprehensive examples for common scenarios and advanced use cases. The Adapter Reference section documents each built-in adapter with its specific features and configuration options. The API Reference provides detailed documentation of all public methods and classes.

When publishing documentation, maintain this structure while adapting examples and explanations to your documentation platform's format. The markdown source files in the repository provide the authoritative documentation content that can be converted to various formats.

### 6.2 GitHub Pages Deployment

GitHub Pages is an ideal hosting solution for open source project documentation. It provides free hosting, automatic SSL, and integration with your GitHub repository for easy updates. AssetFlow documentation can be deployed to GitHub Pages using GitHub Actions for automated build and deployment.

Create a GitHub Actions workflow file at .github/workflows/docs.yml in your repository to automate documentation deployment. This workflow builds the documentation from source files and deploys it to the gh-pages branch whenever changes are pushed to the main branch.

```yaml
name: Deploy Documentation

on:
  push:
    branches: [main]
    paths:
      - 'docs/**'
      - '.github/workflows/docs.yml'

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup Python
        uses: actions/setup-python@v4
        with:
          python-version: '3.11'
      
      - name: Install dependencies
        run: |
          pip install mkdocs mkdocs-material
      
      - name: Build documentation
        run: mkdocs build --site-dir public
      
      - name: Deploy to GitHub Pages
        uses: peaceiris/actions-gh-pages@v3
        with:
          github_token: ${{ secrets.GITHUB_TOKEN }}
          publish_dir: ./public
```

Enable GitHub Pages in your repository settings by selecting the gh-pages branch as the source. After the first deployment, documentation updates will be automatically deployed when changes are pushed to the main branch.

### 6.3 Read the Docs Integration

Read the Docs is a documentation hosting platform that provides additional features beyond GitHub Pages including version support, search functionality, and automated builds from various documentation formats. The platform integrates with GitHub and automatically detects documentation updates.

To deploy AssetFlow documentation to Read the Docs, create a mkdocs.yml configuration file in your repository root that defines the documentation structure and theme settings.

```yaml
site_name: AssetFlow Documentation
site_description: CodeIgniter 4 UI Asset Management Library
site_author: Kazashim Kuzasuwat
repo_url: https://github.com/kazashim/assetflow
edit_uri: edit/main/docs/

theme:
  name: material
  palette:
    primary: indigo
    accent: blue
  features:
    - navigation.tabs
    - search.suggest

nav:
  - Home: index.md
  - Installation: installation.md
  - Configuration: configuration.md
  - Usage: usage.md
  - Adapters:
      - Bootstrap 5: adapters/bootstrap5.md
      - Tailwind CSS: adapters/tailwind.md
      - Bulma: adapters/bulma.md
      - Materialize: adapters/materialize.md
      - Creative Adapters: adapters/creative.md
  - API Reference: api.md
```

Connect your GitHub repository to Read the Docs by importing the project in the Read the Docs dashboard. The platform will automatically build documentation from the docs directory or the location specified in your configuration. Version support allows you to maintain documentation for multiple release versions simultaneously.

### 6.4 npm Package Documentation

If you choose to publish AssetFlow as an npm package or create a related JavaScript package, documentation can be hosted on npmjs.com alongside the package listing. Include a comprehensive README.md file that provides quick reference information and links to full documentation hosted elsewhere.

The npm package documentation should include installation instructions, basic usage examples, configuration options, and links to the full documentation site. This provides users with immediate information when viewing the package on npmjs.com while directing them to detailed documentation for advanced usage.

### 6.5 Local Documentation Development

For contributors and advanced users, the documentation can be developed locally using MkDocs with the Material theme. This provides a preview of documentation changes before deployment and enables testing of documentation features.

Install the required tools and preview the documentation locally by running the following commands in your terminal after ensuring you have Python and pip installed.

```bash
pip install mkdocs mkdocs-material
mkdocs serve
```

The mkdocs serve command starts a local web server that provides live reloading of documentation changes. Open your browser to http://localhost:8000 to view the documentation. Changes to markdown files are automatically reflected without requiring a server restart.

---

## 7. Contributing

### 7.1 Reporting Issues

When encountering problems with AssetFlow, first search the existing issues to see if the problem has already been reported. If not, create a new issue with a clear description of the problem, steps to reproduce, expected behavior, and actual behavior. Include relevant environment information such as PHP version, CodeIgniter version, and operating system.

For bug reports, provide a minimal code example that demonstrates the issue if possible. This helps maintainers understand and reproduce the problem quickly. For feature requests, explain the use case that motivates the request and how you envision the feature working.

### 7.2 Submitting Pull Requests

Contributions to AssetFlow are welcome through pull requests on GitHub. Before submitting a pull request, ensure your changes follow the existing code style and include appropriate tests. The library follows PSR-12 coding standards and CodeIgniter 4 conventions.

Fork the repository, create a feature branch for your changes, and submit the pull request when ready. Include a clear description of the changes and the problem they solve. Pull requests are reviewed by the maintainer and may require adjustments before being merged.

---

## 8. License

AssetFlow is open source software licensed under the MIT license. This license permits use, modification, distribution, and sublicense of the software for both commercial and non-commercial purposes. The license includes the standard MIT permission notice and disclaimer of warranty.

---

## 9. Support and Contact

For questions, suggestions, or inquiries about AssetFlow, please contact the author Kazashim Kuzasuwat at kazashimkuzasuwat@gmail.com. The author welcomes feedback on the library's design, documentation, and functionality, as well as contributions from the developer community.

Bug reports and feature requests should be submitted through the GitHub issues page to ensure they are tracked and addressed systematically. For general discussion and questions, the GitHub discussions feature provides a forum for community engagement.

---

**AssetFlow Documentation**

Author: Kazashim Kuzasuwat  
Email: kazashimkuzasuwat@gmail.com  
Repository: https://github.com/kazashim/assetflow

Documentation version: 1.0.0  
Last updated: January 2026
