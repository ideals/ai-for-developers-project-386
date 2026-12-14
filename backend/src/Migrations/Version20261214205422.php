<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214205422 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(
            'CREATE TABLE meeting (id INT AUTO_INCREMENT NOT NULL, start DATETIME NOT NULL, `end` DATETIME NOT NULL, guest_name VARCHAR(100) NOT NULL, guest_email VARCHAR(255) NOT NULL, meeting_type_id INT NOT NULL, INDEX IDX_F515E1395D9EC41E (meeting_type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'ALTER TABLE meeting ADD CONSTRAINT FK_F515E1395D9EC41E FOREIGN KEY (meeting_type_id) REFERENCES meeting_type (id)',
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE meeting DROP FOREIGN KEY FK_F515E1395D9EC41E');
        $this->addSql('DROP TABLE meeting');
    }
}
