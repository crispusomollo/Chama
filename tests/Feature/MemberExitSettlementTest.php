<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class MemberExitSettlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_member_exit_liquidation_and_balances_ledgers_to_zero()
    {
        // 1. Arrange: Setup auth user manually matching fundamental columns
        $admin = User::create([
            'name' => 'Admin Officer',
            'email' => 'admin@chama.test',
            'password' => Hash::make('password'),
        ]);

        // Setup the exiting chama member matching your exact database schema parameters
        // Use the factory, which includes the required chama_id automatically
        $borrower = Borrower::factory()->create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'contact_no' => '0700000000',
            'borrower_status' => 'active',
        ]);

        $memberId = $borrower->id;

        // 2. Setup financial records: Add accumulated savings (Shares & Insurance)
        ShareLedger::create([
            'borrower_id' => $memberId,
            'transaction_type' => 'deposit',
            'description' => 'Savings Deposit',
            'credit' => 15000.00,
            'debit' => 0,
            'balance' => 15000.00,
            'transaction_date' => now()->format('Y-m-d')
        ]);

        InsuranceLedger::create([
            'borrower_id' => $memberId,
            'transaction_type' => 'welfare_contribution',
            'description' => 'Welfare Contribution',
            'credit' => 2000.00,
            'debit' => 0,
            'balance' => 2000.00,
            'transaction_date' => now()->format('Y-m-d')
        ]);

        // 3. Setup liabilities: Add an active outstanding loan with a penalty fine
        $loan = Loan::create([
            'borrower_id' => $memberId,
            'loan_status' => 'active',
            'principal_amount' => 10000.00,
            'balance' => 4000.00,
            'outstanding_balance' => 4000.00,
            'penalty_amount' => 1000.00
        ]);

        // 4. Seed group central funding reserves pool vault with enough liquidity
        DB::table('loan_reserves')->insert([
            'type' => 'funding_deposit',
            'description' => 'Initial Base Bank Reserves Pool',
            'debit' => 0,
            'credit' => 50000.00,
            'balance' => 50000.00,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // 5. Act: Execute the multi-ledger transaction settlement sequence via endpoint
        $response = $this->actingAs($admin)
            ->post(route('borrowers.exit.confirm', $memberId), [
                'payout_channel' => 'MPESA',
                'exit_reason_minutes' => 'Official board resolution document approval meeting minutes reference #882.'
            ]);

        // 6. Assertions: Verify application redirects successfully
        $response->assertRedirect(route('borrowers.master_register'));

        // ASSERTION A: Active running loan balance must be fully cleared to 0
        $updatedLoan = Loan::find($loan->id);
        $this->assertEquals(0.00, $updatedLoan->balance);
        $this->assertEquals(0.00, $updatedLoan->penalty_amount);
        $this->assertEquals('completed', $updatedLoan->loan_status);

        // ASSERTION B: Share Ledger total balance must equal exactly 0
        $finalShareBalance = ShareLedger::where('borrower_id', $memberId)->sum('credit') 
                             - ShareLedger::where('borrower_id', $memberId)->sum('debit');
        $this->assertEquals(0.00, $finalShareBalance);

        // ASSERTION C: Insurance Ledger total balance must equal exactly 0
        $finalInsuranceBalance = InsuranceLedger::where('borrower_id', $memberId)->sum('credit') 
                                 - InsuranceLedger::where('borrower_id', $memberId)->sum('debit');
        $this->assertEquals(0.00, $finalInsuranceBalance);
    }
}

