# AssetFlow User Guide

This comprehensive guide provides everything you need to know to successfully install, configure, and use AssetFlow in your CodeIgniter 4 projects. Whether you are building a simple website or a complex web application, AssetFlow simplifies the management of UI framework assets while providing flexibility to adapt to different design requirements. The library has evolved beyond basic asset management to become a complete front-end optimization solution, incorporating modern web performance techniques such as asset bundling, cache busting, image optimization, critical CSS extraction, and content security policy management.

AssetFlow is a CodeIgniter 4 library designed to solve the common challenge of managing frontend UI frameworks in web applications. Instead of manually including CSS and JavaScript files for frameworks like Bootstrap, Tailwind, or Materialize, AssetFlow provides a unified interface that handles asset registration, CDN fallback, caching, and theming automatically. The library supports multiple UI frameworks through an adapter pattern, allowing you to switch between frameworks or support multiple frameworks in the same application with minimal code changes. The advanced features introduced in recent updates extend this capability to production-ready deployments, enabling developers to achieve excellent Core Web Vitals scores and meet modern web performance standards.

The library was created with developer experience in mind, providing sensible defaults while allowing extensive customization when needed. All built-in adapters follow a consistent interface, ensuring predictable behavior regardless of which framework you choose. The included creative adapters for special use cases like retro gaming interfaces, glassmorphism designs, and cyberpunk aesthetics demonstrate the library's extensibility and provide ready-to-use solutions for unique project requirements. The new ComponentBridge adapter enables seamless integration of Vue.js and React components within CodeIgniter views, bridging the gap between server-side and client-side rendering paradigms.

## Quick Start

### Installation

The fastest way to get started with AssetFlow is to install it through Composer in your CodeIgniter 4 project. Open your terminal, navigate to your project directory, and run the Composer command to add AssetFlow to your dependencies. If you have already published AssetFlow to Packagist with the assetflow/asset-flow package name, use the standard Composer require command. The package includes all core features and adapters, with optional dependencies for enhanced functionality available through additional configuration.

```bash
# Navigate to your CodeIgniter 4 project
cd /path/to/your/codeigniter/project

# Install AssetFlow via Composer
composer require assetflow/asset-flow
```

If you want to include the optional dependencies for enhanced minification and image optimization capabilities, install the package with its suggested dependencies. These additional packages provide access to advanced features that may require external libraries for optimal performance, including advanced JavaScript minification and comprehensive image processing options.

```bash
# Install with suggested dependencies for enhanced features
composer require assetflow/asset-flow --with-suggested-dependencies
```

If the package is not yet available on Packagist or you want to install the latest development version from GitHub, you can configure Composer to install directly from the repository. Add the repository to your composer.json and then require the package as shown in the following example. This approach is useful for testing unreleased features or contributing to the project development.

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

After running Composer install or update, verify that the AssetFlow files are present in your application's app/Libraries/AssetFlow directory. If the library is not automatically placed in the correct location, check your Composer autoload configuration and ensure your application uses the standard CodeIgniter 4 directory structure. Run composer dump-autoload if necessary to regenerate the autoloader cache.

### Basic Implementation

Once AssetFlow is installed, you can begin using it immediately in your controllers and views. The library requires minimal setup and provides sensible defaults that work out of the box for most use cases. The following example demonstrates the simplest possible implementation using the default configuration with Bootstrap 5 as the UI framework. This basic setup provides a complete working implementation that you can extend as needed.

In your controller, create an instance of the AssetManager class and pass it to your view. The library is autoloaded through Composer, so you do not need to manually include any files. The default configuration uses Bootstrap 5 with CDN resources and basic theming. You can customize any aspect of the configuration by passing an options array to the constructor or using the setter methods.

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

In your view file, render the asset tags in the appropriate locations within your HTML structure. The renderHead method generates all CSS links, meta tags, preconnect hints, and theme CSS variables for the document head. The renderScripts method generates JavaScript tags and framework initialization scripts. The renderSecurityHeaders method outputs configured security headers if enabled, and should be called before any other output. The renderBodyAttributes method returns any HTML attributes that should be applied to the body element for adapters that require them.

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?= $assets->renderSecurityHeaders() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $assets->renderHead() ?>
</head>
<body <?= $assets->renderBodyAttributes() ?>>
    <div class="container py-5">
        <h1 class="mb-4">Welcome to AssetFlow</h1>
        <p class="lead">This page uses AssetFlow for asset management.</p>
    </div>

    <?= $assets->renderScripts() ?>
</body>
</html>
```

Load your page in a browser and verify that the framework assets are loading correctly. Inspect the page source to confirm that CSS and JavaScript tags are being generated with the correct URLs. The AssetFlow library will output Bootstrap 5 CSS in the head and the JavaScript bundle at the end of the body by default. If you encounter any issues, check the browser console for loading errors and verify your configuration settings.

## Configuration

### Using the Configuration File

For projects that require specific settings, create or modify the AssetFlow configuration file in your application's app/Config directory. The configuration file provides a central location for all library settings and is the recommended approach for customizing AssetFlow behavior across your application. The configuration uses CodeIgniter's BaseConfig class, which provides type validation and automatic environment variable support.

If the configuration file was not created during installation, create a new file named AssetFlow.php in your app/Config directory. Copy the following template and adjust the settings to match your project requirements. The configuration is organized into logical sections covering core settings, adapter configuration, caching behavior, and advanced feature options.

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

For situations where you need to override configuration settings at runtime, pass configuration options directly to the AssetManager constructor or use the available setter methods. Runtime configuration is useful for page-specific adjustments or when different sections of your application require different asset settings. Constructor configuration takes precedence over file-based configuration, allowing you to override defaults on a per-instance basis.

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

Many applications use different configurations for development and production environments. You can implement environment-based configuration by checking environment variables or using CodeIgniter's environment detection feature. This approach ensures optimal settings for each deployment context without modifying code between environments. Development mode prioritizes debugging capabilities, while production mode enables all performance optimizations.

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

AssetFlow includes eight adapters for popular and creative UI frameworks, plus the ComponentBridge adapter for JavaScript framework integration. Each adapter provides a consistent interface while implementing framework-specific asset registration and theming. Understanding the available adapters helps you choose the right framework for your project and leverage adapter-specific features effectively.

The Bootstrap 5 adapter is the default and provides comprehensive support for the most popular CSS framework. It includes the complete Bootstrap CSS and JavaScript bundle with Popper for positioning floating components. The adapter supports all Bootstrap 5.x versions and generates CSS variables for theming. Version management is straightforward, with the adapter maintaining a mapping of CDN URLs for each supported version.

The Tailwind CSS adapter uses the Tailwind Play CDN for rapid development and prototyping. This adapter differs from others because Tailwind's CDN handles CSS through JavaScript rather than serving pre-built CSS files. The adapter supports custom configuration and plugins through the CDN URL parameters, enabling rapid prototyping without a build step.

The Bulma adapter provides lightweight Flexbox-based styling without JavaScript requirements. It includes CSS custom property mappings for theming and initialization scripts for common interactive patterns like dropdowns and mobile menu toggles. Bulma's clean design makes it an excellent choice for projects that need a lightweight styling foundation.

The Materialize adapter implements Google's Material Design specifications with a comprehensive component library. It includes JavaScript for all components including modals, sliders, datepickers, and form elements. The adapter provides automatic initialization of all components with data attributes, simplifying component integration.

The ComponentBridge adapter enables integration of Vue.js and React components within CodeIgniter views. This advanced adapter bridges server-side PHP rendering with client-side JavaScript frameworks, enabling hybrid rendering strategies that combine SEO benefits with rich interactivity. The adapter handles component registration, prop passing, and hydration configuration.

The RetroNES adapter implements 8-bit NES-style UI components for projects requiring nostalgic or gaming-inspired aesthetics. It includes the Press Start 2P pixel font and scanline overlay effects. This adapter is particularly useful for retro gaming websites, pixel art projects, or playful interface designs that embrace a nostalgic aesthetic.

The GlassUI adapter implements modern glassmorphism design with translucent backgrounds, blur effects, and gradient overlays. It includes JavaScript-powered gradient orb animations and hover parallax effects. The adapter supports multiple presets for different glass styling variations, making it easy to achieve the popular glassmorphism look.

The CyberPunk adapter implements a futuristic cyberpunk aesthetic with neon glows, glitch effects, and sci-fi visual elements. It includes scanline overlays, holographic hover interactions, and typing effects. The adapter supports color presets for different cyberpunk color schemes, providing a distinctive visual style for projects embracing futuristic aesthetics.

### Switching Between Adapters

Changing the UI framework in your application requires only a single configuration change when using AssetFlow. The adapter pattern abstracts framework-specific details, allowing you to switch between adapters without modifying your view templates or application logic. This flexibility enables rapid prototyping with different frameworks and easy migration between frameworks as project requirements evolve.

```php
// Use Bootstrap 5
$assets->setAdapter('bootstrap5');

// Switch to Tailwind CSS
$assets->setAdapter('tailwind');

// Switch to Materialize
$assets->setAdapter('materialize');

// Use a creative adapter
$assets->setAdapter('cyberpunk');

// Use ComponentBridge for Vue/React
$assets->setAdapter('componentbridge');
```

For applications that need to use multiple frameworks simultaneously, create separate AssetManager instances for each framework. This approach allows different pages or sections of your application to use different UI frameworks as needed, such as an admin panel using Materialize and a public site using Bootstrap.

```php
// Asset manager for public pages
$publicAssets = new AssetManager(['default_adapter' => 'bootstrap5']);

// Asset manager for admin panel
$adminAssets = new AssetManager(['default_adapter' => 'materialize']);

// Asset manager for marketing pages
$marketingAssets = new AssetManager(['default_adapter' => 'tailwind']);
```

### Adapter Version Management

Each adapter supports multiple framework versions, allowing you to maintain compatibility with specific component versions or gradually upgrade frameworks across your application. Use the setVersion method to specify which version to use. The adapter validates the version against its available versions and falls back to the default if an invalid version is specified.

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

AssetFlow's theming system converts configuration values into framework-specific CSS custom properties. Each adapter interprets theme variables according to its framework's CSS architecture, ensuring that theme values are applied correctly regardless of which framework you use. This abstraction simplifies theme management while maintaining framework-specific compatibility. The theming system enables runtime theme changes without requiring style recompilation or asset regeneration.

The theme configuration accepts a simple key-value array where keys correspond to theme properties like colors, spacing, and typography. The adapter translates these keys into the appropriate CSS variables for its framework. Common theme keys include primary and secondary for brand colors, radius for border-radius values, and body-bg and body-color for page background and text colors.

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

Each framework uses different CSS variable naming conventions, and the corresponding AssetFlow adapter translates theme keys accordingly. Understanding these mappings helps you configure themes effectively across different adapters. The adapter handles the translation, so you use consistent keys regardless of the underlying framework.

For Bootstrap 5, theme keys map to Bootstrap's CSS custom properties which use the --bs- prefix. The adapter translates primary to --bs-primary, secondary to --bs-secondary, and so on. Bootstrap-specific keys like radius map to --bs-border-radius. The adapter generates a complete set of CSS variables that Bootstrap's components automatically use.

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

For Tailwind CSS, the adapter generates a tailwind.config JavaScript object that extends the default theme. Colors and other design tokens are configured through this configuration object that the Tailwind CDN processes at runtime. The theme keys map to Tailwind's color palette extensions, enabling custom colors throughout your Tailwind-styled content.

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

Several adapters include preset theme configurations that provide cohesive color schemes for common design requirements. Presets simplify theme configuration by providing pre-defined values that work well together. You can use presets as a starting point and override individual values as needed for your specific requirements.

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

Beyond the framework assets managed by adapters, you can register custom CSS files that should be included on your pages. This is useful for project-specific stylesheets, third-party component libraries, or page-specific styling. Custom assets are included alongside framework assets and can be configured with additional HTML attributes as needed.

```php
$assets = new AssetManager();

// Add custom stylesheet with attributes
$assets->addCss('/css/custom-styles.css');
$assets->addCss('/css/print-styles.css', ['media' => 'print']);

// Add third-party library
$assets->addCss('https://cdn.example.com/libs/highlight.css');

// Add with media query
$assets->addCss('/css/mobile.css', [
    'media' => 'screen and (max-width: 768px)',
]);
```

### Including Additional JavaScript

Custom JavaScript files can be registered similarly to CSS files. You can specify additional attributes like defer, async, or custom data attributes for advanced loading configurations. The order of registered JavaScript files is preserved in the output, allowing you to manage dependencies correctly.

```php
$assets = new AssetManager();

// Add custom scripts
$assets->addJs('/js/main.js');
$assets->addJs('/js/analytics.js', ['defer' => true]);

// Add third-party scripts
$assets->addJs('https://cdn.example.com/tracker.js', ['async' => true]);

// Add with custom attributes
$assets->addJs('/js/analytics.js', [
    'defer' => true,
    'data-domain' => 'example.com',
]);
```

### Conditional Asset Loading

For applications that require different assets on different pages, consider creating separate AssetManager instances or configuring assets conditionally based on the current route. This approach keeps asset loading efficient by including only necessary resources and avoiding loading unused framework components or page-specific assets across the entire site.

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

## Asset Bundling

Asset bundling combines multiple CSS and JavaScript files into single optimized bundles, reducing HTTP requests and improving page load times. The bundling system groups related assets together and generates bundled files that can be served efficiently. Bundling is particularly beneficial in production environments where multiple requests for small files can add significant latency due to network overhead and connection establishment time.

### Configuring Bundles

Define bundles to group related assets together, then register them for inclusion in the output. Bundle definitions specify which files should be combined, and the bundling system handles concatenation and optimization. Bundle names are used to reference the bundle throughout your application, making it easy to load different bundles for different pages.

```php
$assets = new AssetManager([
    'bundleAssets' => true,
]);

// Define CSS bundles
$assets->defineBundle('css', 'framework', [
    '/css/reset.css',
    '/css/base.css',
    '/css/components.css',
]);

$assets->defineBundle('css', 'app', [
    '/css/main.css',
    '/css/layout.css',
    '/css/pages.css',
]);

// Define JavaScript bundles
$assets->defineBundle('js', 'vendor', [
    '/js/vendor/jquery.js',
    '/js/vendor/lodash.js',
]);

$assets->defineBundle('js', 'app', [
    '/js/app/main.js',
    '/js/app/components.js',
    '/js/app/utils.js',
]);
```

### Loading Bundles

Register bundles for rendering when you need them in your views. You can register multiple bundles, and they will be rendered in the order they were registered. This allows you to load framework bundles, vendor bundles, and page-specific bundles as needed for each section of your application.

```php
// Register bundles for rendering
$assets->registerBundle('css', 'framework');
$assets->registerBundle('css', 'app');
$assets->registerBundle('js', 'vendor');
$assets->registerBundle('js', 'app');

// Bundles are rendered with other assets
echo $assets->renderHead();   // Includes bundled CSS
echo $assets->renderScripts(); // Includes bundled JS
```

### Production Bundle Building

In production environments, bundle files are generated and cached for efficient delivery. The bundling system automatically minifies bundle contents and generates source maps for debugging. Configure your web server to serve bundle files with appropriate cache headers for optimal performance.

```php
// Production configuration with bundling
$assets = new AssetManager([
    'environment' => 'production',
    'bundleAssets' => true,
    'minifyCss' => true,
    'minifyJs' => true,
    'cacheBusting' => true,
]);

// Build all defined bundles
$bundles = ['framework', 'app'];
foreach ($bundles as $bundle) {
    $assets->buildBundle('css', $bundle);
    $assets->buildBundle('js', $bundle);
}
```

## Cache Busting

Cache busting ensures that browsers download updated assets when content changes, preventing users from seeing stale cached versions of your files. AssetFlow supports multiple cache busting strategies including content hash-based naming, query string versioning, and filename-based versioning. Each strategy has different trade-offs in terms of compatibility, simplicity, and effectiveness with CDNs and proxy caches.

### Content Hash Strategy

The content hash strategy appends a hash of the file contents to the filename, automatically invalidating the cache when files change. This is the most effective cache busting strategy because the hash changes only when the file content actually changes, allowing browsers to keep cached files indefinitely when they remain unchanged.

```php
$assets = new AssetManager([
    'cacheBusting' => true,
    'cacheBustingStrategy' => 'content_hash',
]);

// Get cache-busted URL for an asset
$cssUrl = $assets->getCacheBustedUrl('/css/main.css');
// Returns: /css/main.a1b2c3d4.css
```

### Query String Strategy

The query string strategy adds a version parameter to the URL, which is simpler to implement but less effective with some CDN configurations. Some CDNs and proxies ignore query strings for caching purposes, which can reduce the effectiveness of this strategy.

```php
$assets = new AssetManager([
    'cacheBusting' => true,
    'cacheBustingStrategy' => 'query_string',
]);

// Get cache-busted URL for an asset
$cssUrl = $assets->getCacheBustedUrl('/css/main.css');
// Returns: /css/main.css?v=a1b2c3d4
```

### Filename Strategy

The filename strategy embeds the version or hash directly in the filename, requiring file renaming but providing maximum compatibility with all caching infrastructure. This approach requires build tooling or server configuration to handle the renamed files, but works reliably with all CDN configurations.

```php
$assets = new AssetManager([
    'cacheBusting' => true,
    'cacheBustingStrategy' => 'filename',
]);

// Get cache-busted URL for an asset
$cssUrl = $assets->getCacheBustedUrl('/css/main.css');
// Returns: /css/main-v1.0.0.css
```

## Image Optimization

AssetFlow includes comprehensive image optimization features that automatically convert images to WebP format, generate responsive image sets, and implement lazy loading. These optimizations significantly reduce page weight and improve load times, particularly on mobile devices with slower connections. The image optimization system integrates seamlessly with the asset management workflow, allowing you to process images through the same configuration and rendering methods used for CSS and JavaScript.

### Configuration

Configure image optimization globally through the AssetManager configuration or per-instance using the configureImageOptimization method. The configuration controls which optimizations are applied, the quality settings for format conversion, and the responsive breakpoints for generating multiple image sizes.

```php
$assets = new AssetManager([
    'imageOptimization' => true,
]);

// Configure image optimization
$assets->configureImageOptimization([
    'convert_to_webp' => true,           // Convert to WebP format
    'webp_quality' => 85,                // WebP quality (0-100)
    'lazy_loading' => true,              // Add loading="lazy" attribute
    'responsive_breakpoints' => [480, 768, 1024, 1280, 1920],
    'default_width' => null,             // Default max width
    'default_height' => null,            // Default max height
    'fit_mode' => 'cover',               // cover, contain, fill, inside, outside
    'output_directory' => 'public/assets/optimized',
]);
```

### Rendering Optimized Images

The renderImage method generates optimized HTML with appropriate srcset attributes for responsive images, lazy loading attributes, and automatic WebP fallbacks. The output includes multiple image sources at different breakpoints, allowing browsers to download the most appropriate size for the current viewport.

```php
// Render an optimized image
echo $assets->renderImage('/images/hero.jpg', [
    'alt' => 'Hero image',
    'class' => 'img-fluid',
    'width' => 1200,
    'height' => 600,
]);
```

The generated HTML includes a picture element with WebP and original format sources, along with srcset attributes for responsive sizing. Browser support detection ensures that WebP images are served only to browsers that support the format, with automatic fallback to the original format for older browsers.

### Responsive Images

For images that need to display at different sizes on different devices, configure responsive breakpoints and use the sizes attribute to inform browsers about the intended display size. The optimization system generates multiple image variants at each breakpoint, and browsers select the most appropriate size based on the viewport and display size.

```php
// Advanced image rendering with responsive sizes
echo $assets->renderImage('/images/product.jpg', [
    'alt' => 'Product image',
    'sizes' => '(max-width: 480px) 100vw, (max-width: 768px) 50vw, 33vw',
    'class' => 'product-image',
    'loading' => 'lazy',
    'decoding' => 'async',
    'figure' => true,
    'figcaption' => 'Product description',
]);
```

### Image Processing API

For images within content areas or those added through other means, use the optimizeImage helper to process individual images. This method returns an array containing paths to the optimized images and srcset strings for responsive rendering.

```php
// Optimize an image and get the results
$result = $assets->optimizeImage('/uploads/photo.jpg', [
    'max_width' => 800,
    'max_height' => 600,
    'quality' => 80,
]);

// Returns an array with original, webp, and responsive versions
$webpPath = $result['webp'];
$srcset = $result['srcset'];
$avifPath = $result['avif'] ?? null; // AVIF if enabled
```

## Critical CSS

Critical CSS extraction identifies and inlines the styles needed to render above-the-fold content, improving first contentful paint metrics and perceived page load speed. The critical CSS loader analyzes your CSS and extracts the rules that apply to elements visible in the initial viewport, inlining them directly in the HTML head while deferring the remaining styles. This technique is particularly effective for improving Core Web Vitals scores and has been shown to significantly improve user experience metrics.

### Configuration

Configure critical CSS extraction to control which styles are inlined and how they are extracted. The configuration affects the size of inlined CSS and the accuracy of the extraction. Balance inline size against extraction accuracy based on your performance goals.

```php
$assets = new AssetManager([
    'criticalCssEnabled' => true,
]);

// Configure critical CSS extraction
$assets->configureCriticalCss([
    'inline_limit' => 10240, // 10KB inline limit
    'extract_above_fold' => true,
    'strategy' => 'size',    // size, viewport, or hybrid
    'output_path' => 'public/assets/critical',
]);
```

### Extraction Strategies

The critical CSS system supports multiple extraction strategies depending on your requirements. The size-based strategy extracts CSS rules based on file size thresholds, providing predictable output size but potentially including rules for below-fold content. The viewport-based strategy extracts only rules that match elements in the visible viewport, producing the smallest critical CSS but potentially missing some above-fold styles. The hybrid strategy combines both approaches for optimal results.

```php
// Use viewport-based extraction for most aggressive optimization
$assets->configureCriticalCss([
    'strategy' => 'viewport',
    'viewport_width' => 1280,
    'viewport_height' => 800,
]);
```

### Generating Critical CSS

In production environments, pre-generate critical CSS for your pages to avoid the processing overhead on each request. The generateCriticalCss method analyzes the CSS and HTML to extract the critical rules, storing them for future use.

```php
// Generate critical CSS cache for production
if ($assets->isProduction()) {
    $criticalCss = $assets->generateCriticalCss(
        '/css/main.css',
        '/path/to/page.html'
    );
    
    // Store for later use
    $assets->cacheCriticalCss($criticalCss, 'homepage');
}
```

### Rendering with Critical CSS

When critical CSS is enabled and available, the renderHead method automatically includes the critical CSS inline in the head and defers the remaining styles using the media="print" onload technique. This ensures that critical styles load immediately while non-critical styles load without blocking page rendering.

```php
// Render head with critical CSS inlined
echo $assets->renderHead();
// Outputs:
// <style>/* Critical CSS inlined */</style>
// <link rel="stylesheet" href="/css/main.css" media="print" onload="this.media='all'">
```

## Security Headers

AssetFlow includes a security headers driver that generates and manages content security policy (CSP) headers, HTTP strict transport security (HSTS), and other security-related response headers. These headers protect your application against common web vulnerabilities including cross-site scripting (XSS), clickjacking, and MIME type sniffing. The security headers system integrates with the existing header rendering pipeline, making it easy to add comprehensive security headers to your application.

### Configuration

Configure security headers to define which directives are enabled and what values are used. The configuration supports all standard CSP directives, HSTS settings, and common security headers. Adjust the configuration based on your application's specific requirements and the third-party services you use.

```php
$assets = new AssetManager([
    'securityHeadersEnabled' => true,
]);

// Configure security headers
$assets->configureSecurityHeaders([
    'csp_enabled' => true,
    'csp_report_only' => false,
    'csp_directives' => [
        'default-src' => ["'self'"],
        'script-src' => ["'self'", "'unsafe-inline'", 'https://cdn.example.com'],
        'style-src' => ["'self'", "'unsafe-inline'"],
        'img-src' => ["'self'", 'data:', 'blob:'],
        'font-src' => ["'self'", 'fonts.googleapis.com', 'fonts.gstatic.com'],
        'connect-src' => ["'self'", 'https://api.example.com'],
    ],
    'generate_nonce' => true,
    'hsts_enabled' => true,
    'hsts_max_age' => 31536000,
    'x_frame_options' => 'SAMEORIGIN',
    'x_content_type_options' => 'nosniff',
    'referrer_policy' => 'strict-origin-when-cross-origin',
]);
```

### Content Security Policy

The CSP system generates comprehensive content security policy headers that control which resources can be loaded and executed. The directives specify allowed sources for different resource types, preventing unauthorized code execution and data injection attacks. Configure each directive based on your application's actual resource requirements.

```php
// Detailed CSP configuration
$assets->configureSecurityHeaders([
    'csp_enabled' => true,
    'csp_directives' => [
        'default-src' => ["'self'"],                    // Default: same origin only
        'script-src' => [
            "'self'",
            "'nonce-{nonce}'",                         // Nonce-based allowlist
            'https://www.google-analytics.com',        // Analytics
        ],
        'style-src' => [
            "'self'",
            "'unsafe-inline'",                         // Required for many frameworks
            'https://fonts.googleapis.com',
        ],
        'img-src' => [
            "'self'",
            'data:',                                   // Inline images
            'blob:',                                   // Blob URLs
        ],
        'font-src' => [
            "'self'",
            'https://fonts.gstatic.com',
        ],
        'connect-src' => [
            "'self'",
            'https://api.example.com',
        ],
        'frame-ancestors' => ["'none'"],               // Prevent embedding
    ],
]);
```

### Nonce-Based CSP

The CSP system supports nonce-based script and style whitelisting, which provides stronger security than allowing inline scripts unconditionally. When nonce generation is enabled, AssetFlow generates a unique nonce for each request and includes it in both the CSP header and the inline script/style tags. This approach allows legitimate inline scripts to execute while blocking unauthorized inline scripts injected by attackers.

```php
// Enable nonce-based CSP
$assets->configureSecurityHeaders([
    'generate_nonce' => true,
    'csp_directives' => [
        'script-src' => ["'self'", "'nonce-{{nonce}}'"],
        'style-src' => ["'self'", "'nonce-{{nonce}}'"],
    ],
]);

// Generate headers with nonce
$headers = $assets->renderSecurityHeaders();

// Use nonce in inline scripts
echo "<script nonce=\"{$assets->getCurrentNonce()}\">\n";
echo "  // This script is allowed by CSP\n";
echo "  console.log('Security check passed');\n";
echo "</script>";
```

### HSTS and Other Headers

HTTP Strict Transport Security (HSTS) instructs browsers to only access your site over HTTPS, preventing downgrade attacks and cookie hijacking. Configure HSTS with an appropriate max-age value for your security requirements. The x-frame-options header prevents your site from being embedded in iframes, protecting against clickjacking attacks.

```php
// Configure HSTS and other headers
$assets->configureSecurityHeaders([
    'hsts_enabled' => true,
    'hsts_max_age' => 31536000,           // 1 year
    'hsts_include_subdomains' => true,
    'hsts_preload' => true,               // Enable HSTS preload
    
    'x_frame_options' => 'SAMEORIGIN',    // Allow same-origin framing
    'x_content_type_options' => 'nosniff', // Prevent MIME sniffing
    'referrer_policy' => 'strict-origin-when-cross-origin',
    'permissions_policy' => [
        'camera' => ["'none'"],
        'microphone' => ["'none'"],
        'geolocation' => ["'self'"],
    ],
]);
```

### Rendering Security Headers

Security headers should be rendered before any other output to ensure they are sent in the HTTP response. Call renderSecurityHeaders at the very beginning of your document head, before any HTML is output. The method returns a string containing all configured security headers separated by newline characters.

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <?= $assets->renderSecurityHeaders() ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $assets->renderHead() ?>
</head>
```

## Component Bridge

The ComponentBridge adapter enables seamless integration of Vue.js and React components within CodeIgniter views. This bridge allows you to render server-side initial states for client-side components, improving SEO and perceived load performance. The adapter handles component registration, prop passing, and hydration configuration through a clean PHP interface.

### Vue.js Integration

Configure the ComponentBridge adapter for Vue.js integration. The adapter manages Vue component registration, prop serialization, and hydration configuration. Vue 2 and Vue 3 are both supported through the framework configuration.

```php
// Initialize with ComponentBridge adapter
$assets = new AssetManager();
$assets->setAdapter('componentbridge');

// Configure Vue.js components
$assets->configureComponents([
    'framework' => 'vue',
    'root_id' => 'app',
    'components' => [
        'Header' => '/js/components/Header.vue',
        'Footer' => '/js/components/Footer.vue',
        'UserCard' => '/js/components/UserCard.vue',
    ],
    'hydration' => true,
    'ssr' => true,
    'version' => '3.4.0',
]);
```

### Registering Components

Register components with their props to make them available for rendering. Props are serialized as JSON and passed to the component during initialization. Complex prop types like arrays and objects are fully supported.

```php
// Register a component with props
$assets->registerComponent('UserCard', [
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'avatar' => '/images/avatar.jpg',
    'role' => 'admin',
    'tags' => ['developer', 'designer'],  // Array props
    'settings' => [                        // Object props
        'notifications' => true,
        'theme' => 'dark',
    ],
]);
```

### Rendering Components

Render component containers in your views. The adapter generates the appropriate HTML structure and JavaScript initialization code for the selected framework. The component will be hydrated on the client side, becoming interactive after the initial server-rendered output loads.

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <?= $assets->renderHead() ?>
</head>
<body>
    <div id="app">
        <?= $assets->renderComponent('Header') ?>
        
        <main class="container">
            <?= $assets->renderComponent('UserCard', [
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
            ]) ?>
        </main>
        
        <?= $assets->renderComponent('Footer') ?>
    </div>
    
    <?= $assets->renderScripts() ?>
</body>
</html>
```

### React Integration

For React integration, configure the framework setting accordingly. The adapter generates compatible initialization code and manages the React component lifecycle. Props are serialized as JSON and passed to the React component during initialization.

```php
// Configure React components
$assets->configureComponents([
    'framework' => 'react',
    'root_id' => 'react-app',
    'components' => [
        'Dashboard' => '/js/react/Dashboard.jsx',
        'DataChart' => '/js/react/DataChart.jsx',
    ],
    'hydration' => true,
    'babel_standalone' => true,
    'version' => '18.2.0',
]);
```

React components require a different initialization approach than Vue. The adapter generates the appropriate React.createRoot initialization code and handles component mounting. The babel_standalone option enables in-browser JSX transformation for development purposes.

## Caching and Performance

### Understanding Cache Behavior

AssetFlow includes a caching system that stores compiled HTML output to minimize processing overhead on subsequent requests. When caching is enabled, the library generates asset tags once and stores the result in the configured cache backend. Subsequent requests retrieve the cached output without regenerating it, significantly reducing processing time for high-traffic pages.

The cache system is particularly beneficial in production environments where the same asset configuration is used across many requests. Cached output is automatically invalidated when configuration changes or when new versions are released, ensuring users always receive current asset information. You can also manually clear the cache when deploying updates.

```php
$config = [
    'cacheEnabled' => true,
    'cacheTtl' => 86400,      // 24 hours
    'cacheDriver' => 'file',  // file, redis, memcached
];

$assets = new AssetManager($config);
```

### Cache Management

You can clear the cache manually when needed, such as after deploying changes or when troubleshooting asset loading issues. The clearCache method invalidates all cached asset output, forcing regeneration on the next request. This is essential after making configuration changes or deploying new assets.

```php
$assets = new AssetManager();

// Clear all cached assets
$assets->clearCache();

// Check cache statistics
$stats = $assets->getCacheStats();
// Returns: ['hits' => 100, 'misses' => 5, 'hit_rate' => '95.2%']
```

### Performance Recommendations

For optimal performance in production environments, enable all performance-related settings. Minification reduces file sizes for faster downloads, caching reduces server processing, and CDN usage improves global availability and reduces latency. Asset bundling reduces HTTP requests, while cache busting ensures users receive updated assets when changes are deployed.

```php
$productionConfig = [
    'environment' => 'production',
    'prefer_cdn' => true,
    'cdnFallback' => true,
    'cacheEnabled' => true,
    'cacheTtl' => 86400,
    'minifyCss' => true,
    'minifyJs' => true,
    'bundleAssets' => true,
    'cacheBusting' => true,
    'imageOptimization' => true,
    'criticalCssEnabled' => true,
    'securityHeadersEnabled' => true,
];
```

## CDN and Fallback

### CDN Configuration

AssetFlow can use CDN resources for framework assets instead of local files, which provides several benefits including better caching, improved global availability, and reduced server load. CDN usage is recommended for production environments, especially for applications serving users across multiple geographic regions.

```php
$config = [
    'preferCdn' => true,     // Use CDN URLs
    'cdnFallback' => true,   // Fall back to local if CDN fails
];

$assets = new AssetManager($config);
```

### Local Asset Fallback

When CDN fallback is enabled, AssetFlow automatically loads local assets if CDN resources fail to load. This ensures your application remains functional even when CDN services are unavailable or when users have restricted internet access. To use local assets, download the framework files to your public/assets/vendor directory using the structure expected by AssetFlow.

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

For applications with multiple pages using the same UI framework, create the AssetManager in a base controller and pass it to all views. This ensures consistent asset loading across your application while allowing page-specific customization. The base controller approach centralizes asset configuration and reduces duplication.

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

Some applications require different UI frameworks for different sections. For example, an admin panel might use Materialize while the public site uses Bootstrap. Create separate AssetManager instances for each section, allowing each to use its optimal framework configuration.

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

Applications that allow users to choose their preferred theme can use AssetFlow to dynamically switch between adapters or color schemes based on user settings. This enables personalized experiences while maintaining a consistent underlying architecture.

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

### Single Page Application with Server-Side Rendering

For applications that combine CodeIgniter with a JavaScript framework, use the ComponentBridge adapter to render initial component states on the server while hydrating on the client. This approach provides SEO benefits and faster initial page loads.

```php
class SpaController extends BaseController
{
    public function dashboard()
    {
        $assets = new AssetManager();
        $assets->setAdapter('componentbridge');
        
        $assets->configureComponents([
            'framework' => 'vue',
            'root_id' => 'app',
            'components' => [
                'Dashboard' => '/js/components/Dashboard.vue',
            ],
            'hydration' => true,
            'ssr' => true,
        ]);

        // Load data for the component
        $dashboardData = $this->getDashboardData();
        $assets->registerComponent('Dashboard', $dashboardData);

        return view('spa/dashboard', [
            'assets' => $assets,
        ]);
    }

    private function getDashboardData()
    {
        return [
            'user' => auth()->user()->toArray(),
            'stats' => model('StatsModel')->getDashboardStats(),
            'recentActivity' => model('ActivityModel')->getRecent(),
        ];
    }
}
```

### E-commerce Site with Performance Optimization

E-commerce sites benefit significantly from performance optimizations. Use asset bundling to reduce requests, image optimization for product photos, and critical CSS for faster initial renders.

```php
class ProductController extends BaseController
{
    public function view($id)
    {
        $assets = new AssetManager([
            'environment' => 'production',
            'bundleAssets' => true,
            'imageOptimization' => true,
            'criticalCssEnabled' => true,
        ]);

        $assets->setAdapter('bootstrap5');
        $assets->configureImageOptimization([
            'convert_to_webp' => true,
            'lazy_loading' => true,
            'responsive_breakpoints' => [480, 768, 1024, 1280],
        ]);

        $product = model('ProductModel')->find($id);

        return view('products/view', [
            'assets' => $assets,
            'product' => $product,
        ]);
    }
}
```

## Troubleshooting

### Assets Not Loading

If framework assets are not loading correctly, first verify that your configuration is correct and that the adapter name matches a registered adapter. Check that CDN URLs are accessible from your environment if using CDN mode. Enable detailed logging to see what URLs are being generated.

```php
// Debug adapter configuration
$assets = new AssetManager();
echo 'Adapter: ' . $assets->getAdapterName();
echo 'Version: ' . $assets->getAdapter()->getVersion();
echo 'CDN Mode: ' . ($assets->preferCdn() ? 'Yes' : 'No');
```

### Caching Issues

If changes to your configuration or theme are not reflected in the output, the cache may be serving stale content. Clear the cache using the clearCache method and verify that cacheEnabled is set correctly. Also check that the cache TTL has not expired for the cached content.

```php
$assets = new AssetManager();

// Clear cache and regenerate
$assets->clearCache();
echo $assets->renderHead();
```

### Image Optimization Problems

If images are not being optimized correctly, verify that the GD extension or ImageMagick is installed on your server. Check that the output directory is writable. Review the server error logs for specific error messages from the image optimization process.

```php
// Check image optimizer status
$optimizer = $assets->getImageOptimizer();
echo 'GD Available: ' . (extension_loaded('gd') ? 'Yes' : 'No');
echo 'Output Dir Writable: ' . (is_writable('public/assets/optimized') ? 'Yes' : 'No');
```

### Security Header Issues

If security headers are not being applied correctly, ensure that renderSecurityHeaders is called before any HTML output. Check that your web server is not overriding headers with its own configuration. Verify that the CSP directives are valid and do not contain syntax errors.

```php
// Verify security headers are being generated
$headers = $assets->renderSecurityHeaders();
echo "Headers generated:\n";
echo $headers;

// Check individual header values
echo "CSP: " . $assets->getSecurityHeader('content-security-policy') . "\n";
echo "HSTS: " . $assets->getSecurityHeader('strict-transport-security') . "\n";
```

### ComponentBridge Errors

If Vue or React components are not rendering correctly, verify that the framework is properly loaded and that component paths are correct. Check the browser console for JavaScript errors. Ensure that prop data is serializable as JSON.

```php
// Debug component configuration
$assets->setAdapter('componentbridge');
$config = $assets->getComponentConfig();
echo 'Framework: ' . $config['framework'] . "\n";
echo 'Root ID: ' . $config['root_id'] . "\n";
echo 'Components: ' . count($config['components']) . "\n";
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

This guide provides comprehensive instructions for installing, configuring, and using the AssetFlow library in CodeIgniter 4 projects. The guide covers basic usage, advanced features including asset bundling, image optimization, critical CSS, security headers, and ComponentBridge integration, along with common use cases and troubleshooting guidance.
