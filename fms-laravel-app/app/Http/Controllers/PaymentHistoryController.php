<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentHistoryController extends Controller
{
    public function getPaymentStats()
    {
        try {
            $stats = DB::table('treasury_transactions')
                ->select(
                    DB::raw('COUNT(*) as total_transactions'),

                    // ✅ Completed: income (Approved or Paid), expense (Paid only)
                    DB::raw('SUM(
                        CASE 
                            WHEN (type = "income" AND status IN ("Approved", "Paid"))
                                OR (type = "expense" AND status = "Paid")
                            THEN 1 
                            ELSE 0 
                        END
                    ) as completed_transactions'),

                    DB::raw('SUM(CASE WHEN status = "Pending" THEN 1 ELSE 0 END) as pending_transactions')
                )
                ->first();

            return response()->json([
                'total_transactions' => $stats->total_transactions ?? 0,
                'completed_transactions' => $stats->completed_transactions ?? 0,
                'pending_transactions' => $stats->pending_transactions ?? 0
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch payment stats',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function getPaymentHistory(Request $request)
{
    try {
        $query = DB::table('treasury_transactions as tt')
            ->leftJoin('payments as p', function($join) {
                $join->on('tt.reference_id', '=', 'p.payment_id')
                     ->where('tt.type', '=', 'income');
            })
            ->leftJoin('students as s', 'p.student_id', '=', 's.student_id') // Add this join
            ->leftJoin('expenses as e', function($join) {
                $join->on('tt.reference_id', '=', 'e.expense_id')
                     ->where('tt.type', '=', 'expense');
            })
            ->select(
                'tt.transaction_id as id',
                'tt.amount',
                'tt.type as transaction_type',
                'tt.status',
                'tt.created_at as date_paid',
                'tt.date_recorded',
                'tt.description',
                'tt.remarks',
                'p.reference_number',
                // Add student names for display
                's.first_name',
                's.last_name',
                's.email',
                DB::raw("CASE 
                    WHEN tt.type = 'income' THEN p.reference_number
                    WHEN tt.type = 'expense' THEN tt.remarks
                    ELSE NULL
                END as tracking_number")
            );

        // Apply date filter
        $query = $this->applyDateFilter($query, $request->input('date_range'), $request->input('start_date'), $request->input('end_date'));

        // Apply transaction type filter
        if ($request->has('transaction_type') && $request->input('transaction_type') !== 'All Types') {
            $transactionType = $request->input('transaction_type');
            if ($transactionType === 'Payment Received' || $transactionType === 'income') {
                $query->where('tt.type', 'income');
            } elseif ($transactionType === 'Payment Sent' || $transactionType === 'expense') {
                $query->where('tt.type', 'expense');
            }
        }

        // Apply status filter
        if ($request->has('status') && $request->input('status') !== 'All Status') {
            $query->where('tt.status', $request->input('status'));
        }

        // Apply search filter
        if ($request->has('search') && !empty($request->input('search'))) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('tt.description', 'LIKE', "%{$search}%")
                  ->orWhere('tt.remarks', 'LIKE', "%{$search}%")
                  ->orWhere('p.reference_number', 'LIKE', "%{$search}%")
                  ->orWhere('e.paid_to', 'LIKE', "%{$search}%")
                  ->orWhere('s.first_name', 'LIKE', "%{$search}%") // Now this will work
                  ->orWhere('s.last_name', 'LIKE', "%{$search}%"); // Now this will work
            });
        }

        // Get total count
        $totalCount = $query->count();

        // Apply pagination
        $perPage = $request->input('per_page', 10);
        $currentPage = $request->input('page', 1);

        $transactions = $query->orderBy('tt.date_recorded', 'desc')
            ->paginate($perPage, ['*'], 'page', $currentPage);

        return response()->json([
            'payments' => $transactions->items(),
            'total' => $transactions->total(),
            'per_page' => $perPage,
            'current_page' => $currentPage,
            'last_page' => $transactions->lastPage()
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to fetch payment history',
            'message' => $e->getMessage()
        ], 500);
    }
}

    public function getPaymentDetails($id)
{
    try {
        $transaction = DB::table('treasury_transactions as tt')
            ->leftJoin('payments as p', function($join) {
                $join->on('tt.reference_id', '=', 'p.payment_id')
                     ->where('tt.type', '=', 'income');
            })
            ->leftJoin('students as s', 'p.student_id', '=', 's.student_id')
            ->leftJoin('expenses as e', function($join) {
                $join->on('tt.reference_id', '=', 'e.expense_id')
                     ->where('tt.type', '=', 'expense');
            })
            ->select(
                'tt.*',
                // Student/payment data
                's.first_name',
                's.last_name',
                's.email',
                'p.student_id',
                'p.type as payment_category',
                'p.reference_number',
                'p.payment_method as income_payment_method',  // Alias
                'p.notes as payment_notes',
                // Expense data
                'e.paid_to',
                'e.category as expense_category',
                'e.description as expense_description',
                'e.payment_method as expense_payment_method', // Alias
                // Source type
                DB::raw("CASE 
                    WHEN tt.type = 'income' THEN 'income'
                    WHEN tt.type = 'expense' THEN 'expense'
                    ELSE 'other'
                END as source_type"),
                // Tracking number
                DB::raw("CASE 
                    WHEN tt.type = 'income' THEN p.reference_number
                    WHEN tt.type = 'expense' THEN tt.remarks
                    ELSE NULL
                END as tracking_number")
            )
            ->where('tt.transaction_id', $id)
            ->first();

        if (!$transaction) {
            return response()->json([
                'error' => 'Transaction not found'
            ], 404);
        }

        return response()->json($transaction);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to fetch transaction details',
            'message' => $e->getMessage()
        ], 500);
    }
}


    private function applyDateFilter($query, $dateRange, $startDate = null, $endDate = null)
    {
        $now = now();
        
        switch ($dateRange) {
            case 'Last 30 days':
                $startDate = $now->copy()->subDays(30);
                $query->where('tt.date_recorded', '>=', $startDate);
                break;
            case 'Last 3 months':
                $startDate = $now->copy()->subMonths(3);
                $query->where('tt.date_recorded', '>=', $startDate);
                break;
            case 'Last 6 months':
                $startDate = $now->copy()->subMonths(6);
                $query->where('tt.date_recorded', '>=', $startDate);
                break;
            case 'Last year':
                $startDate = $now->copy()->subYear();
                $query->where('tt.date_recorded', '>=', $startDate);
                break;
            case 'Custom range':
                if ($startDate && $endDate) {
                    $query->whereBetween('tt.date_recorded', [$startDate, $endDate]);
                }
                break;
            default:
                return $query;
        }

        return $query;
    }
}