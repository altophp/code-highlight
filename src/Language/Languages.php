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

namespace Alto\Code\Highlight\Language;

/**
 * @author Simon André <smn.andre@gmail.com>
 */
final class Languages
{
    /**
     * @return list<LanguageInterface>
     */
    public static function getDefaultLanguages(): array
    {
        return [
            new PhpLanguage(),
            new HtmlLanguage(),
            new SvgLanguage(),
            new XmlLanguage(),
            new YamlLanguage(),
            new SqlLanguage(),
            new JsonLanguage(),
            new CssLanguage(),
            new ScssLanguage(),
            new MarkdownLanguage(),
            new JavaScriptLanguage(),
            new TypeScriptLanguage(),
            new TwigLanguage(),
            new MakefileLanguage(),
            new BashLanguage(),
            new IniLanguage(),
            new HttpLanguage(),
            new GoLanguage(),
            new RustLanguage(),
            new RubyLanguage(),
            new SwiftLanguage(),
            new PythonLanguage(),
            new JavaLanguage(),
            new KotlinLanguage(),
            new CSharpLanguage(),
            new DockerfileLanguage(),
            new DiffLanguage(),
            new DotEnvLanguage(),
            new CLanguage(),
            new CppLanguage(),
            new TomlLanguage(),
            new RstLanguage(),
        ];
    }

    /**
     * Return the alternative identifiers accepted for built-in languages.
     *
     * An identifier registered as a language always takes precedence over an
     * alias with the same name.
     *
     * @return array<string, string> Alias => language identifier
     */
    public static function getDefaultAliases(): array
    {
        return [
            'php-snippet' => 'php',
            'sh' => 'bash',
            'zsh' => 'bash',
            'kt' => 'kotlin',
            'kts' => 'kotlin',
            'h' => 'c',
            'c++' => 'cpp',
            'cc' => 'cpp',
            'cxx' => 'cpp',
            'hpp' => 'cpp',
            'hxx' => 'cpp',
            'rest' => 'http',
        ];
    }
}
