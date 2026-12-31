<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\UI\Config\Provider\Module;

use Ibexa\AdminUi\UI\Config\Provider\Module\DamWidget;
use Ibexa\Contracts\Core\Container\ApiLoader\RepositoryConfigurationProviderInterface;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\NameSchema\SchemaIdentifierExtractorInterface;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\Repository\Values\ContentType\ContentType as CoreContentType;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @phpstan-import-type TImageConfig from DamWidget
 * @phpstan-import-type TFolderConfig from DamWidget
 *
 * @phpstan-type TDamWidgetConfig array{
 *     image: TImageConfig,
 *     folder: TFolderConfig
 * }
 * @phpstan-type TRepositoryConfig array{
 *     engine: string,
 *     connection: string,
 *     search: array{
 *         engine: string,
 *     },
 * }
 * @phpstan-type TContentTypeValueMap array<
 *     array{
 *         string,
 *         array{},
 *         \Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType
 *     }
 * >
 * @phpstan-type TSchemaIdentifiersValueMap array<
 *     array{
 *         string,
 *         array{field: array<string>}
 *     }
 * >
 */
#[CoversClass(DamWidget::class)]
final class DamWidgetTest extends TestCase
{
    private const IMAGE_FOO_CONTENT_TYPE_IDENTIFIER = 'content_type_foo';
    private const IMAGE_BAR_CONTENT_TYPE_IDENTIFIER = 'content_type_bar';
    private const IMAGE_FOO_NAME_SCHEMA = '<image_title|name>';
    private const IMAGE_BAR_NAME_SCHEMA = '<caption|name>';
    private const IMAGE_FOO_NAME_SCHEMA_IDENTIFIERS = ['image_title', 'name'];
    private const IMAGE_BAR_NAME_SCHEMA_IDENTIFIERS = ['name'];
    private const IMAGE_MAPPINGS = [
        self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER => [
            'imageFieldIdentifier' => 'field_foo',
            'nameSchemaIdentifiers' => self::IMAGE_FOO_NAME_SCHEMA_IDENTIFIERS,
        ],
        self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER => [
            'imageFieldIdentifier' => 'field_bar',
            'nameSchemaIdentifiers' => self::IMAGE_BAR_NAME_SCHEMA_IDENTIFIERS,
        ],
    ];
    private const IMAGE_FIELD_DEFINITION_IDENTIFIERS = ['field_foo', 'field_bar'];
    private const IMAGE_AGGREGATIONS = [
        'KeywordTermAggregation' => [
            'name' => 'keywords',
            'contentTypeIdentifier' => self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER,
            'fieldDefinitionIdentifier' => 'tags',
        ],
    ];

    private const FOLDER_CONTENT_TYPE_IDENTIFIER = 'folder';
    private const FOLDER_NAME_SCHEMA = '<short_name|name>';
    private const FOLDER_NAME_SCHEMA_IDENTIFIERS = ['short_name', 'name'];

    private DamWidget $provider;

    /** @var RepositoryConfigurationProviderInterface&MockObject */
    private RepositoryConfigurationProviderInterface $repositoryConfigurationProvider;

    /** @var ContentTypeService&MockObject */
    private ContentTypeService $contentTypeService;

    /** @var SchemaIdentifierExtractorInterface&MockObject */
    private SchemaIdentifierExtractorInterface $schemaIdentifierExtractor;

    /** @var LoggerInterface&MockObject */
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->repositoryConfigurationProvider = $this->createMock(RepositoryConfigurationProviderInterface::class);
        $this->contentTypeService = $this->createMock(ContentTypeService::class);
        $this->schemaIdentifierExtractor = $this->createMock(SchemaIdentifierExtractorInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->provider = new DamWidget(
            [
                'image' => [
                    'mappings' => [
                        self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER => [
                            'imageFieldIdentifier' => 'field_foo',
                        ],
                        self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER => [
                            'imageFieldIdentifier' => 'field_bar',
                        ],
                    ],
                    'aggregations' => self::IMAGE_AGGREGATIONS,
                ],
                'folder' => [
                    'contentTypeIdentifier' => self::FOLDER_CONTENT_TYPE_IDENTIFIER,
                ],
            ],
            $this->contentTypeService,
            $this->repositoryConfigurationProvider,
            $this->schemaIdentifierExtractor,
            $this->logger
        );
    }

    /**
     * @phpstan-param TDamWidgetConfig $expectedConfiguration
     * @phpstan-param TRepositoryConfig $repositoryConfig
     *
     * @param TContentTypeValueMap $loadContentTypeValueMap
     * @param TSchemaIdentifiersValueMap $extractSchemaIdentifiersValueMap
     */
    #[DataProvider('provideDataForTestGetConfig')]
    public function testGetConfig(
        array $expectedConfiguration,
        array $repositoryConfig,
        array $loadContentTypeValueMap,
        array $extractSchemaIdentifiersValueMap
    ): void {
        $this->mockRepositoryConfigurationProviderGetRepositoryConfig($repositoryConfig);
        $this->mockContentTypeServiceLoadContentTypeByIdentifier($loadContentTypeValueMap);
        $this->mockSchemaIdentifierExtractorExtract($extractSchemaIdentifiersValueMap);

        self::assertEquals(
            $expectedConfiguration,
            $this->provider->getConfig()
        );
    }

    public function testMissingFolderContentTypeIsLoggedOncePerRequest(): void
    {
        $this->mockContentTypes(self::FOLDER_CONTENT_TYPE_IDENTIFIER);
        $this->expectWarnings(2, self::FOLDER_CONTENT_TYPE_IDENTIFIER, 'ibexa.dam_widget.folder.content_type_identifier');

        $expectedConfiguration = self::getExpectedConfig(true);
        $expectedConfiguration['folder']['nameSchemaIdentifiers'] = [];

        self::assertEquals($expectedConfiguration, $this->provider->getConfig());
        self::assertEquals($expectedConfiguration, $this->provider->getConfig());

        $this->provider->reset();
        self::assertEquals($expectedConfiguration, $this->provider->getConfig());
    }

    public function testMissingImageContentTypeIsLeftOut(): void
    {
        $this->mockContentTypes(self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER);
        $this->expectWarnings(1, self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER, 'ibexa.dam_widget.image.mappings');

        $expectedConfiguration = self::getExpectedConfig(true);
        $expectedConfiguration['image']['fieldDefinitionIdentifiers'] = ['field_foo'];
        $expectedConfiguration['image']['contentTypeIdentifiers'] = [self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER];
        unset($expectedConfiguration['image']['mappings'][self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER]);

        self::assertEquals($expectedConfiguration, $this->provider->getConfig());
    }

    private function mockContentTypes(string $missingContentTypeIdentifier): void
    {
        $contentTypes = [
            self::FOLDER_CONTENT_TYPE_IDENTIFIER => self::createContentType(self::FOLDER_NAME_SCHEMA),
            self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER => self::createContentType(
                self::IMAGE_FOO_NAME_SCHEMA,
                [self::IMAGE_AGGREGATIONS['KeywordTermAggregation']['fieldDefinitionIdentifier']]
            ),
            self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER => self::createContentType(self::IMAGE_BAR_NAME_SCHEMA),
        ];
        unset($contentTypes[$missingContentTypeIdentifier]);

        $this->mockRepositoryConfigurationProviderGetRepositoryConfig(self::getRepositoryConfig('solr'));
        $this->contentTypeService
            ->method('loadContentTypeByIdentifier')
            ->willReturnCallback(static function (string $identifier) use ($contentTypes): ContentType {
                if (!isset($contentTypes[$identifier])) {
                    throw new NotFoundException('ContentType', $identifier);
                }

                return $contentTypes[$identifier];
            });
        $this->mockSchemaIdentifierExtractorExtract([
            [self::FOLDER_NAME_SCHEMA, ['field' => self::FOLDER_NAME_SCHEMA_IDENTIFIERS]],
            [self::IMAGE_FOO_NAME_SCHEMA, ['field' => self::IMAGE_FOO_NAME_SCHEMA_IDENTIFIERS]],
            [self::IMAGE_BAR_NAME_SCHEMA, ['field' => self::IMAGE_BAR_NAME_SCHEMA_IDENTIFIERS]],
        ]);
    }

    private function expectWarnings(
        int $count,
        string $contentTypeIdentifier,
        string $parameterName
    ): void {
        $this->logger
            ->expects(self::exactly($count))
            ->method('warning')
            ->with(
                self::anything(),
                self::callback(static fn (array $context): bool => $context['contentTypeIdentifier'] === $contentTypeIdentifier
                    && $context['parameterName'] === $parameterName)
            );
    }

    /**
     * @return iterable<array{
     *     TDamWidgetConfig,
     *     TRepositoryConfig,
     *     TContentTypeValueMap,
     *     TSchemaIdentifiersValueMap,
     * }>
     */
    public static function provideDataForTestGetConfig(): iterable
    {
        $imageContentType = self::createContentType(
            self::IMAGE_FOO_NAME_SCHEMA,
            [self::IMAGE_AGGREGATIONS['KeywordTermAggregation']['fieldDefinitionIdentifier']]
        );

        $loadContentTypeValueMap = [
            [self::FOLDER_CONTENT_TYPE_IDENTIFIER, [], self::createContentType(self::FOLDER_NAME_SCHEMA)],
            [self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER, [], $imageContentType],
            [self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER, [], self::createContentType(self::IMAGE_BAR_NAME_SCHEMA)],
        ];

        $extractSchemaIdentifiersValueMap = [
            [self::FOLDER_NAME_SCHEMA, ['field' => self::FOLDER_NAME_SCHEMA_IDENTIFIERS]],
            [self::IMAGE_FOO_NAME_SCHEMA, ['field' => self::IMAGE_FOO_NAME_SCHEMA_IDENTIFIERS]],
            [self::IMAGE_BAR_NAME_SCHEMA, ['field' => self::IMAGE_BAR_NAME_SCHEMA_IDENTIFIERS]],
        ];

        yield 'Legacy Search Engine - hide filters' => [
            self::getExpectedConfig(false),
            self::getRepositoryConfig('legacy'),
            $loadContentTypeValueMap,
            $extractSchemaIdentifiersValueMap,
        ];

        $expectedConfigForSolrAndElasticsearch = self::getExpectedConfig(true);

        yield 'Solr - show filters' => [
            $expectedConfigForSolrAndElasticsearch,
            self::getRepositoryConfig('solr'),
            $loadContentTypeValueMap,
            $extractSchemaIdentifiersValueMap,
        ];

        yield 'Elasticsearch - show filters' => [
            $expectedConfigForSolrAndElasticsearch,
            self::getRepositoryConfig('elasticsearch'),
            $loadContentTypeValueMap,
            $extractSchemaIdentifiersValueMap,
        ];
    }

    /**
     * @param array<string> $fieldDefinitionIdentifiers
     */
    private static function createContentType(
        string $nameSchema,
        array $fieldDefinitionIdentifiers = []
    ): ContentType {
        return new CoreContentType([
            'nameSchema' => $nameSchema,
            'fieldDefinitions' => new FieldDefinitionCollection(
                array_map(
                    static fn (string $identifier): FieldDefinition => new FieldDefinition(['identifier' => $identifier]),
                    $fieldDefinitionIdentifiers
                )
            ),
        ]);
    }

    /**
     * @phpstan-return TDamWidgetConfig
     */
    private static function getExpectedConfig(bool $showImageFilters): array
    {
        return [
            'image' => [
                'fieldDefinitionIdentifiers' => self::IMAGE_FIELD_DEFINITION_IDENTIFIERS,
                'contentTypeIdentifiers' => [
                    self::IMAGE_FOO_CONTENT_TYPE_IDENTIFIER,
                    self::IMAGE_BAR_CONTENT_TYPE_IDENTIFIER,
                ],
                'aggregations' => self::IMAGE_AGGREGATIONS,
                'showImageFilters' => $showImageFilters,
                'enableMultipleDownload' => true,
                'mappings' => self::IMAGE_MAPPINGS,
            ],
            'folder' => [
                'contentTypeIdentifier' => self::FOLDER_CONTENT_TYPE_IDENTIFIER,
                'nameSchemaIdentifiers' => self::FOLDER_NAME_SCHEMA_IDENTIFIERS,
            ],
        ];
    }

    /**
     * @phpstan-return TRepositoryConfig
     */
    private static function getRepositoryConfig(string $searchEngine): array
    {
        return [
            'engine' => 'foo',
            'connection' => 'some_connection',
            'search' => [
                'engine' => $searchEngine,
            ],
        ];
    }

    /**
     * @param array<array<string|array<string>|ContentType>> $valueMap
     */
    private function mockContentTypeServiceLoadContentTypeByIdentifier(array $valueMap): void
    {
        $this->contentTypeService
            ->method('loadContentTypeByIdentifier')
            ->willReturnMap($valueMap);
    }

    /**
     * @param array<array{string|array<string>}> $valueMap
     */
    private function mockSchemaIdentifierExtractorExtract(array $valueMap): void
    {
        $this->schemaIdentifierExtractor
            ->method('extract')
            ->willReturnMap($valueMap);
    }

    /**
     * @param array<string, string|array<string>> $config
     */
    private function mockRepositoryConfigurationProviderGetRepositoryConfig(array $config): void
    {
        $this->repositoryConfigurationProvider
            ->method('getRepositoryConfig')
            ->willReturn($config);
    }
}
