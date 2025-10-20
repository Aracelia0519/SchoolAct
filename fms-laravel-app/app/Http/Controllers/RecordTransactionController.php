<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class RecordTransactionController extends Controller
{
    // Get transaction categories
    public function getCategories()
    {
        try {
            $categories = [
                'Tuition', 'Fees', 'Salaries', 'Utilities', 'Maintenance', 
                'Supplies', 'Scholarships', 'Other'
            ];
            
            return response()->json([
                'success' => true,
                'categories' => $categories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch categories'
            ], 500);
        }
    }

    // Get all transactions
    public function getTransactions(Request $request)
    {
        try {
            $transactions = DB::table('treasury_transactions as tt')
                ->leftJoin('users as u', 'tt.recorded_by', '=', 'u.user_id')
                ->leftJoin('users as ru', 'tt.reviewed_by', '=', 'ru.user_id')
                ->select(
                    'tt.transaction_id',
                    'tt.type',
                    'tt.amount',
                    'tt.description',
                    'tt.date_recorded',
                    'tt.status',
                    'tt.reference_id',
                    'tt.school_year',
                    'tt.semester',
                    'tt.remarks',
                    'u.full_name as recorded_by',
                    'ru.full_name as reviewed_by'
                )
                ->orderBy('tt.date_recorded', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'transactions' => $transactions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transactions'
            ], 500);
        }
    }

    // Get transaction statistics
    public function getStats()
    {
        try {
            $stats = DB::table('treasury_transactions as tt')
                ->select(
                    DB::raw('SUM(CASE WHEN tt.type = "income" AND tt.status = "Approved" THEN tt.amount ELSE 0 END) as total_income'),
                    DB::raw('SUM(CASE WHEN tt.type = "expense" AND tt.status = "Paid" THEN tt.amount ELSE 0 END) as total_expenses')
                )
                ->first();

            $totalIncome = $stats->total_income ?? 0;
            $totalExpenses = $stats->total_expenses ?? 0;
            $netBalance = $totalIncome - $totalExpenses;

            return response()->json([
                'success' => true,
                'stats' => [
                    'total_income' => (float) $totalIncome,
                    'total_expenses' => (float) $totalExpenses,
                    'net_balance' => (float) $netBalance
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch statistics'
            ], 500);
        }
    }

    // Add new transaction
    public function addTransaction(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|in:income,expense',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'required|string|max:255',
                'category' => 'required|string|max:100',
                'date' => 'required|date',
                'is_treasury' => 'boolean',
                'treasury_reference' => 'nullable|string|max:100'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get current semester settings
            $semesterSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $transactionId = DB::table('treasury_transactions')->insertGetId([
                'type' => $request->type,
                'amount' => $request->amount,
                'description' => $request->description,
                'date_recorded' => $request->date,
                'school_year' => $semesterSettings->school_year ?? '2025-2026',
                'semester' => $semesterSettings->semester ?? '1st',
                'status' => 'Pending',
                'recorded_by' => 1, // Default user ID, adjust as needed
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Also create accounting entry
            DB::table('accounting_entries')->insert([
                'entry_type' => $request->type,
                'category' => $request->category,
                'description' => $request->description,
                'amount' => $request->amount,
                'entry_date' => $request->date,
                'school_year' => $semesterSettings->school_year ?? '2025-2026',
                'semester' => $semesterSettings->semester ?? '1st',
                'recorded_by' => 1, // Default user ID
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transaction recorded successfully',
                'transaction_id' => $transactionId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get transaction details
    public function getTransactionDetails($id)
    {
        try {
            $transaction = DB::table('treasury_transactions as tt')
                ->leftJoin('users as u', 'tt.recorded_by', '=', 'u.user_id')
                ->leftJoin('users as ru', 'tt.reviewed_by', '=', 'ru.user_id')
                ->select(
                    'tt.transaction_id',
                    'tt.type',
                    'tt.amount',
                    'tt.description',
                    'tt.date_recorded',
                    'tt.status',
                    'tt.reference_id',
                    'tt.school_year',
                    'tt.semester',
                    'tt.remarks',
                    'u.full_name as recorded_by',
                    'ru.full_name as reviewed_by'
                )
                ->where('tt.transaction_id', $id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'transaction' => $transaction
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transaction details'
            ], 500);
        }
    }

    // Update transaction status
    public function updateTransactionStatus(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:Approved,Rejected',
                'remarks' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get the authenticated user (accountant) from the token
            $reviewedBy = $this->getAuthenticatedUserId($request);

            $updated = DB::table('treasury_transactions')
                ->where('transaction_id', $id)
                ->update([
                    'status' => $request->status,
                    'remarks' => $request->remarks,
                    'reviewed_by' => $reviewedBy,
                    'updated_at' => now()
                ]);

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaction status updated successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found or no changes made'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update transaction status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get authenticated user ID from token
     * This mimics the authentication logic from your CustomAuth middleware
     */
    private function getAuthenticatedUserId(Request $request)
    {
        $token = $request->bearerToken();
        
        if ($token) {
            $parts = explode('|', $token);
            if (count($parts) === 2) {
                $userId = $parts[0];
                $user = DB::table('users')->where('user_id', $userId)->first();
                
                if ($user) {
                    return $user->user_id;
                }
            }
        }

        // If no user from token, get a default accountant user
        $defaultAccountant = DB::table('users')
            ->where('role', 'accountant')
            ->orderBy('user_id')
            ->first();
        
        if ($defaultAccountant) {
            return $defaultAccountant->user_id;
        }

        // Fallback: get any user
        $anyUser = DB::table('users')->orderBy('user_id')->first();
        return $anyUser ? $anyUser->user_id : 1;
    }
}