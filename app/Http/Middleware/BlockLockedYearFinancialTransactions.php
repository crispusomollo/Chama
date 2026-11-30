<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\FinancialYearState;
use Symfony\Component\HttpFoundation\Response;

class BlockLockedYearFinancialTransactions
{
    /**
     * Intercept and reject transaction requests attempting to modify locked historical financial years.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Isolate target transaction execution date from input payload
        $targetDateRaw = $request->input('transaction_date') 
                       ?? $request->input('expense_date') 
                       ?? $request->input('loan_date') 
                       ?? now()->format('Y-m-d');

        try {
            $targetYear = \Carbon\Carbon::parse($targetDateRaw)->format('Y');
            
            // 2. Query structural configuration tables to check if year is locked
            $isLocked = FinancialYearState::where('calendar_year', $targetYear)
                ->where('status', 'locked_closed')
                ->exists();

            if ($isLocked) {
                $errorMessage = "🛑 PERIOD LOCKOUT ERROR: Operation aborted. The financial year calendar [{$targetYear}] has been officially closed and audit-locked by the board. Back-dated record adjustments are completely disabled.";

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => $errorMessage
                    ], Response::HTTP_FORBIDDEN);
                }

                return redirect()->back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            // Fall through gracefully if dates are un-parsable
        }

        return $next($request);
    }
}

