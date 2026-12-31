<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\AdminUi\Templating;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The page titles and logos of the administration name the product.
 */
#[CoversNothing]
final class ProductNameTest extends TestCase
{
    private const string RESOURCES = __DIR__ . '/../../../src/bundle/Resources/';

    #[DataProvider('provideTemplates')]
    public function testTitleAndLogoNameTheProduct(
        string $template,
        string $title
    ): void {
        $source = (string)file_get_contents(self::RESOURCES . 'views/themes/admin/' . $template);

        self::assertStringContainsString($title, $source);
        self::assertStringContainsString('alt="Exponential Platform DXP"', $source);
        self::assertSame(1, preg_match("~bundles/ibexaadminui/(img/exponential[^']+)'~", $source, $matches));
        self::assertFileExists(self::RESOURCES . 'public/' . $matches[1]);
    }

    public function testSignInPageLinksToOurContactPage(): void
    {
        $source = (string)file_get_contents(self::RESOURCES . 'views/themes/admin/account/base.html.twig');

        self::assertStringContainsString('href="https://se7enx.com/contact"', $source);
        self::assertStringNotContainsString('support.ibexa.co', $source);
        self::assertStringNotContainsString('Cohesivo', $source);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideTemplates(): iterable
    {
        yield 'sign-in page' => ['account/base.html.twig', '<title>Exponential Platform DXP</title>'];
        yield 'administration' => ['ui/layout.html.twig', '{% block title %}Exponential Platform DXP{% endblock %}'];
        yield 'error page' => ['ui/layout_error.html.twig', '{% block title %}Exponential Platform DXP{% endblock %}'];
    }
}
