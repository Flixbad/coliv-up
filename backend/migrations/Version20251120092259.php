<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251120092259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE review (id INT AUTO_INCREMENT NOT NULL, property_id INT NOT NULL, tenant_id INT NOT NULL, rating NUMERIC(3, 2) NOT NULL, cleanliness_rating NUMERIC(3, 2) NOT NULL, location_rating NUMERIC(3, 2) NOT NULL, value_rating NUMERIC(3, 2) NOT NULL, comment LONGTEXT NOT NULL, photos JSON DEFAULT NULL, owner_response LONGTEXT DEFAULT NULL, owner_response_date DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', approved TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_794381C6549213EC (property_id), INDEX IDX_794381C69033212A (tenant_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C6549213EC FOREIGN KEY (property_id) REFERENCES property (id)');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C69033212A FOREIGN KEY (tenant_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C6549213EC');
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C69033212A');
        $this->addSql('DROP TABLE review');
    }
}
