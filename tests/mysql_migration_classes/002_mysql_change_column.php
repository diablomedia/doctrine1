<?php

class MysqlChangeColumn extends Doctrine_Migration_Base
{
    public function up(): void
    {
        $this->renameColumn('migration_test', 'field2', 'field3');
    }

    public function down(): void
    {
        $this->renameColumn('migration_test', 'field3', 'field2');
    }
}
