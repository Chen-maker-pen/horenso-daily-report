<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\LanguageController;
use App\Middleware\LocaleMiddleware;
use App\Test\TestCase\Traits\LoginTrait;
use Cake\I18n\I18n;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(LanguageController::class)]
#[CoversClass(LocaleMiddleware::class)]
class LanguageControllerTest extends TestCase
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
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        I18n::setLocale('en_US');
        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testGuestCanSwitchLanguageOnLoginPage(): void
    {
        $this->post('/language/ja');

        $this->assertRedirect('/');
        $this->assertSession('ja', LocaleMiddleware::SESSION_KEY);

        $this->session([LocaleMiddleware::SESSION_KEY => 'ja']);
        $this->get('/users/login');
        $this->assertResponseContains('ログイン');
        $this->assertResponseContains('<html lang="ja">');
    }

    /**
     * @return void
     */
    public function testLoggedInUserLanguageIsSaved(): void
    {
        $this->loginAs(4);
        $this->post('/language/ja');

        $this->assertSame('ja', $this->getTableLocator()->get('Users')->get(4)->locale);
    }

    /**
     * @return void
     */
    public function testUserWithJapaneseSettingSeesJapanese(): void
    {
        $users = $this->getTableLocator()->get('Users');
        $user = $users->get(2);
        $user->set('locale', 'ja');
        $users->saveOrFail($user);

        $this->loginAs(2);
        $this->get('/');

        $this->assertResponseOk();
        $this->assertResponseContains('こんにちは、Tanaka Hiroshi さん');
        $this->assertResponseContains('あなたのレビュー待ち');
    }

    /**
     * @return void
     */
    public function testValidationMessagesAreTranslated(): void
    {
        $this->session([LocaleMiddleware::SESSION_KEY => 'ja']);
        $this->post('/users/login', ['email' => 'aung@example.com', 'password' => 'wrong']);

        $this->assertResponseContains('メールアドレスまたはパスワードが正しくありません。');
    }

    /**
     * @return void
     */
    public function testUnsupportedLanguageIsRejected(): void
    {
        $this->post('/language/fr');

        $this->assertResponseCode(400);
    }

    /**
     * @return void
     */
    public function testGetIsNotAllowed(): void
    {
        $this->get('/language/ja');

        $this->assertResponseCode(405);
    }
}
