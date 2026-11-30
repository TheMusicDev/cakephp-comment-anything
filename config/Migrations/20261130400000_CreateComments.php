<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateComments extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('comments')
            ->addColumn('foreign_type', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('foreign_key', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('parent_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('name', 'string', ['limit' => 100, 'null' => false, 'default' => ''])
            ->addColumn('email', 'string', ['limit' => 254, 'null' => false, 'default' => ''])
            ->addColumn('body', 'text', ['null' => false])
            ->addColumn('state', 'string', ['limit' => 12, 'null' => false])
            ->addColumn('held', 'boolean', ['null' => false, 'default' => true])
            ->addColumn('is_owner', 'boolean', ['null' => false, 'default' => false])
            ->addColumn('token', 'string', ['limit' => 64, 'null' => true, 'default' => null])
            ->addColumn('ip_hash', 'string', ['limit' => 64, 'null' => false, 'default' => ''])
            ->addColumn('confirmed', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addIndex(['foreign_type', 'foreign_key'])
            ->addIndex(['state', 'created'])
            ->addIndex(['token'], ['unique' => true])
            ->addIndex(['ip_hash', 'created'])
            ->addIndex(['email', 'created'])
            ->create();
    }
}
