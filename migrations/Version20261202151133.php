<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202151133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE UNIQUE INDEX UNIQ_169E6FB95E237E06 ON course (name)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_COMMENT_USER_COURSE ON course_comment (user_id, course_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_ENROLLMENT_USER_COURSE ON enrollment (user_id, course_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1DD399505E237E06 ON news (name)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_169E6FB95E237E06 ON course');
        $this->addSql('DROP INDEX UNIQ_COMMENT_USER_COURSE ON course_comment');
        $this->addSql('DROP INDEX UNIQ_ENROLLMENT_USER_COURSE ON enrollment');
        $this->addSql('DROP INDEX UNIQ_1DD399505E237E06 ON news');
    }
}
