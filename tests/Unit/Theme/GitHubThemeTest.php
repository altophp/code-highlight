<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Code\Highlight\Tests\Unit\Theme;

use Alto\Code\Highlight\Theme\GitHubTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(GitHubTheme::class)]
final class GitHubThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new GitHubTheme(), 'GitHub Dark', true, self::expectedCssClasses('github-dark-')];
        yield 'light mode' => [new GitHubTheme(dark: false), 'GitHub Light', false, self::expectedCssClasses('github-light-')];
    }

    public function testLanguageRulesFollowGithubColours(): void
    {
        $dark = (new GitHubTheme())->getStylesheet();
        $light = (new GitHubTheme(dark: false))->getStylesheet();

        // JSON keys are green on github.com, attributes are blue elsewhere.
        $this->assertMatchesRegularExpression('/\.language-json \.github-dark-attribute[^{]*\{\s*color: #7ee787;/', $dark);
        $this->assertMatchesRegularExpression('/\.language-json \.github-light-attribute[^{]*\{\s*color: #116329;/', $light);
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix, [
            'comment-task' => 'comment-task',
            'storage-modifier' => 'storage-modifier',
            'string-template-expression' => 'string-template-expression',
            'regexp' => 'regexp',
            'constant-builtin' => 'constant-builtin',
            'namespace' => 'namespace',
            'type-definition' => 'type-definition',
            'type-reference' => 'type-reference',
            'builtin-type' => 'builtin-type',
            'function-builtin' => 'function-builtin',
            'attribute-value' => 'attribute-value',
            'tag-name' => 'tag-name',
            'tag-attribute-name' => 'tag-attribute-name',
            'tag-attribute-value' => 'tag-attribute-value',
            'markup-text' => 'markup-text',
            'section-name' => 'section-name',
            'diff-added' => 'diff-added',
            'diff-removed' => 'diff-removed',
            'diff-changed' => 'diff-changed',
            'meta' => 'meta',
            'diagnostic-error' => 'diagnostic-error',
            'diagnostic-warning' => 'diagnostic-warning',
            'diagnostic-info' => 'diagnostic-info',
            'support-type' => 'support-type',
            'support-function' => 'support-function',
            'support-constant' => 'support-constant',
            'whitespace' => '',
        ]);
    }
}
