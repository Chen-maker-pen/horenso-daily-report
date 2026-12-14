<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Model\Entity\User;
use Cake\Http\ServerRequest;
use Cake\I18n\I18n;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Chooses the UI language for each request.
 *
 * Order of priority:
 * 1. The logged-in user's saved setting (users.locale)
 * 2. The language chosen on the login page (stored in the session)
 * 3. The browser's Accept-Language header
 * 4. English
 *
 * Must run after AuthenticationMiddleware, so the identity is available.
 */
class LocaleMiddleware implements MiddlewareInterface
{
    public const SESSION_KEY = 'Config.language';

    /**
     * Short code => ICU locale used by CakePHP.
     *
     * @var array<string, string>
     */
    public const SUPPORTED = [
        'en' => 'en_US',
        'ja' => 'ja_JP',
    ];

    /**
     * @param \Psr\Http\Message\ServerRequestInterface $request Request.
     * @param \Psr\Http\Server\RequestHandlerInterface $handler Next handler.
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $language = $this->detect($request);
        I18n::setLocale(self::SUPPORTED[$language]);

        return $handler->handle($request->withAttribute('language', $language));
    }

    /**
     * @param \Psr\Http\Message\ServerRequestInterface $request Request.
     * @return string Short language code, e.g. "ja".
     */
    public function detect(ServerRequestInterface $request): string
    {
        $identity = $request->getAttribute('identity');
        $user = $identity?->getOriginalData();
        if ($user instanceof User && isset(self::SUPPORTED[$user->locale])) {
            return $user->locale;
        }

        if ($request instanceof ServerRequest) {
            $fromSession = $request->getSession()->read(self::SESSION_KEY);
            if (is_string($fromSession) && isset(self::SUPPORTED[$fromSession])) {
                return $fromSession;
            }
        }

        // e.g. "ja,en-US;q=0.9,en;q=0.8" -> "ja"
        $header = $request->getHeaderLine('Accept-Language');
        foreach (explode(',', $header) as $part) {
            $code = strtolower(substr(trim($part), 0, 2));
            if (isset(self::SUPPORTED[$code])) {
                return $code;
            }
        }

        return 'en';
    }
}
