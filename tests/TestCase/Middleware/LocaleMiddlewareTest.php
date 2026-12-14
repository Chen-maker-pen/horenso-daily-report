<?php
declare(strict_types=1);

namespace App\Test\TestCase\Middleware;

use App\Middleware\LocaleMiddleware;
use App\Model\Entity\User;
use Cake\Http\ServerRequest;
use Cake\Http\Session;
use Cake\I18n\I18n;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(LocaleMiddleware::class)]
class LocaleMiddlewareTest extends TestCase
{
    /**
     * @return void
     */
    protected function tearDown(): void
    {
        I18n::setLocale('en_US');
        parent::tearDown();
    }

    /**
     * @param string $acceptLanguage Accept-Language header.
     * @param string|null $sessionLanguage Language stored in the session.
     * @param string|null $userLocale Logged-in user's locale.
     * @return \Cake\Http\ServerRequest
     */
    private function request(string $acceptLanguage = '', ?string $sessionLanguage = null, ?string $userLocale = null): ServerRequest
    {
        $session = new Session();
        if ($sessionLanguage !== null) {
            $session->write(LocaleMiddleware::SESSION_KEY, $sessionLanguage);
        }
        $request = new ServerRequest([
            'session' => $session,
            'environment' => ['HTTP_ACCEPT_LANGUAGE' => $acceptLanguage],
        ]);
        if ($userLocale !== null) {
            $user = new User();
            $user->patch(['id' => 1, 'locale' => $userLocale], ['guard' => false]);
            $request = $request->withAttribute('identity', $user);
        }

        return $request;
    }

    /**
     * @return void
     */
    public function testDefaultsToEnglish(): void
    {
        $this->assertSame('en', (new LocaleMiddleware())->detect($this->request()));
    }

    /**
     * @return void
     */
    public function testUsesBrowserLanguage(): void
    {
        $middleware = new LocaleMiddleware();

        $this->assertSame('ja', $middleware->detect($this->request('ja-JP,ja;q=0.9,en;q=0.8')));
        $this->assertSame('en', $middleware->detect($this->request('fr-FR,en;q=0.5')));
        $this->assertSame('en', $middleware->detect($this->request('fr-FR,de')), 'unsupported falls back');
    }

    /**
     * @return void
     */
    public function testSessionBeatsBrowser(): void
    {
        $this->assertSame('en', (new LocaleMiddleware())->detect($this->request('ja', 'en')));
    }

    /**
     * @return void
     */
    public function testUserSettingBeatsEverything(): void
    {
        $this->assertSame('ja', (new LocaleMiddleware())->detect($this->request('en', 'en', 'ja')));
    }
}
