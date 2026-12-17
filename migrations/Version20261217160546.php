<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217160546 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE penalty_registry (id INT AUTO_INCREMENT NOT NULL, race_name VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, date DATE NOT NULL, penalty_points INT DEFAULT NULL, fine_amount DOUBLE PRECISION DEFAULT NULL, pilot_id INT DEFAULT NULL, team_id INT DEFAULT NULL, INDEX IDX_BAD93838CE55439B (pilot_id), INDEX IDX_BAD93838296CD8AE (team_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE pilot (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(50) NOT NULL, last_name VARCHAR(150) NOT NULL, license_points INT DEFAULT 12 NOT NULL, start_date DATE NOT NULL, status VARCHAR(20) NOT NULL, team_id INT NOT NULL, INDEX IDX_8D1E5F52296CD8AE (team_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE team (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, engine VARCHAR(100) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE penalty_registry ADD CONSTRAINT FK_BAD93838CE55439B FOREIGN KEY (pilot_id) REFERENCES pilot (id)');
        $this->addSql('ALTER TABLE penalty_registry ADD CONSTRAINT FK_BAD93838296CD8AE FOREIGN KEY (team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE pilot ADD CONSTRAINT FK_8D1E5F52296CD8AE FOREIGN KEY (team_id) REFERENCES team (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE penalty_registry DROP FOREIGN KEY FK_BAD93838CE55439B');
        $this->addSql('ALTER TABLE penalty_registry DROP FOREIGN KEY FK_BAD93838296CD8AE');
        $this->addSql('ALTER TABLE pilot DROP FOREIGN KEY FK_8D1E5F52296CD8AE');
        $this->addSql('DROP TABLE penalty_registry');
        $this->addSql('DROP TABLE pilot');
        $this->addSql('DROP TABLE team');
        $this->addSql('DROP TABLE `user`');
    }
}
