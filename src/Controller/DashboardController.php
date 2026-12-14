<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;

/**
 * Home dashboard. Shows a different page for each role.
 */
class DashboardController extends AppController
{
    /**
     * @param \App\Service\DashboardService $dashboard Injected by the DI container.
     * @return void
     */
    public function index(DashboardService $dashboard): void
    {
        // Every logged-in user has a dashboard, so there is no resource to
        // authorize here. The service limits every query to what the role
        // may see, using the same rules as the policies.
        $this->Authorization->skipAuthorization();

        /** @var \App\Model\Entity\User $me */
        $me = $this->Authentication->getIdentity()?->getOriginalData();

        $this->set('statuses', [
            'draft' => __('Draft'),
            'submitted' => __('Submitted'),
            'needs_revision' => __('Needs revision'),
            'reviewed' => __('Reviewed'),
        ]);

        if ($me->isAdmin()) {
            $this->set($dashboard->forAdmin());
            $this->viewBuilder()->setTemplate('admin');
        } elseif ($me->isMentor()) {
            $this->set($dashboard->forMentor($me));
            $this->viewBuilder()->setTemplate('mentor');
        } else {
            $this->set($dashboard->forIntern($me));
            $this->viewBuilder()->setTemplate('intern');
        }
    }
}
