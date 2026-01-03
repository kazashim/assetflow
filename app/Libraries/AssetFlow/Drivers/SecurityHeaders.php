<?php

namespace App\Libraries\AssetFlow\Drivers;

/**
 * SecurityHeaders
 *
 * Generates and manages HTTP security headers including Content-Security-Policy,
 * X-Frame-Options, X-Content-Type-Options, and other security-related headers.
 * Integrates with the AssetFlow library to add nonces to script and style tags.
 */
class SecurityHeaders
{
    /**
     * Configuration
     */
    private array $config = [
        'enabled' => true,
        'csp_enabled' => true,
        'csp_policy' => [],
        'csp_report_only' => false,
        'x_frame_options' => 'SAMEORIGIN',
        'x_content_type_options' => 'nosniff',
        'x_xss_protection' => '1; mode=block',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'permissions_policy' => [],
        'hsts_enabled' => true,
        'hsts_max_age' => 31536000, // 1 year
        'hsts_include_subdomains' => true,
        'hsts_preload' => true,
        'generate_nonce' => true,
        'nonce_length' => 32,
    ];

    /**
     * Current request nonce
     */
    private ?string $nonce = null;

    /**
     * Generated headers for current request
     */
    private array $headers = [];

    /**
     * Constructor
     *
     * @param array $config Configuration options
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Generate all security headers for a request
     *
     * @param array $additionalPolicy Additional CSP directives
     * @return array Array of header name => value pairs
     */
    public function generate(array $additionalPolicy = []): array
    {
        if (!$this->config['enabled']) {
            return [];
        }

        $this->headers = [];

        // Generate nonce if enabled
        if ($this->config['generate_nonce']) {
            $this->nonce = $this->generateNonce();
        }

        // Content-Security-Policy
        if ($this->config['csp_enabled']) {
            $csp = $this->buildCsp($additionalPolicy);
            if ($csp) {
                $headerName = $this->config['csp_report_only']
                    ? 'Content-Security-Policy-Report-Only'
                    : 'Content-Security-Policy';
                $this->headers[$headerName] = $csp;
            }
        }

        // X-Frame-Options
        if ($this->config['x_frame_options']) {
            $this->headers['X-Frame-Options'] = $this->config['x_frame_options'];
        }

        // X-Content-Type-Options
        if ($this->config['x_content_type_options']) {
            $this->headers['X-Content-Type-Options'] = $this->config['x_content_type_options'];
        }

        // X-XSS-Protection (legacy but still useful)
        if ($this->config['x_xss_protection']) {
            $this->headers['X-XSS-Protection'] = $this->config['x_xss_protection'];
        }

        // Referrer-Policy
        if ($this->config['referrer_policy']) {
            $this->headers['Referrer-Policy'] = $this->config['referrer_policy'];
        }

        // Permissions-Policy
        if (!empty($this->config['permissions_policy'])) {
            $permissions = $this->buildPermissionsPolicy();
            if ($permissions) {
                $this->headers['Permissions-Policy'] = $permissions;
            }
        }

        // Strict-Transport-Security
        if ($this->config['hsts_enabled'] && $this->isHttps()) {
            $hsts = 'max-age=' . $this->config['hsts_max_age'];
            if ($this->config['hsts_include_subdomains']) {
                $hsts .= '; includeSubDomains';
            }
            if ($this->config['hsts_preload']) {
                $hsts .= '; preload';
            }
            $this->headers['Strict-Transport-Security'] = $hsts;
        }

        // Remove-Server-Header (hide server information)
        $this->headers['X-Powered-By'] = 'AssetFlow';

        return $this->headers;
    }

    /**
     * Build Content-Security-Policy header value
     *
     * @param array $additional Additional directives
     * @return string CSP header value
     */
    private function buildCsp(array $additional = []): string
    {
        $policy = array_merge($this->config['csp_policy'], $additional);

        // Add default-src if not specified
        if (!isset($policy['default-src'])) {
            $policy['default-src'] = ["'self'"];
        }

        // Ensure script-src has 'unsafe-inline' only if nonce is used
        if (isset($policy['script-src']) && $this->nonce) {
            if (!in_array("'unsafe-inline'", $policy['script-src'])) {
                $policy['script-src'][] = "'nonce-{$this->nonce}'";
            }
        }

        // Ensure style-src has 'unsafe-inline' for inline styles
        if (isset($policy['style-src'])) {
            if (!in_array("'unsafe-inline'", $policy['style-src'])) {
                $policy['style-src'][] = "'nonce-{$this->nonce}'";
            }
        }

        // Build directive string
        $directives = [];
        foreach ($policy as $directive => $sources) {
            if (is_array($sources) && !empty($sources)) {
                $directives[] = $directive . ' ' . implode(' ', $sources);
            }
        }

        return implode('; ', $directives);
    }

    /**
     * Build Permissions-Policy header value
     *
     * @return string Permissions-Policy header value
     */
    private function buildPermissionsPolicy(): string
    {
        $policy = [];

        foreach ($this->config['permissions_policy'] as $feature => $allowlist) {
            if (is_array($allowlist) && !empty($allowlist)) {
                $policy[] = $feature . '(' . implode(' ', $allowlist) . ')';
            }
        }

        return implode(', ', $policy);
    }

    /**
     * Generate a cryptographic nonce
     *
     * @return string Base64-encoded nonce
     */
    private function generateNonce(): string
    {
        return base64_encode(random_bytes($this->config['nonce_length']));
    }

    /**
     * Get current nonce
     *
     * @return string|null
     */
    public function getNonce(): ?string
    {
        return $this->nonce;
    }

    /**
     * Add nonce attribute to script/style tags
     *
     * @param string $html HTML content
     * @return string HTML with nonce attributes
     */
    public function addNonceToTags(string $html): string
    {
        if (!$this->nonce) {
            return $html;
        }

        // Add nonce to script tags
        $html = preg_replace(
            '/<script([^>]*)>/i',
            '<script$1 nonce="' . $this->nonce . '">',
            $html
        );

        // Add nonce to style tags
        $html = preg_replace(
            '/<style([^>]*)>/i',
            '<style$1 nonce="' . $this->nonce . '">',
            $html
        );

        // Add nonce to link tags with rel="stylesheet"
        $html = preg_replace(
            '/<link([^>]*rel=["\']stylesheet["\'][^>]*)>/i',
            '<link$1 nonce="' . $this->nonce . '">',
            $html
        );

        return $html;
    }

    /**
     * Generate inline script with nonce
     *
     * @param string $script JavaScript code
     * @param string $type Script type
     * @return string Script tag with nonce
     */
    public function generateInlineScript(string $script, string $type = 'text/javascript'): string
    {
        $nonceAttr = $this->nonce ? ' nonce="' . $this->nonce . '"' : '';
        return '<script type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '"' . $nonceAttr . '>' . "\n" .
               $script . "\n" .
               '</script>';
    }

    /**
     * Generate inline style with nonce
     *
     * @param string $css CSS code
     * @return string Style tag with nonce
     */
    public function generateInlineStyle(string $css): string
    {
        $nonceAttr = $this->nonce ? ' nonce="' . $this->nonce . '"' : '';
        return '<style' . $nonceAttr . '>' . "\n" .
               $css . "\n" .
               '</style>';
    }

    /**
     * Generate script tag with nonce
     *
     * @param string $src Script source URL
     * @param array $attributes Additional attributes
     * @return string Script tag
     */
    public function generateScriptTag(string $src, array $attributes = []): string
    {
        $nonceAttr = $this->nonce ? ' nonce="' . $this->nonce . '"' : '';

        $attrString = ' src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"';
        $attrString .= $nonceAttr;

        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '<script' . $attrString . '></script>';
    }

    /**
     * Generate link tag with nonce
     *
     * @param string $href Link href URL
     * @param array $attributes Additional attributes
     * @return string Link tag
     */
    public function generateLinkTag(string $href, array $attributes = []): string
    {
        $nonceAttr = '';
        if (isset($attributes['rel']) && $attributes['rel'] === 'stylesheet') {
            $nonceAttr = $this->nonce ? ' nonce="' . $this->nonce . '"' : '';
        }

        $attrString = ' href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"';
        $attrString .= $nonceAttr;

        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '<link' . $attrString . '>';
    }

    /**
     * Check if request is HTTPS
     *
     * @return bool
     */
    private function isHttps(): bool
    {
        if (isset($_SERVER['HTTPS'])) {
            $https = strtolower($_SERVER['HTTPS']);
            return in_array($https, ['on', '1', 'https']);
        }

        if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
            return true;
        }

        return false;
    }

    /**
     * Get default CSP policy for common use cases
     *
     * @param string $type Policy type
     * @return array CSP policy
     */
    public static function getDefaultPolicy(string $type = 'standard'): array
    {
        $policies = [
            'standard' => [
                'default-src' => ["'self'"],
                'script-src' => ["'self'", "'nonce-{{nonce}}'"],
                'style-src' => ["'self'", "'unsafe-inline'"],
                'img-src' => ["'self'", 'data:', 'https:'],
                'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com'],
                'connect-src' => ["'self'"],
                'frame-ancestors' => ["'self'"],
                'form-action' => ["'self'"],
                'base-uri' => ["'self'"],
            ],
            'strict' => [
                'default-src' => ["'none'"],
                'script-src' => ["'self'"],
                'style-src' => ["'self'"],
                'img-src' => ["'self'"],
                'font-src' => ["'self'"],
                'connect-src' => ["'self'"],
                'frame-ancestors' => ["'none'"],
                'form-action' => ["'self'"],
                'base-uri' => ["'none'"],
                'upgrade-insecure-requests' => [],
            ],
            'cdn' => [
                'default-src' => ["'self'"],
                'script-src' => ["'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://unpkg.com'],
                'style-src' => ["'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://unpkg.com'],
                'img-src' => ["'self'", 'data:', 'https:'],
                'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com', 'https://cdn.jsdelivr.net'],
                'connect-src' => ["'self'"],
                'frame-ancestors' => ["'self'"],
                'form-action' => ["'self'"],
                'base-uri' => ["'self'"],
            ],
        ];

        return $policies[$type] ?? $policies['standard'];
    }

    /**
     * Apply headers to response (CodeIgniter 4 integration)
     *
     * @return self
     */
    public function applyToResponse(): self
    {
        $response = service('response');

        foreach ($this->headers as $name => $value) {
            $response->setHeader($name, $value);
        }

        return $this;
    }

    /**
     * Create CodeIgniter 4 Filter for security headers
     *
     * @return string Filter class code
     */
    public function createFilterClass(): string
    {
        return <<<PHP
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AssetFlowSecurityFilter implements FilterInterface
{
    public function before(RequestInterface \$request, \$arguments = null)
    {
        \$security = new \App\Libraries\AssetFlow\Drivers\SecurityHeaders();
        \$headers = \$security->generate();

        \$response = service('response');
        foreach (\$headers as \$name => \$value) {
            \$response->setHeader(\$name, \$value);
        }
    }

    public function after(RequestInterface \$request, ResponseInterface \$response, \$arguments = null)
    {
        // No post-processing needed
    }
}
PHP;
    }

    /**
     * Get current headers
     *
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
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

    /**
     * Add CSP directive
     *
     * @param string $directive Directive name
     * @param array $sources Sources
     * @return self
     */
    public function addCspDirective(string $directive, array $sources): self
    {
        $this->config['csp_policy'][$directive] = $sources;
        return $this;
    }

    /**
     * Add permissions policy feature
     *
     * @param string $feature Feature name
     * @param array $allowlist Allowlist
     * @return self
     */
    public function addPermission(string $feature, array $allowlist): self
    {
        $this->config['permissions_policy'][$feature] = $allowlist;
        return $this;
    }
}
