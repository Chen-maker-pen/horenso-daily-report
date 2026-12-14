<?php
declare(strict_types=1);

namespace App\Test\TestCase\Traits;

/**
 * Helper for integration tests: pretend a fixture user is logged in by
 * putting them in the session, exactly where the Session authenticator looks.
 */
trait LoginTrait
{
    /**
     * @param int $userId Id from UsersFixture.
     * @return void
     */
    protected function loginAs(int $userId): void
    {
        $user = $this->getTableLocator()->get('Users')->get($userId);
        $this->session(['Auth' => $user]);
    }
}
