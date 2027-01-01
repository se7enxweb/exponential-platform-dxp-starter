<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\DoctrineMigrations\Integration;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\SchemaConfig;
use Ibexa\Tests\DoctrineMigrations\Integration\Fixtures\Migration\CreateWithOptions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tables made by a migration get the charset and collation the site has set, like the tables the installer makes from
 * a schema. The installer cannot do it in every case.
 */
final class TableOptionsTest extends IntegrationTestCase
{
    /**
     * @param array<string, string>|null $options
     */
    #[DataProvider('provideOptions')]
    public function testTableOptions(?array $options, string $expectedCollation, bool $installerFollows): void
    {
        $this->useSite([CreateWithOptions::class], tableOptions: $options);
        $connection = $this->getConnection();
        if (!$connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            self::markTestSkipped('Only MySQL and MariaDB have table options.');
        }

        [$exitCode, $output] = $this->platform('migrate');
        self::assertSame(0, $exitCode, $output);

        self::assertSame([$expectedCollation, $expectedCollation], $this->getCollations('test_options'));

        if (!$installerFollows || $options === null) {
            return;
        }

        $connection = $this->getConnection();
        $config = new SchemaConfig();
        $config->setDefaultTableOptions($options);
        $schema = new Schema([], [], $config);
        $schema->createTable('test_reference')->addColumn('name', 'string', ['length' => 50]);
        foreach ($schema->toSql($connection->getDatabasePlatform()) as $statement) {
            $connection->executeStatement($statement);
        }
        self::assertSame($this->getCollations('test_reference'), $this->getCollations('test_options'));
    }

    /**
     * @return iterable<string, array{array<string, string>|null, string, bool}>
     */
    public static function provideOptions(): iterable
    {
        yield 'no setting' => [null, 'utf8mb4_unicode_520_ci', false];
        yield 'charset and collation' => [
            ['charset' => 'latin1', 'collation' => 'latin1_german2_ci'],
            'latin1_german2_ci',
            true,
        ];
        yield 'charset and collate' => [
            ['charset' => 'latin1', 'collate' => 'latin1_german2_ci'],
            'latin1_german2_ci',
            true,
        ];
        // DBAL adds the charset utf8 here, which the server refuses.
        yield 'collation only' => [['collation' => 'latin1_german1_ci'], 'latin1_german1_ci', false];
        yield 'charset only' => [['charset' => 'utf8mb4'], 'utf8mb4_unicode_ci', true];
    }

    /**
     * @return array{mixed, mixed} collation of the table and of its column "name"
     */
    private function getCollations(string $table): array
    {
        $connection = $this->getConnection();

        return [
            $connection->fetchOne(
                'SELECT table_collation FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                [$table],
            ),
            $connection->fetchOne(
                'SELECT collation_name FROM information_schema.columns'
                . ' WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, 'name'],
            ),
        ];
    }
}
