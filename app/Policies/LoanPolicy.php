<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->role === 'member';
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $loan->recorded_by === $user->id)
            || ($user->role === 'member' && $loan->member_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function return(User $user, Loan $loan): bool
    {
        return ! $loan->returned_at && $user->isLibrarian();
    }
}
