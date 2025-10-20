<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountantHistoryController extends Controller
{
    /**
     * Get audit trail entries with filters
     */
    public function getAuditEntries(Request $request)
    {
        try {
            $searchQuery = $request->get('search', '');
            $selectedPeriod = $request->get('period', 'all');
            $selectedAction = $request->get('action', 'all');
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);

            // Base query
            $query = DB::table('treasury_transactions as tt')
                ->leftJoin('users as u', 'tt.recorded_by', '=', 'u.user_id')
                ->leftJoin('payments as p', 'tt.reference_id', '=', 'p.payment_id')
                ->leftJoin('students as s', 'p.student_id', '=', 's.student_id')
                ->leftJoin('expenses as e', 'tt.reference_id', '=', 'e.expense_id')
                ->select(
                    'tt.transaction_id as id',
                    'tt.date_recorded as timestamp',
                    'u.email as user',
                    'tt.type as action',
                    DB::raw("CASE 
                        WHEN tt.type = 'income' THEN 'Student Payments'
                        WHEN tt.type = 'expense' THEN 'Expenses'
                        ELSE 'Other'
                    END as module"),
                    'tt.description',
                    'tt.amount',
                    DB::raw("NULL as previous_value"),
                    DB::raw("NULL as new_value"),
                    DB::raw("'192.168.1.100' as ip_address"), // You might want to store this in your table
                    'tt.status',
                    's.first_name',
                    's.last_name',
                    'e.paid_to'
                );

            // Apply search filter
            if (!empty($searchQuery)) {
                $query->where(function($q) use ($searchQuery) {
                    $q->where('u.email', 'like', "%{$searchQuery}%")
                      ->orWhere('tt.description', 'like', "%{$searchQuery}%")
                      ->orWhere('s.first_name', 'like', "%{$searchQuery}%")
                      ->orWhere('s.last_name', 'like', "%{$searchQuery}%")
                      ->orWhere('e.paid_to', 'like', "%{$searchQuery}%");
                });
            }

            // Apply action filter
            if ($selectedAction !== 'all') {
                $query->where('tt.type', $selectedAction);
            }

            // Apply time period filter
            if ($selectedPeriod !== 'all') {
                $dateFilter = $this->getDateFilter($selectedPeriod);
                if ($dateFilter) {
                    $query->where('tt.date_recorded', '>=', $dateFilter);
                }
            }

            // Get total count for pagination
            $totalCount = $query->count();

            // Apply pagination
            $entries = $query->orderBy('tt.date_recorded', 'desc')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();

            // Format the entries
            $formattedEntries = $entries->map(function($entry) {
                return [
                    'id' => $entry->id,
                    'timestamp' => $entry->timestamp,
                    'user' => $entry->user,
                    'action' => strtoupper($entry->action),
                    'module' => $entry->module,
                    'description' => $this->formatDescription($entry),
                    'amount' => (float) $entry->amount,
                    'previousValue' => $entry->previous_value,
                    'newValue' => $entry->new_value,
                    'ipAddress' => $entry->ip_address,
                    'status' => strtolower($entry->status)
                ];
            });

            return response()->json([
                'entries' => $formattedEntries,
                'total' => $totalCount,
                'current_page' => (int) $page,
                'per_page' => (int) $perPage,
                'last_page' => ceil($totalCount / $perPage)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch audit entries',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats()
    {
        try {
            // Total entries count
            $totalEntries = DB::table('treasury_transactions')->count();

            // Active users (users who recorded transactions in last 30 days)
            $activeUsers = DB::table('treasury_transactions')
                ->join('users', 'treasury_transactions.recorded_by', '=', 'users.user_id')
                ->where('treasury_transactions.date_recorded', '>=', now()->subDays(30))
                ->distinct('users.user_id')
                ->count('users.user_id');

            // This month entries
            $thisMonthEntries = DB::table('treasury_transactions')
                ->whereYear('date_recorded', now()->year)
                ->whereMonth('date_recorded', now()->month)
                ->count();

            // Modification count (expenses)
            $modifications = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->count();

            return response()->json([
                'total_entries' => $totalEntries,
                'active_users' => $activeUsers,
                'this_month_entries' => $thisMonthEntries,
                'modifications' => $modifications
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch dashboard stats',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export audit log
     */
    public function exportAuditLog(Request $request)
    {
        try {
            // Get all entries for export (without pagination)
            $entries = DB::table('treasury_transactions as tt')
                ->leftJoin('users as u', 'tt.recorded_by', '=', 'u.user_id')
                ->leftJoin('payments as p', 'tt.reference_id', '=', 'p.payment_id')
                ->leftJoin('students as s', 'p.student_id', '=', 's.student_id')
                ->leftJoin('expenses as e', 'tt.reference_id', '=', 'e.expense_id')
                ->select(
                    'tt.transaction_id',
                    'tt.date_recorded',
                    'u.email',
                    'tt.type',
                    'tt.description',
                    'tt.amount',
                    'tt.status',
                    's.first_name',
                    's.last_name',
                    'e.paid_to'
                )
                ->orderBy('tt.date_recorded', 'desc')
                ->get();

            // For now, just return the data
            // In a real application, you would generate a CSV or Excel file
            return response()->json([
                'message' => 'Export functionality would be implemented here',
                'total_entries' => $entries->count(),
                'data' => $entries
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to export audit log',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get date filter based on selected period
     */
    private function getDateFilter($period)
    {
        switch ($period) {
            case 'today':
                return now()->startOfDay();
            case 'week':
                return now()->startOfWeek();
            case 'month':
                return now()->startOfMonth();
            case 'quarter':
                return now()->startOfQuarter();
            default:
                return null;
        }
    }

    /**
     * Format description based on transaction type
     */
    private function formatDescription($entry)
    {
        if ($entry->action === 'income' && $entry->first_name && $entry->last_name) {
            return "Payment from student {$entry->first_name} {$entry->last_name}";
        } elseif ($entry->action === 'expense' && $entry->paid_to) {
            return "Expense payment to {$entry->paid_to}";
        } else {
            return $entry->description;
        }
    }
}