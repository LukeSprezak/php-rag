<?php

declare(strict_types=1);

namespace App\Tests\Integration\Knowledge;

use App\Knowledge\Application\Dto\DocumentDto;
use App\Knowledge\Application\ReadModel\DocumentReader;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Tests\Integration\DatabaseTestCase;

final class DbalDocumentReaderTest extends DatabaseTestCase
{
    public function testDocumentsAreReadNewestFirst(): void
    {
        $older = $this->saveDocument('starszy.pdf');
        $newer = $this->saveDocument('nowszy.pdf');
        $newer->markFailed('The PDF could not be read.');
        self::getContainer()->get(DocumentRepositoryInterface::class)->save($newer);

        self::assertEquals([
            new DocumentDto($newer->id->toRfc4122(), 'nowszy.pdf', 'failed', 'The PDF could not be read.', '2026-12-31T10:00:00+00:00'),
            new DocumentDto($older->id->toRfc4122(), 'starszy.pdf', 'uploaded', null, '2026-12-31T10:00:00+00:00'),
        ], self::getContainer()->get(DocumentReader::class)->findAll());
    }
}
