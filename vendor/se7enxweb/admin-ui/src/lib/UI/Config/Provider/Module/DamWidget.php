<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\UI\Config\Provider\Module;

use Ibexa\Bundle\Core\ApiLoader\Exception\InvalidSearchEngine;
use Ibexa\Contracts\AdminUi\UI\Config\ProviderInterface;
use Ibexa\Contracts\Core\Container\ApiLoader\RepositoryConfigurationProviderInterface;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\NameSchema\SchemaIdentifierExtractorInterface;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\Service\ResetInterface;

/**
 * @phpstan-type TConfig array{
 *     image: array{
 *         aggregations: array<string, array<string, string>>,
 *         mappings: array<
 *             string,
 *             array{
 *                 imageFieldIdentifier: string
 *             },
 *         >,
 *     },
 *     folder: array{
 *         contentTypeIdentifier: string,
 *     }
 * }
 * @phpstan-type TImageConfig array{
 *     fieldDefinitionIdentifiers: array<string>,
 *     contentTypeIdentifiers: array<string>,
 *     aggregations: array<string, array<string, string>>,
 *     showImageFilters: bool,
 *     enableMultipleDownload: bool,
 *     mappings: array<
 *         string,
 *         array{
 *             imageFieldIdentifier: string,
 *             nameSchemaIdentifiers: array<string>,
 *         }
 *     >,
 * }
 * @phpstan-type TFolderConfig array{
 *     contentTypeIdentifier: string,
 *     nameSchemaIdentifiers: array<string>
 * }
 */
final class DamWidget implements ProviderInterface, ResetInterface
{
    /** @var array<string, array<string, true>> Missing content types that are in the log, by parameter */
    private array $reportedContentTypes = [];

    /**
     * @phpstan-param TConfig $config
     */
    public function __construct(
        private readonly array $config,
        private readonly ContentTypeService $contentTypeService,
        private readonly RepositoryConfigurationProviderInterface $repositoryConfigurationProvider,
        private readonly SchemaIdentifierExtractorInterface $schemaIdentifierExtractor,
        private readonly LoggerInterface $logger = new NullLogger()
    ) {}

    public function reset(): void
    {
        $this->reportedContentTypes = [];
    }

    /**
     * @phpstan-return array{
     *     image: TImageConfig,
     *     folder: TFolderConfig
     * }
     */
    public function getConfig(): array
    {
        return [
            'image' => $this->getImageConfig(),
            'folder' => $this->getFolderConfig(),
        ];
    }

    /**
     * @phpstan-return TImageConfig
     */
    private function getImageConfig(): array
    {
        $imageConfig = [
            'showImageFilters' => $this->showImageFilters(),
            'aggregations' => [],
            'enableMultipleDownload' => extension_loaded('zip'),
        ];

        // The content type may not have the default fields; in that case, don't add the aggregations
        foreach ($this->config['image']['aggregations'] as $key => $aggregation) {
            try {
                $imageType = $this->contentTypeService->loadContentTypeByIdentifier(
                    $aggregation['contentTypeIdentifier']
                );
                if ($imageType->hasFieldDefinition($aggregation['fieldDefinitionIdentifier'])) {
                    $imageConfig['aggregations'][$key] = $aggregation;
                }
            } catch (NotFoundException $e) {
                $imageConfig['aggregations'][$key] = [];
            }
        }

        $mappings = [];
        $contentTypeIdentifiers = [];
        $fieldDefinitionIdentifiers = [];

        foreach ($this->config['image']['mappings'] as $contentTypeIdentifier => $mapping) {
            $contentType = $this->findContentType($contentTypeIdentifier, 'ibexa.dam_widget.image.mappings');
            if ($contentType === null) {
                continue;
            }

            $contentTypeIdentifiers[] = $contentTypeIdentifier;
            $fieldDefinitionIdentifiers[] = $mapping['imageFieldIdentifier'];
            $mappings[$contentTypeIdentifier] = $mapping;
            $mappings[$contentTypeIdentifier]['nameSchemaIdentifiers'] = $this->extractNameSchemaIdentifiers($contentType);
        }

        $imageConfig['mappings'] = $mappings;
        $imageConfig['contentTypeIdentifiers'] = $contentTypeIdentifiers;
        $imageConfig['fieldDefinitionIdentifiers'] = $fieldDefinitionIdentifiers;

        return $imageConfig;
    }

    /**
     * @phpstan-return TFolderConfig
     */
    private function getFolderConfig(): array
    {
        $contentTypeIdentifier = $this->config['folder']['contentTypeIdentifier'];
        $contentType = $this->findContentType(
            $contentTypeIdentifier,
            'ibexa.dam_widget.folder.content_type_identifier'
        );

        return [
            'contentTypeIdentifier' => $contentTypeIdentifier,
            'nameSchemaIdentifiers' => $contentType !== null
                ? $this->extractNameSchemaIdentifiers($contentType)
                : [],
        ];
    }

    /**
     * Every page of the administration has this configuration, so a missing content type must not stop it.
     */
    private function findContentType(
        string $contentTypeIdentifier,
        string $parameterName
    ): ?ContentType {
        try {
            return $this->contentTypeService->loadContentTypeByIdentifier($contentTypeIdentifier);
        } catch (NotFoundException $e) {
            if (!isset($this->reportedContentTypes[$parameterName][$contentTypeIdentifier])) {
                $this->reportedContentTypes[$parameterName][$contentTypeIdentifier] = true;
                $this->logger->warning(
                    'There is no content type "{contentTypeIdentifier}", which the parameter "{parameterName}" names.',
                    [
                        'contentTypeIdentifier' => $contentTypeIdentifier,
                        'parameterName' => $parameterName,
                        'exception' => $e,
                    ]
                );
            }

            return null;
        }
    }

    /**
     * @return array<string>
     */
    private function extractNameSchemaIdentifiers(ContentType $contentType): array
    {
        return $this->schemaIdentifierExtractor->extract($contentType->nameSchema)['field'] ?? [];
    }

    /**
     * @throws InvalidSearchEngine
     */
    private function showImageFilters(): bool
    {
        $config = $this->repositoryConfigurationProvider->getRepositoryConfig();

        return $config['search']['engine'] !== 'legacy';
    }
}
