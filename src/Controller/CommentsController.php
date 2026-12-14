<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

/**
 * Comments Controller: the discussion under a daily report.
 *
 * @property \App\Model\Table\CommentsTable $Comments
 */
class CommentsController extends AppController
{
    /**
     * Add a comment to a report. Who may comment is decided by
     * DailyReportPolicy::canComment().
     *
     * @param string|null $reportId Daily report id.
     * @return \Cake\Http\Response|null
     */
    public function add(?string $reportId = null): ?Response
    {
        $this->request->allowMethod(['post']);
        /** @var \App\Model\Entity\DailyReport $report */
        $report = $this->fetchTable('DailyReports')->get($reportId, contain: ['Users']);
        $this->Authorization->authorize($report, 'comment');

        $comment = $this->Comments->newEntity($this->request->getData());
        $comment->daily_report_id = $report->id;
        /** @var \App\Model\Entity\User $me */
        $me = $this->Authentication->getIdentity()?->getOriginalData();
        $comment->user_id = $me->id;

        if ($this->Comments->save($comment)) {
            $this->Flash->success(__('Your comment has been posted.'));
        } else {
            $errors = $comment->getError('body');
            $this->Flash->error($errors ? (string)current($errors) : __('The comment could not be saved.'));
        }

        return $this->redirect(['controller' => 'DailyReports', 'action' => 'view', $report->id, '#' => 'comments']);
    }

    /**
     * @param string|null $id Comment id.
     * @return \Cake\Http\Response|null
     */
    public function delete(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $comment = $this->Comments->get($id);
        $this->Authorization->authorize($comment);

        if ($this->Comments->delete($comment)) {
            $this->Flash->success(__('Your comment has been deleted.'));
        } else {
            $this->Flash->error(__('The comment could not be deleted.'));
        }

        return $this->redirect([
            'controller' => 'DailyReports',
            'action' => 'view',
            $comment->daily_report_id,
            '#' => 'comments',
        ]);
    }
}
