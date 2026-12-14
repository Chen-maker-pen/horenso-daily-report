<?php
declare(strict_types=1);

namespace App\Controller;

use App\Middleware\LocaleMiddleware;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;

/**
 * Language switcher (English / 日本語).
 */
class LanguageController extends AppController
{
    /**
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event Event.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        // The switcher is also on the login page.
        $this->Authentication->allowUnauthenticated(['change']);
    }

    /**
     * Save the chosen language: in the session for everyone, and in the
     * user's profile when logged in (so it follows them to other devices).
     *
     * @param string $language "en" or "ja".
     * @return \Cake\Http\Response|null
     */
    public function change(string $language): ?Response
    {
        // Changing your own language needs no permission check.
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        if (!isset(LocaleMiddleware::SUPPORTED[$language])) {
            throw new BadRequestException('Unsupported language.');
        }

        $this->request->getSession()->write(LocaleMiddleware::SESSION_KEY, $language);

        /** @var \App\Model\Entity\User|null $me */
        $me = $this->Authentication->getIdentity()?->getOriginalData();
        if ($me !== null) {
            $users = $this->fetchTable('Users');
            $user = $users->get($me->id);
            $user->set('locale', $language);
            $users->saveOrFail($user);
            // Refresh the identity stored in the session.
            $this->Authentication->setIdentity($user);
        }

        return $this->redirect($this->referer('/', true));
    }
}
