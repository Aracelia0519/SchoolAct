<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashManagementController extends Controller
{
    public function getOverview()
    {
        try {
            // Get total income from payments (approved transactions)
            $totalIncome = DB::table('payments')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->sum('amount_paid');

            // Get total expenses from treasury_transactions table where status is 'Paid'
            $totalExpenses = DB::table('treasury_transactions')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->where('type', 'expense')
                ->where('status', 'Paid') // Only count paid expenses
                ->sum('amount');

            $totalBalance = $totalIncome - $totalExpenses;

            // Get bank accounts (both internal and client accounts)
            $accounts = DB::table('bank_accounts')->get();

            // Get recent activity (last 5 transactions)
            $recentActivity = DB::table('payments')
                ->select('payment_id as id', 'student_id as description', 'amount_paid as amount', DB::raw("'income' as type"), 'date_paid as date_recorded')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->unionAll(
                    DB::table('treasury_transactions')
                        ->select('transaction_id as id', 'description', 'amount', DB::raw("'expense' as type"), 'date_recorded')
                        ->where('school_year', '2025-2026')
                        ->where('semester', '1st')
                        ->where('type', 'expense')
                        ->where('status', 'Paid') // Only show paid expenses in recent activity
                )
                ->orderBy('date_recorded', 'desc')
                ->limit(5)
                ->get();

            // Get reconciliation data
            $reconciliationData = DB::table('bank_accounts')
                ->select('account_id', 'account_name', 'match_percentage')
                ->get();

            // Calculate on-hand money (cash payments minus cash expenses)
            $onHandMoney = DB::table('payments')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->where('payment_method', 'cash')
                ->sum('amount_paid');

            // Subtract cash expenses (only paid ones)
            $cashExpenses = DB::table('treasury_transactions')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->where('type', 'expense')
                ->where('status', 'Paid')
                ->sum('amount');

            $onHandMoney -= $cashExpenses;

            // Subtract total bank account balances from on-hand money
            $totalBankBalance = DB::table('bank_accounts')
                ->where('account_category', 'internal') // Only subtract internal accounts
                ->sum('current_balance');

            $onHandMoney -= $totalBankBalance;

            // Ensure on-hand money doesn't go negative
            if ($onHandMoney < 0) {
                $onHandMoney = 0;
            }

            return response()->json([
                'total_balance' => $totalBalance,
                'income' => $totalIncome,
                'expenses' => $totalExpenses,
                'net' => $totalBalance,
                'accounts' => $accounts,
                'recent_activity' => $recentActivity,
                'reconciliation_data' => $reconciliationData,
                'on_hand_money' => $onHandMoney
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch overview data',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getRecentActivity()
    {
        try {
            $recentActivity = DB::table('payments')
                ->select('payment_id as id', 'student_id as description', 'amount_paid as amount', DB::raw("'income' as type"), 'date_paid as date_recorded')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->unionAll(
                    DB::table('treasury_transactions')
                        ->select('transaction_id as id', 'description', 'amount', DB::raw("'expense' as type"), 'date_recorded')
                        ->where('school_year', '2025-2026')
                        ->where('semester', '1st')
                        ->where('type', 'expense')
                        ->where('status', 'Paid') // Only show paid expenses
                )
                ->orderBy('date_recorded', 'desc')
                ->get();

            return response()->json($recentActivity);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch recent activity',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getAccounts()
    {
        try {
            $accounts = DB::table('bank_accounts')->get();
            return response()->json($accounts);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch accounts',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function createAccount(Request $request)
    {
        try {
            $validated = $request->validate([
                'account_name' => 'required|string|max:255',
                'account_number' => 'required|string|max:50',
                'account_type' => 'required|string|in:main,checking,savings,investment,client',
                'bank_name' => 'required|string|max:255',
                'account_category' => 'required|string|in:internal,client'
            ]);

            // Get user from token
            

            // Check if trying to create a main account when one already exists
            if ($validated['account_type'] === 'main') {
                $existingMainAccount = DB::table('bank_accounts')
                    ->where('account_type', 'main')
                    ->first();

                if ($existingMainAccount) {
                    return response()->json([
                        'error' => 'A main account already exists. Only one main account is allowed.'
                    ], 400);
                }
            }

            $accountId = DB::table('bank_accounts')->insertGetId([
                'account_name' => $validated['account_name'],
                'account_number' => $validated['account_number'],
                'account_type' => $validated['account_type'],
                'current_balance' => 0,
                'initial_balance' => 0,
                'bank_name' => $validated['bank_name'],
                'account_category' => $validated['account_category'],
                'balance_change' => 0,
                'match_percentage' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'message' => 'Account created successfully',
                'account_id' => $accountId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create account',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function updateAccount(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'account_name' => 'required|string|max:255',
                'account_number' => 'required|string|max:50',
                'account_type' => 'required|string|in:main,checking,savings,investment,client',
                'bank_name' => 'required|string|max:255',
                'account_category' => 'required|string|in:internal,client'
            ]);

            // Get user from token
            $userId = $this->getUserIdFromToken($request);

            // Check if trying to update to main account when one already exists
            if ($validated['account_type'] === 'main') {
                $existingMainAccount = DB::table('bank_accounts')
                    ->where('account_type', 'main')
                    ->where('account_id', '!=', $id)
                    ->first();

                if ($existingMainAccount) {
                    return response()->json([
                        'error' => 'A main account already exists. Only one main account is allowed.'
                    ], 400);
                }
            }

            $updated = DB::table('bank_accounts')
                ->where('account_id', $id)
                ->update([
                    'account_name' => $validated['account_name'],
                    'account_number' => $validated['account_number'],
                    'account_type' => $validated['account_type'],
                    'bank_name' => $validated['bank_name'],
                    'account_category' => $validated['account_category'],
                    'updated_by' => $userId,
                    'updated_at' => now()
                ]);

            if ($updated) {
                return response()->json([
                    'message' => 'Account updated successfully'
                ]);
            } else {
                return response()->json([
                    'error' => 'Account not found'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to update account',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteAccount($id)
    {
        try {
            $deleted = DB::table('bank_accounts')
                ->where('account_id', $id)
                ->delete();

            if ($deleted) {
                return response()->json([
                    'message' => 'Account deleted successfully'
                ]);
            } else {
                return response()->json([
                    'error' => 'Account not found'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to delete account',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function transferFunds(Request $request)
    {
        try {
            $validated = $request->validate([
                'from_account_id' => 'required|integer',
                'to_account_id' => 'required|integer|different:from_account_id',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'required|string|max:255'
            ]);

            // Get user from token
            $userId = $this->getUserIdFromToken($request);

            // Get accounts
            $fromAccount = DB::table('bank_accounts')
                ->where('account_id', $validated['from_account_id'])
                ->first();

            $toAccount = DB::table('bank_accounts')
                ->where('account_id', $validated['to_account_id'])
                ->first();

            if (!$fromAccount || !$toAccount) {
                return response()->json([
                    'error' => 'One or both accounts not found'
                ], 404);
            }

            if ($fromAccount->current_balance < $validated['amount']) {
                return response()->json([
                    'error' => 'Insufficient funds in source account'
                ], 400);
            }

            // Create transfer request (requires accountant approval)
            $transferId = DB::table('transfer_requests')->insertGetId([
                'from_account_id' => $validated['from_account_id'],
                'to_account_id' => $validated['to_account_id'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'status' => 'pending',
                'requested_by' => $userId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'message' => 'Transfer request submitted for accountant approval',
                'transfer_id' => $transferId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to process transfer request',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function cashDeposit(Request $request)
    {
        try {
            $validated = $request->validate([
                'account_id' => 'required|integer',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'required|string|max:255'
            ]);

            // Get user from token
            $userId = $this->getUserIdFromToken($request);

            // Get account details
            $account = DB::table('bank_accounts')
                ->where('account_id', $validated['account_id'])
                ->first();

            if (!$account) {
                return response()->json([
                    'error' => 'Account not found'
                ], 404);
            }

            // Calculate on-hand money (cash payments minus cash expenses)
            $onHandMoney = DB::table('payments')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->where('payment_method', 'cash')
                ->sum('amount_paid');

            $cashExpenses = DB::table('expenses')
                ->where('school_year', '2025-2026')
                ->where('semester', '1st')
                ->where('payment_method', 'cash')
                ->sum('amount');

            $onHandMoney -= $cashExpenses;

            // Subtract total bank account balances from on-hand money
            $totalBankBalance = DB::table('bank_accounts')
                ->where('account_category', 'internal') // Only subtract internal accounts
                ->sum('current_balance');

            $onHandMoney -= $totalBankBalance;

            // Ensure on-hand money doesn't go negative
            if ($onHandMoney < 0) {
                $onHandMoney = 0;
            }

            // Check if there's enough on-hand money
            if ($onHandMoney < $validated['amount']) {
                return response()->json([
                    'error' => 'Insufficient on-hand money for deposit. Available: $' . number_format($onHandMoney, 2)
                ], 400);
            }

            // Create deposit request using the new table
            $depositId = DB::table('deposit_requests')->insertGetId([
                'account_id' => $validated['account_id'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'status' => 'pending',
                'requested_by' => $userId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'message' => 'Deposit request submitted for accountant approval',
                'deposit_id' => $depositId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to process deposit request',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function cashWithdrawal(Request $request)
{
    try {
        $validated = $request->validate([
            'account_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255'
        ]);

        // Get user from token
        $userId = $this->getUserIdFromToken($request);

        // Get account details and check balance
        $account = DB::table('bank_accounts')
            ->where('account_id', $validated['account_id'])
            ->first();

        if (!$account) {
            return response()->json([
                'error' => 'Account not found'
            ], 404);
        }

        // Check if withdrawal amount exceeds current balance
        if ($account->current_balance < $validated['amount']) {
            return response()->json([
                'error' => 'Insufficient funds in account. Available balance: $' . number_format($account->current_balance, 2)
            ], 400);
        }

        // Create withdrawal request (requires accountant approval)
        $withdrawalId = DB::table('withdrawal_requests')->insertGetId([
            'account_id' => $validated['account_id'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'status' => 'pending',
            'requested_by' => $userId,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'message' => 'Withdrawal request submitted for accountant approval',
            'withdrawal_id' => $withdrawalId
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to process withdrawal request',
            'message' => $e->getMessage()
        ], 500);
    }
}

    public function reconcileAccount(Request $request)
    {
        try {
            $validated = $request->validate([
                'account_id' => 'required|integer'
            ]);

            // Get user from token
            $userId = $this->getUserIdFromToken($request);

            // Update reconciliation status
            DB::table('bank_accounts')
                ->where('account_id', $validated['account_id'])
                ->update([
                    'match_percentage' => 100,
                    'reconciled_by' => $userId,
                    'reconciled_at' => now(),
                    'updated_at' => now()
                ]);

            return response()->json([
                'message' => 'Account reconciled successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to reconcile account',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user ID from bearer token
     */
    private function getUserIdFromToken(Request $request)
    {
        $token = $request->bearerToken();
        $userId = null;

        if ($token) {
            $parts = explode('|', $token);
            if (count($parts) === 2) {
                $userId = $parts[0];
                $user = DB::table('users')->where('user_id', $userId)->first();
                
                if (!$user) {
                    $userId = null;
                }
            }
        }

        // If no user from token, get a default treasury user
        if (!$userId) {
            $defaultUser = DB::table('users')
                ->where('role', 'treasury')
                ->orWhere('role', 'admin')
                ->orderBy('user_id')
                ->first();
            
            if ($defaultUser) {
                $userId = $defaultUser->user_id;
            } else {
                // Fallback: get any user
                $anyUser = DB::table('users')->orderBy('user_id')->first();
                $userId = $anyUser ? $anyUser->user_id : 1;
            }
        }

        return $userId;
    }
}