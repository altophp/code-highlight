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

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\ThemeInterface;

/**
 * Former name of the Cardula Dark theme.
 *
 * Renders the Cardula Dark palette under the original name and `dracula-` CSS classes, so
 * pages that rely on them keep working. The palette credit lives in {@see CardulaTheme}.
 *
 * @deprecated since 1.2, use CardulaTheme
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class DraculaTheme implements ThemeInterface
{
    private const array RENAMES = [
        'cardula-dark-' => 'dracula-',
        'Cardula Dark' => 'Dracula',
    ];

    private readonly CardulaTheme $theme;

    public function __construct()
    {
        $this->theme = new CardulaTheme();
    }

    public function getName(): string
    {
        return 'Dracula';
    }

    public function isDark(): bool
    {
        return true;
    }

    public function getCssClasses(): array
    {
        return array_map(static fn(string $class): string => strtr($class, self::RENAMES), $this->theme->getCssClasses());
    }

    public function getStylesheet(): string
    {
        return strtr($this->theme->getStylesheet(), self::RENAMES);
    }
}
