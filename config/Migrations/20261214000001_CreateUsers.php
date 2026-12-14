<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Creates the `users` table.
 *
 * One table holds every role (admin / mentor / intern). An intern points to
 * their mentor through the self-referencing `mentor_id` column.
 */
class CreateUsers extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $this->table('users')
            ->addColumn('name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('password', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('role', 'string', ['limit' => 20, 'null' => false, 'default' => 'intern'])
            ->addColumn('mentor_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('locale', 'string', ['limit' => 5, 'null' => false, 'default' => 'en'])
            ->addColumn('active', 'boolean', ['null' => false, 'default' => true])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addIndex(['email'], ['unique' => true, 'name' => 'UNIQUE_USERS_EMAIL'])
            ->addIndex(['role'])
            ->addIndex(['mentor_id'])
            ->addForeignKey('mentor_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }
}
