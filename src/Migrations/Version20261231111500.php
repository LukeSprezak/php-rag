<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231111500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table answer_statistics';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE answer_statistics (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                outcome VARCHAR(20) NOT NULL,
                search_ms INT NOT NULL,
                first_text_ms INT,
                total_ms INT NOT NULL,
                prompt_tokens INT,
                completion_tokens INT,
                truncated BOOLEAN NOT NULL
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE answer_statistics');
    }
}
