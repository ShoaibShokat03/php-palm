<?php

use App\Database\Db;
use App\Database\Seeder;

/**
 * Default data for a new project: one admin user, added only when the users table is empty.
 * Run with: php app/scripts/palm.php db:seed
 *
 * The admin has no password. Set one before you add a login page, for example:
 *   UPDATE users SET password = '<password_hash() output>' WHERE email = 'admin@example.com';
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $db = new Db();
        $count = (int)($db->query('SELECT COUNT(*) AS c FROM users')->fetch_assoc()['c'] ?? 0);
        if ($count > 0) {
            echo "  users table already has data, nothing added\n";
            return;
        }

        $db->prepare(
            'INSERT INTO users (role, name, email, gender, note) VALUES (?, ?, ?, ?, ?)',
            ['admin', 'Admin', 'admin@example.com', '', 'Default admin created by PHP Palm setup']
        );
        echo "  Added admin user admin@example.com\n";
    }
}
