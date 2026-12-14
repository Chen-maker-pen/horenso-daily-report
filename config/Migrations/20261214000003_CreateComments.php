<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Creates the `comments` table: the mentor / intern discussion under a report.
 */
class CreateComments extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $this->table('comments')
            ->addColumn('daily_report_id', 'integer', ['null' => false])
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('body', 'text', ['null' => false])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addIndex(['daily_report_id'])
            ->addIndex(['user_id'])
            ->addForeignKey('daily_report_id', 'daily_reports', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }
}
