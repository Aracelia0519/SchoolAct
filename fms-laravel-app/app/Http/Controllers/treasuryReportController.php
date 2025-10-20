<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

class TreasuryReportController extends Controller
{
    /**
     * Get cash flow summary for a given period
     */
    public function getCashFlow(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $dateRange = $this->getDateRange($period);
            
            // Get current school year and semester
            $currentSemester = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSemester->school_year ?? '2025-2026';
            $semester = $currentSemester->semester ?? '1st';

            // Cash Inflows (Total income - Approved or Paid)
            $cashInflows = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->whereIn('status', ['Approved', 'Paid'])
                ->whereBetween('date_recorded', $dateRange)
                ->sum('amount');

            // Cash Outflows (Total expenses - Only Paid)
            $cashOutflows = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('status', 'Paid')
                ->whereBetween('date_recorded', $dateRange)
                ->sum('amount');

            // Net Cash Flow
            $netFlow = $cashInflows - $cashOutflows;
            
            // Calculate changes from previous period
            $previousRange = $this->getPreviousDateRange($period);
            
            $previousCashInflows = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->whereIn('status', ['Approved', 'Paid'])
                ->whereBetween('date_recorded', $previousRange)
                ->sum('amount');
                
            $previousCashOutflows = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('status', 'Paid')
                ->whereBetween('date_recorded', $previousRange)
                ->sum('amount');
            
            $incomeChange = $previousCashInflows > 0 
                ? (($cashInflows - $previousCashInflows) / $previousCashInflows) * 100 
                : 0;
                
            $expensesChange = $previousCashOutflows > 0 
                ? (($cashOutflows - $previousCashOutflows) / $previousCashOutflows) * 100 
                : 0;

            return response()->json([
                'success' => true,
                'income' => floatval($cashInflows),
                'expenses' => floatval($cashOutflows),
                'netFlow' => floatval($netFlow),
                'incomeChange' => round($incomeChange, 1),
                'expensesChange' => round($expensesChange, 1),
                'current_period' => [
                    'school_year' => $schoolYear,
                    'semester' => $semester,
                    'period' => $period
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch cash flow data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get outstanding balances (unpaid assessments)
     */
    public function getOutstandingBalances(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $dateRange = $this->getDateRange($period);
            
            $outstandingBalances = DB::table('assessments as a')
                ->join('students as s', 'a.student_id', '=', 's.student_id')
                ->select(
                    's.student_id',
                    DB::raw('CONCAT(s.last_name, ", ", s.first_name) as client'),
                    'a.total_amount as amount',
                    'a.due_date',
                    DB::raw('CASE 
                        WHEN a.due_date < CURDATE() THEN "Overdue" 
                        WHEN DATEDIFF(a.due_date, CURDATE()) <= 7 THEN "Due Soon" 
                        ELSE "Pending" 
                    END as status')
                )
                ->where('a.total_amount', '>', 0)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                          ->from('payments as p')
                          ->whereRaw('p.student_id = a.student_id')
                          ->whereRaw('p.amount_paid >= a.total_amount');
                })
                ->get();

            return response()->json([
                'success' => true,
                'data' => $outstandingBalances
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch outstanding balances',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get overdue payments
     */
    public function getOverduePayments(Request $request)
    {
        try {
            $overduePayments = DB::table('assessments as a')
                ->join('students as s', 'a.student_id', '=', 's.student_id')
                ->select(
                    'a.assessment_id',
                    'a.student_id',
                    DB::raw('CONCAT("INV-", YEAR(a.due_date), "-", LPAD(a.assessment_id, 4, "0")) as invoice_number'),
                    DB::raw('CONCAT(s.last_name, ", ", s.first_name) as client'),
                    'a.total_amount',
                    DB::raw('(SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = a.student_id) as total_paid'),
                    DB::raw('(a.total_amount - (SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = a.student_id)) as outstanding_amount'),
                    DB::raw('DATEDIFF(CURDATE(), a.due_date) as overdue_by'),
                    DB::raw('CASE 
                        WHEN DATEDIFF(CURDATE(), a.due_date) > 30 THEN "Critical"
                        WHEN DATEDIFF(CURDATE(), a.due_date) > 15 THEN "High" 
                        ELSE "Medium" 
                    END as status')
                )
                ->where('a.due_date', '<', Carbon::now())
                ->having('outstanding_amount', '>', 0)
                ->having('overdue_by', '>', 0)
                ->get();

            return response()->json([
                'success' => true,
                'data' => $overduePayments
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch overdue payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get cash flow trend data for chart
     */
    public function getCashFlowTrend(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $months = $this->getMonthsForPeriod($period);
            
            $trendData = [];
            
            foreach ($months as $month) {
                $monthData = DB::table('treasury_transactions')
                    ->select(
                        DB::raw('SUM(CASE WHEN type = "income" AND status IN ("Approved", "Paid") THEN amount ELSE 0 END) as income'),
                        DB::raw('SUM(CASE WHEN type = "expense" AND status = "Paid" THEN amount ELSE 0 END) as expenses')
                    )
                    ->whereYear('date_recorded', $month['year'])
                    ->whereMonth('date_recorded', $month['month'])
                    ->first();
                    
                $trendData[] = [
                    'month' => $month['label'],
                    'income' => floatval($monthData->income) / 1000, // Convert to thousands for chart
                    'expenses' => floatval($monthData->expenses) / 1000
                ];
            }
            
            return response()->json([
                'success' => true,
                'data' => $trendData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch cash flow trend',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get official treasury transactions report
     */
    public function getOfficialTreasuryReport(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $dateRange = $this->getDateRange($period);
            
            // Get current school year and semester
            $currentSemester = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSemester->school_year ?? '2025-2026';
            $semester = $currentSemester->semester ?? '1st';

            // Get treasury transactions with simplified query
            $transactions = DB::table('treasury_transactions as tt')
                ->leftJoin('users as recorded_by', 'tt.recorded_by', '=', 'recorded_by.user_id')
                ->leftJoin('users as reviewed_by', 'tt.reviewed_by', '=', 'reviewed_by.user_id')
                ->select(
                    'tt.transaction_id as id',
                    'tt.type',
                    'tt.description',
                    'tt.amount',
                    'tt.status',
                    'tt.date_recorded',
                    'recorded_by.full_name as recorded_by_name',
                    'reviewed_by.full_name as reviewed_by_name',
                    DB::raw('tt.description as detailed_description'),
                    DB::raw('"N/A" as payment_method')
                )
                ->whereBetween('tt.date_recorded', $dateRange)
                ->orderBy('tt.date_recorded', 'desc')
                ->get();

            // Calculate summary
            $summary = [
                'total_income' => $transactions->where('type', 'income')->sum('amount'),
                'total_expenses' => $transactions->where('type', 'expense')->sum('amount'),
                'total_transactions' => $transactions->count()
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => $summary,
                    'transactions' => $transactions,
                    'period' => [
                        'start' => $dateRange[0],
                        'end' => $dateRange[1]
                    ],
                    'report_metadata' => [
                        'report_id' => 'TR-' . date('Ymd-His'),
                        'generated_at' => now()->toISOString(),
                        'school_year' => $schoolYear,
                        'semester' => $semester
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch treasury transactions report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get official invoices report
     */
    public function getOfficialInvoicesReport(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $dateRange = $this->getDateRange($period);

            // Check if invoices table exists and has data
            $tableExists = DB::select("SHOW TABLES LIKE 'invoices'");
            
            if (empty($tableExists)) {
                // Return empty report if invoices table doesn't exist
                return response()->json([
                    'success' => true,
                    'data' => [
                        'summary' => [
                            'total_amount' => 0,
                            'total_invoices' => 0,
                            'total_paid' => 0,
                            'total_pending' => 0,
                            'total_overdue' => 0
                        ],
                        'invoices' => [],
                        'period' => [
                            'start' => $dateRange[0],
                            'end' => $dateRange[1]
                        ],
                        'report_metadata' => [
                            'report_id' => 'INV-' . date('Ymd-His'),
                            'generated_at' => now()->toISOString()
                        ]
                    ]
                ]);
            }

            // Get invoices with related data
            $invoices = DB::table('invoices as i')
                ->leftJoin('users as creator', 'i.created_by', '=', 'creator.user_id')
                ->select(
                    'i.invoice_id as id',
                    'i.invoice_number',
                    'i.invoice_date',
                    'i.due_date',
                    'i.recipient_name',
                    'i.description',
                    'i.amount',
                    'i.status',
                    'creator.full_name as created_by_name'
                )
                ->whereBetween('i.invoice_date', $dateRange)
                ->orderBy('i.invoice_date', 'desc')
                ->get();

            // Calculate summary
            $summary = [
                'total_amount' => $invoices->sum('amount'),
                'total_invoices' => $invoices->count(),
                'total_paid' => $invoices->where('status', 'paid')->sum('amount'),
                'total_pending' => $invoices->whereIn('status', ['sent', 'draft'])->sum('amount'),
                'total_overdue' => $invoices->where('status', 'overdue')->sum('amount')
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => $summary,
                    'invoices' => $invoices,
                    'period' => [
                        'start' => $dateRange[0],
                        'end' => $dateRange[1]
                    ],
                    'report_metadata' => [
                        'report_id' => 'INV-' . date('Ymd-His'),
                        'generated_at' => now()->toISOString()
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch invoices report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get comprehensive financial overview for dashboard
     */
    public function getFinancialOverview(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            $dateRange = $this->getDateRange($period);

            // Get current school year and semester
            $currentSemester = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSemester->school_year ?? '2025-2026';
            $semester = $currentSemester->semester ?? '1st';

            // Total income from treasury transactions
            $totalIncome = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->whereIn('status', ['Approved', 'Paid'])
                ->whereBetween('date_recorded', $dateRange)
                ->sum('amount');

            // Total expenses from treasury transactions (only Paid)
            $totalExpenses = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('status', 'Paid')
                ->whereBetween('date_recorded', $dateRange)
                ->sum('amount');

            // Total payments from payments table
            $totalPayments = DB::table('payments')
                ->whereBetween('date_paid', $dateRange)
                ->sum('amount_paid');

            // Outstanding balances
            $outstandingBalances = DB::table('assessments as a')
                ->join('students as s', 'a.student_id', '=', 's.student_id')
                ->select(
                    'a.assessment_id',
                    'a.student_id',
                    DB::raw('CONCAT(s.last_name, ", ", s.first_name) as client'),
                    'a.total_amount',
                    DB::raw('(SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = a.student_id) as total_paid'),
                    DB::raw('(a.total_amount - (SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = a.student_id)) as outstanding_amount'),
                    'a.due_date'
                )
                ->where('a.total_amount', '>', 0)
                ->having('outstanding_amount', '>', 0)
                ->get();

            $totalOutstanding = $outstandingBalances->sum('outstanding_amount');

            // Bank accounts summary
            $bankAccounts = DB::table('bank_accounts')
                ->select('account_name', 'current_balance', 'account_type')
                ->where('account_category', 'internal')
                ->get();

            $totalBankBalance = $bankAccounts->sum('current_balance');

            return response()->json([
                'success' => true,
                'data' => [
                    'total_income' => floatval($totalIncome),
                    'total_expenses' => floatval($totalExpenses),
                    'net_cash_flow' => floatval($totalIncome - $totalExpenses),
                    'total_payments' => floatval($totalPayments),
                    'total_outstanding' => floatval($totalOutstanding),
                    'total_bank_balance' => floatval($totalBankBalance),
                    'outstanding_balances_count' => $outstandingBalances->count(),
                    'bank_accounts' => $bankAccounts,
                    'current_period' => [
                        'school_year' => $schoolYear,
                        'semester' => $semester,
                        'period' => $period
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch financial overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Export treasury report
     */
    public function exportReport(Request $request)
    {
        try {
            $period = $request->get('period', 'This Month');
            
            // In a real application, you would generate PDF or Excel file here
            // For now, we'll return a success message
            
            return response()->json([
                'success' => true,
                'message' => 'Report exported successfully',
                'filename' => 'treasury_report_' . strtolower(str_replace(' ', '_', $period)) . '_' . date('Y-m-d') . '.pdf'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Helper function to get date range based on period
     */
    private function getDateRange($period)
    {
        $now = Carbon::now();
        
        switch ($period) {
            case 'Today':
                return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
            case 'This Week':
                return [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()];
            case 'This Quarter':
                return [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()];
            case 'This Year':
                return [$now->copy()->startOfYear(), $now->copy()->endOfYear()];
            case 'This Month':
            default:
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
        }
    }
    
    /**
     * Helper function to get previous period date range
     */
    private function getPreviousDateRange($period)
    {
        $now = Carbon::now();
        
        switch ($period) {
            case 'Today':
                $prev = $now->copy()->subDay();
                return [$prev->copy()->startOfDay(), $prev->copy()->endOfDay()];
            case 'This Week':
                $prev = $now->copy()->subWeek();
                return [$prev->copy()->startOfWeek(), $prev->copy()->endOfWeek()];
            case 'This Quarter':
                $prev = $now->copy()->subQuarter();
                return [$prev->copy()->startOfQuarter(), $prev->copy()->endOfQuarter()];
            case 'This Year':
                $prev = $now->copy()->subYear();
                return [$prev->copy()->startOfYear(), $prev->copy()->endOfYear()];
            case 'This Month':
            default:
                $prev = $now->copy()->subMonth();
                return [$prev->copy()->startOfMonth(), $prev->copy()->endOfMonth()];
        }
    }
    
    /**
     * Helper function to get months for trend chart
     */
    private function getMonthsForPeriod($period)
    {
        $now = Carbon::now();
        $months = [];
        
        switch ($period) {
            case 'This Year':
                for ($i = 1; $i <= 12; $i++) {
                    $months[] = [
                        'month' => $i,
                        'year' => $now->year,
                        'label' => $now->copy()->month($i)->format('M')
                    ];
                }
                break;
            case 'This Quarter':
                $startMonth = $now->copy()->startOfQuarter()->month;
                for ($i = 0; $i < 3; $i++) {
                    $month = $startMonth + $i;
                    $months[] = [
                        'month' => $month,
                        'year' => $now->year,
                        'label' => $now->copy()->month($month)->format('M')
                    ];
                }
                break;
            default: // This Month and others show last 6 months
                for ($i = 5; $i >= 0; $i--) {
                    $date = $now->copy()->subMonths($i);
                    $months[] = [
                        'month' => $date->month,
                        'year' => $date->year,
                        'label' => $date->format('M')
                    ];
                }
                break;
        }
        
        return $months;
    }
}