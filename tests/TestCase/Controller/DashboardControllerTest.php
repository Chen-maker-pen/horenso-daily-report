<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\DashboardController;
use App\Test\TestCase\Traits\LoginTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DashboardController::class)]
class DashboardControllerTest extends TestCase
{
    use IntegrationTestTrait;
    use LoginTrait;

    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    /**
     * @return void
     */
    public function testGuestIsSentToLogin(): void
    {
        $this->get('/');

        $this->assertRedirectContains('/users/login');
    }

    /**
     * @return void
     */
    public function testInternDashboard(): void
    {
        $this->loginAs(4);
        $this->get('/');

        $this->assertResponseOk();
        $this->assertTemplate('intern');
        $this->assertResponseContains('Submitted this week');
    }

    /**
     * @return void
     */
    public function testMentorDashboard(): void
    {
        $this->loginAs(2);
        $this->get('/');

        $this->assertResponseOk();
        $this->assertTemplate('mentor');
        $this->assertResponseContains('Waiting for your review');
        $this->assertResponseContains('Aung Ko');
        $this->assertResponseNotContains('Yamada Kenji');
    }

    /**
     * @return void
     */
    public function testAdminDashboard(): void
    {
        $this->loginAs(1);
        $this->get('/');

        $this->assertResponseOk();
        $this->assertTemplate('admin');
        $this->assertResponseContains('Team overview');
        $this->assertResponseContains('Suzuki Yuki');
    }
}
