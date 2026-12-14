<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * Users used by the tests.
 *
 * 1 admin, 2 mentor (Tanaka), 3 mentor (Suzuki),
 * 4 intern of 2, 5 intern of 3, 6 inactive intern of 2.
 * Every password is `password123`.
 */
class UsersFixture extends TestFixture
{
    /**
     * @return void
     */
    public function init(): void
    {
        $hash = (new DefaultPasswordHasher())->hash('password123');
        $now = '2026-12-01 09:00:00';
        $rows = [
            [1, 'Admin User', 'admin@example.com', 'admin', null, true],
            [2, 'Tanaka Hiroshi', 'tanaka@example.com', 'mentor', null, true],
            [3, 'Suzuki Yuki', 'suzuki@example.com', 'mentor', null, true],
            [4, 'Aung Ko', 'aung@example.com', 'intern', 2, true],
            [5, 'Yamada Kenji', 'yamada@example.com', 'intern', 3, true],
            [6, 'Old Intern', 'old@example.com', 'intern', 2, false],
        ];

        $this->records = [];
        foreach ($rows as [$id, $name, $email, $role, $mentorId, $active]) {
            $this->records[] = [
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'password' => $hash,
                'role' => $role,
                'mentor_id' => $mentorId,
                'locale' => 'en',
                'active' => $active,
                'created' => $now,
                'modified' => $now,
            ];
        }

        parent::init();
    }
}
