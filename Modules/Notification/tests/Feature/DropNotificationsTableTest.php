<?php

namespace Modules\Notification\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Plus de table `notifications` (contrat 2026-12-09-sans-notifications) : supprimée sans reprise ; le retour arrière
 * la recrée, vide.
 */
class DropNotificationsTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_notifications_table_is_gone_and_rolling_back_recreates_it_empty(): void
    {
        $this->assertFalse(Schema::hasTable('notifications'));

        $migration = require module_path('Notification', 'database/migrations/2026_12_21_100000_drop_notifications_table.php');
        $migration->down();
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertTrue(Schema::hasColumns('notifications', ['id', 'type', 'notifiable_type', 'notifiable_id', 'user_id', 'thread', 'data', 'read_at']));

        $migration->up();
        $this->assertFalse(Schema::hasTable('notifications'));
    }
}
