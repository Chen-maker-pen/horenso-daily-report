<?php
declare(strict_types=1);

use Cake\I18n\DateTime;
use Migrations\BaseSeed;

/**
 * Demo users: 1 admin, 2 mentors, 4 interns.
 *
 * Every demo account uses the password `password123`.
 * This is demo data only; never use these accounts in production.
 */
class UsersSeed extends BaseSeed
{
    public const DEMO_PASSWORD = 'password123';

    /**
     * Run Method.
     *
     * @return void
     */
    public function run(): void
    {
        $now = DateTime::now()->format('Y-m-d H:i:s');
        // password_hash() with PASSWORD_DEFAULT is the same algorithm (bcrypt)
        // that CakePHP's DefaultPasswordHasher uses, so these users can log in
        // once authentication is added in Step 3.
        $hash = password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT);

        // [id, name, email, role, mentor_id, locale]
        $users = [
            [1, 'Admin User', 'admin@example.com', 'admin', null, 'en'],
            [2, 'Tanaka Hiroshi', 'tanaka@example.com', 'mentor', null, 'ja'],
            [3, 'Suzuki Yuki', 'suzuki@example.com', 'mentor', null, 'ja'],
            [4, 'Aung Ko', 'aung@example.com', 'intern', 2, 'en'],
            [5, 'Mya Thandar', 'mya@example.com', 'intern', 2, 'en'],
            [6, 'Yamada Kenji', 'yamada@example.com', 'intern', 3, 'ja'],
            [7, 'Lin Htet', 'lin@example.com', 'intern', 3, 'en'],
        ];

        $rows = [];
        foreach ($users as [$id, $name, $email, $role, $mentorId, $locale]) {
            $rows[] = [
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'password' => $hash,
                'role' => $role,
                'mentor_id' => $mentorId,
                'locale' => $locale,
                'active' => true,
                'created' => $now,
                'modified' => $now,
            ];
        }

        $this->table('users')->insert($rows)->save();
    }
}
