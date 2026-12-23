<?php

declare(strict_types=1);

namespace OCA\News\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version280600Date20261223120000 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();
        $table = $schema->getTable('news_feeds');

        if (!$table->hasColumn('refresh_interval')) {
            $table->addColumn('refresh_interval', 'integer', [
                'notnull' => true,
                'default' => 1,
                'unsigned' => true,
            ]);
        }

        return $schema;
    }
}
