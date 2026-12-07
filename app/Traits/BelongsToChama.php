<?php

namespace App\Traits;

use App\Models\Chama;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToChama
{
    public static function bootBelongsToChama(): void
    {
        // 1. Automatically filter all SELECT queries to the active chama
        static::addGlobalScope('chama', function (Builder $builder) {
            if ($chamaId = static::resolveActiveChamaId()) {
                $builder->where($builder->getModel()->getTable() . '.chama_id', $chamaId);
            }
        });

        // 2. Automatically set chama_id when creating a new record
        static::creating(function (Model $model) {
            if (empty($model->chama_id) && ($chamaId = static::resolveActiveChamaId())) {
                $model->chama_id = $chamaId;
            }
        });
    }

    /**
     * Resolve the active Chama ID from session or authenticated user.
     */
    protected static function resolveActiveChamaId(): ?int
    {
        // Check session first (useful if an admin switches between chamas)
        if (session()->has('active_chama_id')) {
            return (int) session('active_chama_id');
        }

        // Fallback to authenticated user's chama_id (if present on User or Borrower)
        if (auth()->check()) {
            $user = auth()->user();

            if (!empty($user->chama_id)) {
                return (int) $user->chama_id;
            }

            if (method_exists($user, 'borrower') && $user->borrower) {
                return (int) $user->borrower->chama_id;
            }
        }

        return null;
    }

    public function chama(): BelongsTo
    {
        return $this->belongsTo(Chama::class);
    }
}

