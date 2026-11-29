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

namespace Alto\Code\Highlight\Tests\Language;

use Alto\Code\Highlight\Language\Kotlin\KotlinLexer;
use Alto\Code\Highlight\Language\Kotlin\KotlinSemanticParser;
use Alto\Code\Highlight\Language\Kotlin\KotlinState;
use Alto\Code\Highlight\Language\Kotlin\KotlinToken;
use Alto\Code\Highlight\Language\Kotlin\KotlinTokenType;
use Alto\Code\Highlight\Language\KotlinLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(KotlinLanguage::class)]
#[CoversClass(KotlinLexer::class)]
#[CoversClass(KotlinSemanticParser::class)]
#[CoversClass(KotlinState::class)]
#[CoversClass(KotlinToken::class)]
#[CoversClass(KotlinTokenType::class)]
class KotlinLanguageTest extends LanguageTestCase
{
    protected string $language = 'kotlin';
    protected string $languageClass = KotlinLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'kotlin';
    }

    protected function getFileExtensions(): array
    {
        return ['kt', 'kts'];
    }
}
