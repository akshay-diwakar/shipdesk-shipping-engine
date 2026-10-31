<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class SellerShipmentScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     * Design decision: Automatically restricts queries to the authenticated seller's data.
     * Admins are exempted from this scope to allow cross-tenant platform visibility.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && $user->role === 'seller') {
                $builder->where($model->getTable() . '.seller_id', $user->id);
            }
        }
    }
}
