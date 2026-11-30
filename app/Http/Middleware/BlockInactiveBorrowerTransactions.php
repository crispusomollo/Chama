<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Borrower;
use Symfony\Component\HttpFoundation\Response;

class BlockInactiveBorrowerTransactions
{
    /**
     * Handle an incoming request and block processing if targeting an inactive/exited member profile.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Isolate potential parameter identifiers from the request body keys payload
        $borrowerId = $request->input('borrower_id') 
                   ?? $request->input('member_id') 
                   ?? $request->route('id');

        if ($borrowerId) {
            // 2. Query the master directory records row
            $borrower = Borrower::find($borrowerId);

            if ($borrower && strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
                $errorMessage = "🛑 SECURITY INTERCEPT LOCKOUT: Operation aborted. Profile file [{$borrower->firstname} {$borrower->lastname}] has been formally liquidated and marked INACTIVE. Data updates are restricted to preserve historical audit trails.";

                // Return a clean asynchronous JSON object vector array if requested via API calls
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => $errorMessage
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }

                // Fall back onto a standard session redirect error flash layout message if sent from standard UI desks
                return redirect()->back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }
        }

        return $next($request);
    }
}

