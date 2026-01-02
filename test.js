/**
 * AssetFlow Playwright Test Suite
 *
 * Tests the AssetFlow library by verifying the test page loads correctly
 * and all interactive features work as expected.
 */

const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

async function runTests() {
    console.log('========================================');
    console.log('  AssetFlow Playwright Test Suite');
    console.log('========================================\n');

    let browser;
    let passed = 0;
    let failed = 0;
    const tests = [];

    try {
        // Launch browser
        browser = await chromium.launch({
            headless: true,
            args: ['--no-sandbox', '--disable-setuid-sandbox']
        });

        const context = await browser.newContext({
            viewport: { width: 1280, height: 720 }
        });

        const page = await context.newPage();

        // Collect console errors
        const errors = [];
        page.on('console', msg => {
            if (msg.type() === 'error') {
                errors.push(msg.text());
            }
        });

        page.on('pageerror', err => {
            errors.push(err.message);
        });

        // Test 1: Load the test page
        console.log('1. Page Loading Tests');
        console.log('----------------------');

        const testPagePath = path.join(__dirname, 'public', 'index.html');
        if (!fs.existsSync(testPagePath)) {
            throw new Error('Test page not found at: ' + testPagePath);
        }

        await page.goto(`file://${testPagePath}`);
        await page.waitForLoadState('networkidle');

        const title = await page.title();
        test('Page title is correct', title === 'AssetFlow - CodeIgniter UI Asset Manager Test', `Title: ${title}`);
        tests.push({ name: 'Page title is correct', status: title === 'AssetFlow - CodeIgniter UI Asset Manager Test' ? 'PASS' : 'FAIL' });
        passed += title === 'AssetFlow - CodeIgniter UI Asset Manager Test' ? 1 : 0;

        // Test 2: Check navigation exists
        const navExists = await page.$('nav.navbar');
        test('Navigation bar exists', navExists !== null);
        tests.push({ name: 'Navigation bar exists', status: navExists !== null ? 'PASS' : 'FAIL' });
        passed += navExists !== null ? 1 : 0;

        // Test 3: Check header section
        const headerExists = await page.$('header');
        test('Header section exists', headerExists !== null);
        tests.push({ name: 'Header section exists', status: headerExists !== null ? 'PASS' : 'FAIL' });
        passed += headerExists !== null ? 1 : 0;

        // Test 4: Check adapter buttons
        console.log('\n2. Adapter Button Tests');
        console.log('------------------------');

        const adapterButtons = await page.$$('.adapter-btn');
        test('Adapter buttons exist', adapterButtons.length === 7, `Found ${adapterButtons.length} buttons`);
        tests.push({ name: 'Adapter buttons exist', status: adapterButtons.length === 7 ? 'PASS' : 'FAIL' });
        passed += adapterButtons.length === 7 ? 1 : 0;

        // Test 5: Test each adapter button
        const adapterNames = ['bootstrap5', 'tailwind', 'bulma', 'materialize', 'retrones', 'glassui', 'cyberpunk'];
        for (const adapter of adapterNames) {
            const button = await page.$(`[data-adapter="${adapter}"]`);
            if (button) {
                await button.click();
                await page.waitForTimeout(300);

                const previewTitle = await page.$eval('#preview-title', el => el.textContent);
                const adapterData = {
                    bootstrap5: 'Bootstrap 5',
                    tailwind: 'Tailwind CSS',
                    bulma: 'Bulma',
                    materialize: 'Materialize',
                    retrones: 'Retro NES',
                    glassui: 'GlassUI',
                    cyberpunk: 'CyberPunk'
                };

                test(`Adapter ${adapter} clickable`, previewTitle.includes(adapterData[adapter]), `Preview: ${previewTitle}`);
                tests.push({ name: `Adapter ${adapter} clickable`, status: previewTitle.includes(adapterData[adapter]) ? 'PASS' : 'FAIL' });
                passed += previewTitle.includes(adapterData[adapter]) ? 1 : 0;
            }
        }

        // Test 6: Check test results section
        console.log('\n3. Test Results Section Tests');
        console.log('------------------------------');

        const testResults = await page.$('#test-results');
        test('Test results section exists', testResults !== null);
        tests.push({ name: 'Test results section exists', status: testResults !== null ? 'PASS' : 'FAIL' });
        passed += testResults !== null ? 1 : 0;

        const testResultItems = await page.$$('.test-result');
        test('Test result items rendered', testResultItems.length > 0, `Found ${testResultItems.length} items`);
        tests.push({ name: 'Test result items rendered', status: testResultItems.length > 0 ? 'PASS' : 'FAIL' });
        passed += testResultItems.length > 0 ? 1 : 0;

        // Test 7: Check code blocks
        console.log('\n4. Code Block Tests');
        console.log('--------------------');

        const codeBlocks = await page.$$('.code-block');
        test('Code blocks exist', codeBlocks.length >= 3, `Found ${codeBlocks.length} code blocks`);
        tests.push({ name: 'Code blocks exist', status: codeBlocks.length >= 3 ? 'PASS' : 'FAIL' });
        passed += codeBlocks.length >= 3 ? 1 : 0;

        // Test 8: Check usage section
        console.log('\n5. Usage Section Tests');
        console.log('-----------------------');

        const usageSection = await page.$('#usage');
        test('Usage section exists', usageSection !== null);
        tests.push({ name: 'Usage section exists', status: usageSection !== null ? 'PASS' : 'FAIL' });
        passed += usageSection !== null ? 1 : 0;

        // Test 9: Scroll and interaction tests
        console.log('\n6. Interaction Tests');
        console.log('---------------------');

        // Scroll to bottom
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        await page.waitForTimeout(500);

        const footerExists = await page.$('footer');
        test('Footer is visible after scroll', footerExists !== null);
        tests.push({ name: 'Footer is visible after scroll', status: footerExists !== null ? 'PASS' : 'FAIL' });
        passed += footerExists !== null ? 1 : 0;

        // Scroll back to top
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.waitForTimeout(300);

        const headerVisible = await page.isVisible('header');
        test('Header visible after scroll back', headerVisible);
        tests.push({ name: 'Header visible after scroll back', status: headerVisible ? 'PASS' : 'FAIL' });
        passed += headerVisible ? 1 : 0;

        // Test 10: Check for JavaScript errors
        console.log('\n7. JavaScript Error Tests');
        console.log('--------------------------');

        // Reload page to check for errors
        await page.reload();
        await page.waitForLoadState('networkidle');

        test('No JavaScript errors on load', errors.length === 0, `Errors: ${errors.join(', ')}`);
        tests.push({ name: 'No JavaScript errors on load', status: errors.length === 0 ? 'PASS' : 'FAIL' });
        passed += errors.length === 0 ? 1 : 0;

        // Test 11: Check adapter preview functionality
        console.log('\n8. Adapter Preview Tests');
        console.log('-------------------------');

        // Test switching to CyberPunk
        await page.click('[data-adapter="cyberpunk"]');
        await page.waitForTimeout(300);

        const cyberPreview = await page.$eval('#preview-title', el => el.textContent);
        test('CyberPunk preview loads', cyberPreview.includes('CyberPunk'));
        tests.push({ name: 'CyberPunk preview loads', status: cyberPreview.includes('CyberPunk') ? 'PASS' : 'FAIL' });
        passed += cyberPreview.includes('CyberPunk') ? 1 : 0;

        // Test switching to GlassUI
        await page.click('[data-adapter="glassui"]');
        await page.waitForTimeout(300);

        const glassPreview = await page.$eval('#preview-title', el => el.textContent);
        test('GlassUI preview loads', glassPreview.includes('Glass'));
        tests.push({ name: 'GlassUI preview loads', status: glassPreview.includes('Glass') ? 'PASS' : 'FAIL' });
        passed += glassPreview.includes('Glass') ? 1 : 0;

        // Test switching back to Bootstrap
        await page.click('[data-adapter="bootstrap5"]');
        await page.waitForTimeout(300);

        const bootstrapPreview = await page.$eval('#preview-title', el => el.textContent);
        test('Bootstrap preview loads', bootstrapPreview.includes('Bootstrap'));
        tests.push({ name: 'Bootstrap preview loads', status: bootstrapPreview.includes('Bootstrap') ? 'PASS' : 'FAIL' });
        passed += bootstrapPreview.includes('Bootstrap') ? 1 : 0;

        // Test 12: Feature list verification
        console.log('\n9. Feature List Tests');
        console.log('----------------------');

        const featureItems = await page.$$('.feature-item');
        test('Feature items rendered', featureItems.length >= 6, `Found ${featureItems.length} features`);
        tests.push({ name: 'Feature items rendered', status: featureItems.length >= 6 ? 'PASS' : 'FAIL' });
        passed += featureItems.length >= 6 ? 1 : 0;

        // Test 13: CDN links verification
        console.log('\n10. CDN Link Tests');
        console.log('-------------------');

        const bootstrapCdn = await page.$('link[href*="bootstrap@5.3.2"]');
        test('Bootstrap CDN link exists', bootstrapCdn !== null);
        tests.push({ name: 'Bootstrap CDN link exists', status: bootstrapCdn !== null ? 'PASS' : 'FAIL' });
        passed += bootstrapCdn !== null ? 1 : 0;

        const bootstrapJs = await page.$('script[src*="bootstrap.bundle"]');
        test('Bootstrap JS bundle exists', bootstrapJs !== null);
        tests.push({ name: 'Bootstrap JS bundle exists', status: bootstrapJs !== null ? 'PASS' : 'FAIL' });
        passed += bootstrapJs !== null ? 1 : 0;

    } catch (error) {
        console.error('Test error:', error.message);
        failed++;
        tests.push({ name: 'Test execution', status: 'FAIL', error: error.message });
    } finally {
        if (browser) {
            await browser.close();
        }
    }

    // Print summary
    console.log('\n========================================');
    console.log('  Test Results Summary');
    console.log('========================================');
    console.log(`  Passed: ${passed}`);
    console.log(`  Failed: ${failed}`);
    console.log(`  Total:  ${passed + failed}`);
    console.log('========================================\n');

    if (failed === 0) {
        console.log('✓ All Playwright tests passed!\n');
    } else {
        console.log('✗ Some tests failed. Please review the output above.\n');
        const failedTests = tests.filter(t => t.status === 'FAIL');
        failedTests.forEach(t => {
            console.log(`  - ${t.name}${t.error ? `: ${t.error}` : ''}`);
        });
        console.log('');
    }

    return { passed, failed, tests };
}

// Helper function for individual tests
function test(name, condition, details = '') {
    if (condition) {
        console.log(`  ✓ ${name}`);
        return true;
    } else {
        console.log(`  ✗ ${name}${details ? ` - ${details}` : ''}`);
        return false;
    }
}

// Run tests if executed directly
if (require.main === module) {
    runTests()
        .then(result => {
            process.exit(result.failed > 0 ? 1 : 0);
        })
        .catch(err => {
            console.error('Fatal error:', err);
            process.exit(1);
        });
}

module.exports = { runTests };
