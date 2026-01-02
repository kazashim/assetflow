# Publishing AssetFlow to Packagist

This guide provides step-by-step instructions for publishing the AssetFlow library to Packagist, the primary package repository for PHP. Following these steps will make your library discoverable and installable through Composer by developers worldwide.

## Prerequisites

Before publishing AssetFlow to Packagist, ensure your repository meets all the requirements for a valid Composer package. Your GitHub repository must be public and contain a properly configured composer.json file in the root directory. The repository should have a semantic version tag for each release you want to make available through Packagist.

You will need a GitHub account with admin access to the AssetFlow repository, a Packagist account, and Composer installed on your development machine. Additionally, your repository should include a comprehensive README.md file with installation and usage instructions, as this will be displayed on your Packagist package page.

## Preparing Your Repository

### Configuring composer.json

The composer.json file is the heart of your package definition. It tells Composer how to autoload your classes, what dependencies to install, and how to identify your package among thousands of others on Packagist. Creating a complete and accurate composer.json is essential for a successful publication.

Navigate to your AssetFlow repository root directory and create or update the composer.json file with the following configuration. This file defines your package name, description, type, license, and autoloading structure. The type should be set to "library" since AssetFlow is a CodeIgniter 4 library, not a application or metapackage.

```json
{
    "name": "assetflow/asset-flow",
    "description": "A comprehensive CodeIgniter 4 library for managing UI framework assets with support for multiple adapters, caching, minification, and theming.",
    "type": "library",
    "license": "MIT",
    "keywords": [
        "codeigniter",
        "codeigniter4",
        "assets",
        "ui",
        "framework",
        "bootstrap",
        "tailwind",
        "css",
        "javascript",
        "frontend"
    ],
    "homepage": "https://github.com/kazashim/assetflow",
    "support": {
        "issues": "https://github.com/kazashim/assetflow/issues",
        "forum": "https://github.com/kazashim/assetflow/discussions",
        "source": "https://github.com/kazashim/assetflow"
    },
    "authors": [
        {
            "name": "Kazashim Kuzasuwat",
            "email": "kazashimkuzasuwat@gmail.com",
            "role": "Author"
        }
    ],
    "require": {
        "php": "^7.4 || ^8.0",
        "codeigniter4/framework": "^4.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^9.0 || ^10.0"
    },
    "autoload": {
        "psr-4": {
            "App\\Libraries\\AssetFlow\\": "app/Libraries/AssetFlow/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true,
    "config": {
        "sort-packages": true,
        "optimize-autoloader": true
    },
    "scripts": {
        "test": "phpunit"
    }
}
```

The autoload configuration is particularly important for CodeIgniter 4 libraries because it maps the namespace App\Libraries\AssetFlow to the app/Libraries/AssetFlow directory within your package. When users install AssetFlow in their CodeIgniter 4 projects, Composer will automatically configure the autoloader to find all AssetFlow classes.

### Creating Version Tags

Composer and Packagist rely on Git tags to determine available versions of your package. Each release should be tagged with a semantic version number following the major.minor.patch format. Before publishing to Packagist, create your first release tag in your GitHub repository.

Use the following commands to create and push a version tag for your initial release. Tags should follow semantic versioning principles where patch versions contain bug fixes, minor versions add new features without breaking changes, and major versions indicate breaking changes that require user migration.

```bash
# Navigate to your repository
cd /path/to/assetflow

# Create a tag for version 1.0.0
git tag -a v1.0.0 -m "Release version 1.0.0"

# Push the tag to GitHub
git push origin v1.0.0
```

After pushing the tag, verify it appears in your GitHub repository by navigating to the releases page. Packagist will automatically detect this tag and create the initial package version when you submit your package.

### Verifying Repository Structure

Before submitting to Packagist, review your repository structure to ensure all necessary files are present and correctly organized. Packagist will analyze your repository and generate metadata based on the composer.json file, so accuracy at this stage prevents issues during and after publication.

Your repository should include the following elements at minimum: a composer.json file in the root directory with accurate package metadata, a README.md file with documentation, a LICENSE file containing the MIT license text, and all library files in the app/Libraries/AssetFlow directory as specified in your autoload configuration.

```
assetflow-repository/
├── app/
│   └── Libraries/
│       └── AssetFlow/
│           ├── AssetManager.php
│           ├── Adapters/
│           ├── Drivers/
│           └── Interfaces/
├── app/
│   └── Config/
│       └── AssetFlow.php
├── tests/
│   └── AssetManagerTest.php
├── composer.json
├── README.md
├── LICENSE
└── CHANGELOG.md
```

## Submitting to Packagist

### Creating a Packagist Account

Visit Packagist.org and click the Sign Up button to create a new account. You can register using your email address or sign up using your GitHub account for faster verification. If you choose the GitHub authentication option, Packagist will automatically link to your GitHub profile and simplify the package submission process.

After creating your account, verify your email address by clicking the verification link sent to your registered email. Complete your profile with accurate information including your name, a profile picture if desired, and any organization affiliation. This information will be displayed on your package page and helps users identify package maintainers.

### Submitting Your Package

Once your account is set up and your repository is properly configured, you can submit your package to Packagist. Navigate to the Submit page on Packagist by clicking the Submit link in the navigation bar. You will see a form asking for your repository URL.

Enter your GitHub repository URL in the following format: https://github.com/kazashim/assetflow. Packagist will validate the URL and analyze your composer.json file. If everything is configured correctly, you will see a preview of your package metadata including the package name, description, and author information.

Review all displayed information carefully before confirming the submission. Incorrect metadata on Packagist makes your package harder to discover and may mislead users about package capabilities. If everything looks correct, click the Check and Submit button to complete the submission.

### Package Name Confirmation

Packagist will suggest a package name based on your GitHub repository name. For the assetflow/asset-flow repository, Packagist suggests the package name "assetflow/asset-flow". You can modify this name if desired, but choosing a clear, descriptive name that matches your repository helps users find and remember your package.

The package name consists of two parts separated by a forward slash: the vendor name and the package name. The vendor name typically corresponds to your GitHub organization or username, while the package name describes the specific library or project. Once submitted, the package name cannot be changed, so choose carefully.

## Configuring Automatic Updates

### GitHub Webhook Setup

After submitting your package, configure automatic updates so that Packagist stays synchronized with your GitHub repository. This ensures that new versions, updates, and bug fixes are available to users immediately without manual intervention from maintainers.

Navigate to your GitHub repository settings and go to the Webhooks section. Click Add Webhook and configure the following settings: the payload URL should be https://packagist.org/api/github?username=YOUR_USERNAME where YOUR_USERNAME is your Packagist username. Set the content type to application/json and create a secret token that you will also enter on Packagist.

In the "Which events would you like to trigger this webhook?" section, select "Just the push event" since we only need Packagist to update when code is pushed to the repository. Leave the "Active" checkbox checked and click Add Webhook to complete the configuration.

### Packagist Webhook Configuration

Return to Packagist and navigate to your package page. Click the "Edit" button and find the "GitHub Service Hook" section. Enter the secret token you created in the GitHub webhook configuration and save the changes. Packagist will now receive notifications from GitHub whenever code is pushed to your repository.

Test the webhook by pushing a small change to your repository and checking the Packagist package page a few moments later. The package should show the update time has changed, indicating Packagist successfully received the webhook notification. If updates do not appear, check your GitHub webhook delivery logs for error messages.

## Managing Package Versions

### Understanding Version Detection

Packagist automatically detects versions from Git tags in your repository. When you create and push a new tag following semantic versioning conventions, Packagist creates a corresponding package version within a few minutes. Users can then install specific versions by specifying the version constraint in their composer.json files.

Packagist supports several version specification formats including exact versions like "1.0.0", version ranges like ">=1.0,<2.0", and caret/tilde constraints like "^1.0" or "~1.0". When publishing new versions, use semantic version tags to ensure users can use Composer version constraints to manage updates appropriately.

### Creating New Releases

To release a new version of AssetFlow, follow your development workflow to prepare the changes, then create a new Git tag for the release. Increment the version number according to semantic versioning principles: patch versions for bug fixes, minor versions for new features, and major versions for breaking changes.

```bash
# After preparing your changes and committing them
git add .
git commit -m "Add new adapter feature"

# Create a new tag for the release
git tag -a v1.1.0 -m "Release version 1.1.0"

# Push the commit and tag to GitHub
git push origin main
git push origin v1.1.0
```

After pushing the tag, Packagist will automatically detect the new version and create a package entry. The new version will appear on your Packagist package page and become available for installation by users. You can also create a GitHub release from the tag to provide release notes and changelog information.

### Managing Deprecated Versions

If you need to deprecate old versions of your package, you can mark them as deprecated through the Packagist web interface or by updating your composer.json with deprecation information. Deprecated versions remain available for installation but will show warnings to users, encouraging them to upgrade.

To deprecate versions through composer.json, add a "replace" or "abandoned" directive that directs users to a newer package or version. This approach provides clear guidance to users about which version they should use while maintaining backward compatibility for users who cannot immediately upgrade.

## Maintaining Your Package

### Monitoring Package Health

Regularly monitor your Packagist package page for user feedback, issue reports, and download statistics. Packagist provides statistics on total downloads, per-version downloads, and daily installation trends. These metrics help you understand how widely your package is used and which versions are most popular.

Check the GitHub issues and discussions sections frequently to respond to user questions and address reported problems. Active maintenance and responsive support encourage more users to adopt your package and contribute improvements. Consider setting up notifications for new issues and discussions to stay informed.

### Updating Documentation

Keep your package documentation current with each release. Update the README.md file with new usage examples, configuration options, and any breaking changes that users should be aware of. Good documentation reduces support burden and helps users successfully integrate your library into their projects.

Update the composer.json keywords and description if you add significant new features or change the package scope. Accurate metadata helps users discover your package through Packagist search and ensures expectations match reality when users evaluate the package for their projects.

### Handling Security Issues

If you discover security vulnerabilities in your package, follow responsible disclosure practices. Create a security advisory on GitHub to report the vulnerability privately, then work on a fix before announcing the issue publicly. Once a fix is ready, release a new version with the security patch and notify users through your communication channels.

Consider adding a security policy file ( SECURITY.md ) to your repository that explains how users should report security concerns. This file provides clear guidance for security researchers and helps ensure vulnerabilities are reported responsibly rather than disclosed publicly before fixes are available.

## Troubleshooting Common Issues

### Package Not Found Errors

If users report "Package not found" errors when trying to install AssetFlow, the package may not have been submitted correctly or the automatic updates may have failed. Verify the package exists on Packagist by searching for "assetflow/asset-flow" on the Packagist website. If the package is not found, resubmit with the correct repository URL.

For existing packages with update issues, check that the GitHub webhook is configured correctly and that Packagist can access your repository. Webhook delivery failures appear in the GitHub repository settings under Webhooks. Common issues include incorrect webhook URLs, expired tokens, or repository visibility settings.

### Autoloading Problems

If users experience autoloading errors after installing AssetFlow, the psr-4 autoload configuration in composer.json may not match the actual namespace and directory structure in your package. Verify that the namespace "App\\Libraries\\AssetFlow\\" correctly maps to the "app/Libraries/AssetFlow/" directory and that all class files use the correct namespace declarations.

Users can troubleshoot autoloading issues by running "composer dump-autoload" after installation to regenerate the autoloader cache. If problems persist, verify the user is running a compatible version of PHP and that the CodeIgniter 4 framework requirement is satisfied in their project.

### Version Constraint Issues

When users report they cannot install specific versions or receive conflicts with other packages, the version constraints in composer.json may be too restrictive or conflict with requirements from other dependencies. Review your required dependencies and their version constraints to ensure compatibility with the PHP versions and frameworks you intend to support.

Test your package with different dependency versions using the --conflict-check flag or by creating test projects with various dependency configurations. This proactive testing helps identify potential conflicts before users encounter them in production environments.

---

**Publishing Guide for AssetFlow**

Author: Kazashim Kuzasuwat  
Email: kazashimkuzasuwat@gmail.com  
Repository: https://github.com/kazashim/assetflow

This guide helps developers publish and maintain the AssetFlow library on Packagist for discoverable, installable distribution through Composer.
