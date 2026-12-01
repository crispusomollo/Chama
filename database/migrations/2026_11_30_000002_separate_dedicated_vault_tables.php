<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Dedicated Central Vault Ledger (Member Contributions + Welfare Payouts + Transfers Out)
        Schema::create('central_vault_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // contribution_deposit, welfare_payout, transfer_to_loan_reserve, transfer_to_expenses_vault
            $table->string('transaction_code')->nullable();
            $table->text('description');
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Dedicated Expenses Sub-Vault Ledger (Allocations from Central Vault + Expense Vouchers Out)
        Schema::create('expenses_vault_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // central_vault_allocation, expense_payout
            $table->string('transaction_code')->nullable();
            $table->text('description');
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Migrate non-loan rows out of loan_reserves into their proper dedicated tables
        $nonLoanRows = DB::table('loan_reserves')
            ->whereIn('vault', ['central_vault', 'expenses_vault'])
            ->orderBy('id')
            ->get();

        $centralBal = 0;
        $expenseBal = 0;

        foreach ($nonLoanRows as $row) {
            if ($row->vault === 'expenses_vault') {
                $type = $row->credit > 0 ? 'central_vault_allocation' : 'expense_payout';
                $expenseBal = round($expenseBal + $row->credit - $row->debit, 2);
                DB::table('expenses_vault_ledgers')->insert([
                    'type' => $type, 'transaction_code' => $row->transaction_code, 'description' => $row->description,
                    'debit' => $row->debit, 'credit' => $row->credit, 'balance' => $expenseBal,
                    'user_id' => $row->user_id, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            } else {
                $type = $row->type === 'contribution_deposit' ? 'contribution_deposit'
                    : (str_contains($row->description, 'Loan Funding Reserve') ? 'transfer_to_loan_reserve'
                    : (str_contains($row->description, 'Expenses Sub-Vault') ? 'transfer_to_expenses_vault' : 'welfare_payout'));
                $centralBal = round($centralBal + $row->credit - $row->debit, 2);
                DB::table('central_vault_ledgers')->insert([
                    'type' => $type, 'transaction_code' => $row->transaction_code, 'description' => $row->description,
                    'debit' => $row->debit, 'credit' => $row->credit, 'balance' => $centralBal,
                    'user_id' => $row->user_id, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
        }

        // Remove non-loan rows from loan_reserves so loan_reserves strictly holds Loan Reserve transactions ONLY
        DB::table('loan_reserves')->whereIn('vault', ['central_vault', 'expenses_vault'])->delete();

        // Recalculate clean running balances on loan_reserves
        $loanBal = 0;
        foreach (DB::table('loan_reserves')->orderBy('id')->get() as $lr) {
            $loanBal = round($loanBal + $lr->credit - $lr->debit, 2);
            DB::table('loan_reserves')->where('id', $lr->id)->update(['balance' => $loanBal]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('central_vault_ledgers');
        Schema::dropIfExists('expenses_vault_ledgers');
    }
};

