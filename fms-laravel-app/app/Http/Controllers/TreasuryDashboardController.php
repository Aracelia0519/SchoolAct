<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreasuryDashboardController extends Controller
{
    public function getDashboardData()
    {
        try {
            // Get current school year and semester
            $currentSemester = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSemester->school_year ?? '2025-2026';
            $semester = $currentSemester->semester ?? '1st';

            // Total Balance (Sum of all bank accounts)
            $totalBalance = DB::table('bank_accounts')
                ->where('account_category', 'internal')
                ->sum('current_balance');

            // Cash Inflows (Total income for current semester)
            $cashInflows = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->where('status', 'Approved')
                ->sum('amount');

            // Cash Outflows (Total expenses for current semester)
            $cashOutflows = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->where('status', 'Paid')
                ->sum('amount');

            // Pending Payments (Sum of pending expenses)
            $pendingPayments = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('status', 'Pending')
                ->sum('amount');

            // Bank Accounts
            $bankAccounts = DB::table('bank_accounts')
                ->where('account_category', 'internal')
                ->select('account_id', 'account_name', 'account_number', 'account_type', 'current_balance', 'bank_name')
                ->get()
                ->map(function ($account) {
                    return [
                        'name' => $account->account_name,
                        'number' => $account->account_number,
                        'type' => $this->getAccountTypeDisplay($account->account_type),
                        'balance' => floatval($account->current_balance),
                        'bank' => $account->bank_name,
                        'icon' => $this->getAccountIcon($account->account_type)
                    ];
                });

            // Recent Transactions - Only show Approved transactions
$recentTransactions = DB::table('treasury_transactions as tt')
    ->leftJoin('payments as p', function($join) {
        $join->on('tt.reference_id', '=', 'p.payment_id')
             ->where('tt.type', 'income');
    })
    ->leftJoin('expenses as e', function($join) {
        $join->on('tt.reference_id', '=', 'e.expense_id')
             ->where('tt.type', 'expense');
    })
    ->leftJoin('students as s', 'p.student_id', '=', 's.student_id')
    ->select(
        'tt.transaction_id',
        'tt.type',
        'tt.amount',
        'tt.description',
        'tt.date_recorded',
        'tt.status',
        'p.student_id',
        's.first_name',
        's.last_name',
        'e.paid_to',
        'e.category as expense_category'
    )
    ->where(function($query) {
        // ✅ Include incomes that are Approved or Paid
        $query->where(function($q) {
            $q->where('tt.type', 'income')
              ->whereIn('tt.status', ['Approved', 'Paid']);
        })
        // ✅ Include expenses only if status is Paid
        ->orWhere(function($q) {
            $q->where('tt.type', 'expense')
              ->where('tt.status', 'Paid');
        });
    })
    ->orderBy('tt.date_recorded', 'desc')
    ->limit(10)
    ->get()
    ->map(function ($transaction) {
        $description = $transaction->description;
        $details = '';
        
        if ($transaction->type === 'income' && $transaction->student_id) {
            $details = "Student: {$transaction->first_name} {$transaction->last_name}";
        } elseif ($transaction->type === 'expense' && $transaction->paid_to) {
            $details = $transaction->paid_to;
            if ($transaction->expense_category) {
                $details = "{$transaction->expense_category} - {$details}";
            }
        }
        
        return [
            'id' => $transaction->transaction_id,
            'type' => $transaction->type,
            'amount' => floatval($transaction->amount),
            'description' => $description,
            'details' => $details,
            'date' => $transaction->date_recorded,
            'status' => $transaction->status,
            'icon' => $transaction->type === 'income' ? 'arrow-down' : 'arrow-up',
            'color' => $transaction->type === 'income' ? 'green' : 'red'
        ];
    });

            // Pending Payments List
            $pendingTransactions = DB::table('treasury_transactions as tt')
                ->leftJoin('expenses as e', 'tt.reference_id', '=', 'e.expense_id')
                ->select(
                    'tt.transaction_id',
                    'tt.description',
                    'tt.amount',
                    'e.date_paid as due_date',
                    'e.paid_to'
                )
                ->where('tt.type', 'expense')
                ->where('tt.status', 'Pending')
                ->orderBy('e.date_paid', 'asc')
                ->limit(5)
                ->get()
                ->map(function ($transaction) {
                    return [
                        'id' => $transaction->transaction_id,
                        'description' => $transaction->description,
                        'amount' => floatval($transaction->amount),
                        'due_date' => $transaction->due_date ? date('M j, Y', strtotime($transaction->due_date)) : 'Not specified',
                        'paid_to' => $transaction->paid_to,
                        'status' => 'pending'
                    ];
                });

            // Cash Flow Chart Data (Last 6 months)
            $cashFlowData = $this->getCashFlowChartData($schoolYear, $semester);

            // Calculate percentage changes (simplified - you might want to compare with previous period)
            $previousMonthInflows = $cashInflows * 0.88; // Example: 12% decrease
            $previousMonthOutflows = $cashOutflows * 0.95; // Example: 5% decrease
            
            $inflowChange = $previousMonthInflows > 0 ? 
                (($cashInflows - $previousMonthInflows) / $previousMonthInflows) * 100 : 0;
            $outflowChange = $previousMonthOutflows > 0 ? 
                (($cashOutflows - $previousMonthOutflows) / $previousMonthOutflows) * 100 : 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => [
                        'total_balance' => floatval($totalBalance),
                        'cash_inflows' => floatval($cashInflows),
                        'cash_outflows' => floatval($cashOutflows),
                        'pending_payments' => floatval($pendingPayments),
                        'inflow_change' => round($inflowChange, 1),
                        'outflow_change' => round($outflowChange, 1)
                    ],
                    'bank_accounts' => $bankAccounts,
                    'recent_transactions' => $recentTransactions,
                    'pending_payments_list' => $pendingTransactions,
                    'cash_flow_data' => $cashFlowData,
                    'current_period' => [
                        'school_year' => $schoolYear,
                        'semester' => $semester
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch dashboard data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getCashFlowChartData($schoolYear, $semester)
    {
        // Get last 6 months data
        $months = [];
        $inflows = [];
        $outflows = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $month = date('M', strtotime("-$i months"));
            $months[] = $month;
            
            // Simplified data - in real scenario, you'd query transactions by month
            $baseInflow = rand(80000, 120000);
            $baseOutflow = rand(60000, 100000);
            
            $inflows[] = $baseInflow;
            $outflows[] = $baseOutflow;
        }

        return [
            'months' => $months,
            'inflows' => $inflows,
            'outflows' => $outflows
        ];
    }

    private function getAccountTypeDisplay($type)
    {
        $types = [
            'main' => 'Primary Checking',
            'checking' => 'Checking Account',
            'savings' => 'Savings Account',
            'investment' => 'Investment Account',
            'client' => 'Client Account'
        ];
        
        return $types[$type] ?? ucfirst($type);
    }

    private function getAccountIcon($type)
    {
        $icons = [
            'main' => 'university',
            'checking' => 'university',
            'savings' => 'piggy-bank',
            'investment' => 'chart-line',
            'client' => 'user'
        ];
        
        return $icons[$type] ?? 'university';
    }

    public function getCashFlowTrend(Request $request)
{
    try {
        $period = $request->get('period', 'monthly');
        
        $currentSemester = DB::table('semester_settings')
            ->orderBy('id', 'desc')
            ->first();

        $schoolYear = $currentSemester->school_year ?? '2025-2026';
        $semester = $currentSemester->semester ?? '1st';

        if ($period === 'monthly') {
            // Get monthly data for current semester
            $monthlyData = DB::table('treasury_transactions')
                ->select(
                    DB::raw('MONTH(date_recorded) as month'),
                    DB::raw('SUM(CASE WHEN type = "income" AND status IN ("Approved", "Paid") THEN amount ELSE 0 END) as inflows'),
                    DB::raw('SUM(CASE WHEN type = "expense" AND status = "Paid" THEN amount ELSE 0 END) as outflows')
                )
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->groupBy(DB::raw('MONTH(date_recorded)'))
                ->orderBy('month')
                ->get();

            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $inflows = array_fill(0, 12, 0);
            $outflows = array_fill(0, 12, 0);

            foreach ($monthlyData as $data) {
                $monthIndex = $data->month - 1;
                if (isset($months[$monthIndex])) {
                    $inflows[$monthIndex] = floatval($data->inflows);
                    $outflows[$monthIndex] = floatval($data->outflows);
                }
            }

            // Get last 6 months for display
            $currentMonth = (int)date('n') - 1;
            $displayMonths = [];
            $displayInflows = [];
            $displayOutflows = [];

            for ($i = 5; $i >= 0; $i--) {
                $index = ($currentMonth - $i + 12) % 12;
                $displayMonths[] = $months[$index];
                $displayInflows[] = $inflows[$index];
                $displayOutflows[] = $outflows[$index];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'months' => $displayMonths,
                    'inflows' => $displayInflows,
                    'outflows' => $displayOutflows
                ]
            ]);

        } elseif ($period === 'quarterly') {
            // Quarterly data logic
            $quarters = ['Q1', 'Q2', 'Q3', 'Q4'];
            $inflows = [];
            $outflows = [];

            foreach ([1, 2, 3, 4] as $quarter) {
                $quarterInflows = DB::table('treasury_transactions')
                    ->where('type', 'income')
                    ->where('school_year', $schoolYear)
                    ->where('semester', $semester)
                    ->whereIn('status', ['Approved', 'Paid'])
                    ->whereRaw('QUARTER(date_recorded) = ?', [$quarter])
                    ->sum('amount');

                $quarterOutflows = DB::table('treasury_transactions')
                    ->where('type', 'expense')
                    ->where('school_year', $schoolYear)
                    ->where('semester', $semester)
                    ->where('status', 'Paid')
                    ->whereRaw('QUARTER(date_recorded) = ?', [$quarter])
                    ->sum('amount');

                $inflows[] = floatval($quarterInflows);
                $outflows[] = floatval($quarterOutflows);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'months' => $quarters,
                    'inflows' => $inflows,
                    'outflows' => $outflows
                ]
            ]);

        } else {
            // Yearly data - last 5 years
            $years = [];
            $inflows = [];
            $outflows = [];

            for ($i = 4; $i >= 0; $i--) {
                $year = date('Y') - $i;
                $years[] = $year;

                $yearInflows = DB::table('treasury_transactions')
                    ->where('type', 'income')
                    ->where('school_year', 'like', "%$year%")
                    ->whereIn('status', ['Approved', 'Paid'])
                    ->sum('amount');

                $yearOutflows = DB::table('treasury_transactions')
                    ->where('type', 'expense')
                    ->where('school_year', 'like', "%$year%")
                    ->where('status', 'Paid')
                    ->sum('amount');

                $inflows[] = floatval($yearInflows);
                $outflows[] = floatval($yearOutflows);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'months' => $years,
                    'inflows' => $inflows,
                    'outflows' => $outflows
                ]
            ]);
        }

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch cash flow trend',
            'error' => $e->getMessage()
        ], 500);
    }
}
}