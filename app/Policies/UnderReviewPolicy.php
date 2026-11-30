<?php

namespace App\Policies;

use App\Models\UnderReview;
use App\Models\User;

class UnderReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('UnderReview.Show');
    }

    public function view(User $user, UnderReview $underReview): bool
    {
        return $underReview->userCanView($user)
            && $user->can('UnderReview.Show');
    }

    public function accept(User $user, UnderReview $underReview): bool
    {
        return $underReview->userCanView($user)
            && $user->can('UnderReview.Show')
            && ! (bool) $underReview->is_discharged
            && ! $underReview->processed_by;
    }

    public function complete(User $user, UnderReview $underReview): bool
    {
        if (! $underReview->userCanView($user) || (bool) $underReview->is_discharged) {
            return false;
        }

        if ($user->can('UnderReview.Edit')) {
            return true;
        }

        return $user->can('UnderReview.Show')
            && (int) $underReview->processed_by === (int) $user->id;
    }
}
