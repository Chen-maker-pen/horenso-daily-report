<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\DailyReport;
use App\Model\Entity\User;
use App\Service\ReportReviewService;
use Cake\Http\Response;
use Cake\I18n\Date;
use DomainException;

/**
 * DailyReports Controller: the Ho-Ren-So (報連相) report itself.
 *
 * @property \App\Model\Table\DailyReportsTable $DailyReports
 */
class DailyReportsController extends AppController
{
    /**
     * Report list. Rows depend on the role (DailyReportsTablePolicy::scopeIndex),
     * then the search form narrows them further (DailyReportsTable::findSearch).
     *
     * @return void
     */
    public function index(): void
    {
        $this->Authorization->authorize($this->DailyReports, 'index');
        $me = $this->currentUser();

        $filters = $this->request->getQueryParams();
        $query = $this->DailyReports
            ->find('search', filters: $filters)
            ->contain(['Users']);
        $query = $this->Authorization->applyScope($query, 'index');

        $reports = $this->paginate($query, [
            'limit' => 15,
            'sortableFields' => ['report_date', 'status', 'work_hours', 'condition_score', 'Users.name'],
            'order' => ['DailyReports.report_date' => 'DESC', 'DailyReports.id' => 'DESC'],
        ]);

        // Mentors and admins can filter by intern; interns only see themselves.
        $interns = [];
        if (!$me->isIntern()) {
            $internQuery = $this->fetchTable('Users')
                ->find('list')
                ->where(['Users.role' => User::ROLE_INTERN])
                ->orderBy(['Users.name' => 'ASC']);
            if ($me->isMentor()) {
                $internQuery->where(['Users.mentor_id' => $me->id]);
            }
            $interns = $internQuery->all()->toArray();
        }

        $this->set(compact('reports', 'filters', 'interns'));
        $this->set('statuses', $this->statusLabels());
    }

    /**
     * @param string|null $id Report id.
     * @return void
     */
    public function view(?string $id = null): void
    {
        $report = $this->DailyReports->get($id, contain: ['Users', 'Reviewers', 'Comments.Users']);
        $this->Authorization->authorize($report);

        $newComment = $this->fetchTable('Comments')->newEmptyEntity();
        $this->set(compact('report', 'newComment'));
        $this->set('statuses', $this->statusLabels());
    }

    /**
     * Write today's report. "Save draft" keeps it private, "Submit" sends it
     * to the mentor.
     *
     * @return \Cake\Http\Response|null
     */
    public function add(): ?Response
    {
        $report = $this->DailyReports->newEmptyEntity();
        $this->Authorization->authorize($report);

        if ($this->request->is('post')) {
            $report = $this->DailyReports->patchEntity($report, $this->request->getData());
            // Set by code, never from the request: who wrote it and its status.
            $report->user_id = $this->currentUser()->id;
            $report->status = DailyReport::STATUS_DRAFT;
            if ($this->wantsSubmit()) {
                $report->markSubmitted();
            }

            if ($this->DailyReports->save($report)) {
                $this->Flash->success($report->status === DailyReport::STATUS_SUBMITTED
                    ? __('Your report has been submitted to your mentor.')
                    : __('Your report has been saved as a draft.'));

                return $this->redirect(['action' => 'view', $report->id]);
            }
            $this->Flash->error(__('The report could not be saved. Please check the form.'));
        } else {
            $report->report_date = Date::today();
            $report->work_hours = 8;
            $report->condition_score = 3;
        }

        $this->set(compact('report'));
        $this->set('priorities', $this->priorityLabels());

        return null;
    }

    /**
     * @param string|null $id Report id.
     * @return \Cake\Http\Response|null
     */
    public function edit(?string $id = null): ?Response
    {
        $report = $this->DailyReports->get($id);
        $this->Authorization->authorize($report);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $report = $this->DailyReports->patchEntity($report, $this->request->getData());
            if ($this->wantsSubmit() && $report->isSubmittable()) {
                $report->markSubmitted();
            }

            if ($this->DailyReports->save($report)) {
                $this->Flash->success(__('The report has been updated.'));

                return $this->redirect(['action' => 'view', $report->id]);
            }
            $this->Flash->error(__('The report could not be saved. Please check the form.'));
        }

        $this->set(compact('report'));
        $this->set('priorities', $this->priorityLabels());

        return null;
    }

    /**
     * Submit a draft (or a report sent back for revision) from the view page.
     *
     * @param string|null $id Report id.
     * @return \Cake\Http\Response|null
     */
    public function submit(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post']);
        $report = $this->DailyReports->get($id);
        $this->Authorization->authorize($report);

        $report->markSubmitted();
        if ($this->DailyReports->save($report)) {
            $this->Flash->success(__('Your report has been submitted to your mentor.'));
        } else {
            $this->Flash->error(__('The report could not be submitted.'));
        }

        return $this->redirect(['action' => 'view', $report->id]);
    }

    /**
     * Mentor review: approve, or send back with a comment.
     *
     * The ReportReviewService is injected by the DI container
     * (see Application::services()).
     *
     * @param \App\Service\ReportReviewService $reviewService Review service.
     * @param string|null $id Report id.
     * @return \Cake\Http\Response|null
     */
    public function review(ReportReviewService $reviewService, ?string $id = null): ?Response
    {
        $this->request->allowMethod(['post']);
        $report = $this->DailyReports->get($id, contain: ['Users']);
        $this->Authorization->authorize($report);

        $decision = (string)$this->request->getData('decision');
        $comment = (string)$this->request->getData('comment', '');

        try {
            if ($decision === 'approve') {
                $ok = $reviewService->approve($report, $this->currentUser(), $comment);
                $message = __('The report has been marked as reviewed.');
            } elseif ($decision === 'revise') {
                $ok = $reviewService->requestRevision($report, $this->currentUser(), $comment);
                $message = __('The report has been sent back for revision.');
            } else {
                $ok = false;
                $message = '';
            }
        } catch (DomainException $e) {
            $this->Flash->error($e->getMessage());

            return $this->redirect(['action' => 'view', $report->id]);
        }

        if ($ok) {
            $this->Flash->success($message);
        } else {
            $this->Flash->error(__('The review could not be saved.'));
        }

        return $this->redirect(['action' => 'view', $report->id]);
    }

    /**
     * Mentor marks the consult (相談) as answered.
     *
     * @param \App\Service\ReportReviewService $reviewService Review service.
     * @param string|null $id Report id.
     * @return \Cake\Http\Response|null
     */
    public function resolveConsult(ReportReviewService $reviewService, ?string $id = null): ?Response
    {
        $this->request->allowMethod(['post']);
        $report = $this->DailyReports->get($id, contain: ['Users']);
        $this->Authorization->authorize($report);

        if ($reviewService->resolveConsult($report)) {
            $this->Flash->success(__('The consult has been marked as resolved.'));
        } else {
            $this->Flash->error(__('The consult could not be updated.'));
        }

        return $this->redirect(['action' => 'view', $report->id]);
    }

    /**
     * Delete a draft.
     *
     * @param string|null $id Report id.
     * @return \Cake\Http\Response|null
     */
    public function delete(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $report = $this->DailyReports->get($id);
        $this->Authorization->authorize($report);

        if ($this->DailyReports->delete($report)) {
            $this->Flash->success(__('The draft has been deleted.'));
        } else {
            $this->Flash->error(__('The draft could not be deleted.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Did the user press the "Submit" button (instead of "Save draft")?
     *
     * @return bool
     */
    private function wantsSubmit(): bool
    {
        return $this->request->getData('intent') === 'submit';
    }

    /**
     * @return \App\Model\Entity\User
     */
    private function currentUser(): User
    {
        /** @var \App\Model\Entity\User $user */
        $user = $this->Authentication->getIdentity()?->getOriginalData();

        return $user;
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            DailyReport::STATUS_DRAFT => __('Draft'),
            DailyReport::STATUS_SUBMITTED => __('Submitted'),
            DailyReport::STATUS_NEEDS_REVISION => __('Needs revision'),
            DailyReport::STATUS_REVIEWED => __('Reviewed'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function priorityLabels(): array
    {
        return [
            DailyReport::PRIORITY_LOW => __('Low'),
            DailyReport::PRIORITY_NORMAL => __('Normal'),
            DailyReport::PRIORITY_URGENT => __('Urgent'),
        ];
    }
}
