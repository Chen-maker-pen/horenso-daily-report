<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Comment;
use Authorization\IdentityInterface;

/**
 * Rules for one comment. Adding a comment is decided by
 * DailyReportPolicy::canComment(), because it depends on the report.
 */
class CommentPolicy
{
    /**
     * Authors may delete their own comment within 15 minutes
     * (to fix a typo), but not rewrite the history later.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\Comment $comment Comment.
     * @return bool
     */
    public function canDelete(IdentityInterface $identity, Comment $comment): bool
    {
        /** @var \App\Model\Entity\User $me */
        $me = $identity->getOriginalData();

        return $comment->user_id === $me->id
            && $comment->created->wasWithinLast('15 minutes');
    }
}
