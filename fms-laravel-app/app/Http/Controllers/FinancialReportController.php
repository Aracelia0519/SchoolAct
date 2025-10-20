<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    // Get financial dashboard data
    public function getDashboardData(Request $request)
    {
        try {
            $period = $request->get('period', '2024 Q1');
            
            // Extract year and quarter from period
            preg_match('/(\d{4}) Q(\d)/', $period, $matches);
            $year = $matches[1] ?? date('Y');
            $quarter = $matches[2] ?? 1;
            
            // Calculate date range for the quarter
            $startMonth = ($quarter - 1) * 3 + 1;
            $endMonth = $quarter * 3;
            $startDate = "{$year}-{$startMonth}-01";
            $endDate = date('Y-m-t', strtotime("{$year}-{$endMonth}-01"));
            
            // Get total revenue (income transactions)
            $revenue = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->where('status', 'Approved')
                ->whereBetween('date_recorded', [$startDate, $endDate])
                ->sum('amount');
            
            // Get total expenses (expense transactions)
            $expenses = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('status', 'Paid')
                ->whereBetween('date_recorded', [$startDate, $endDate])
                ->sum('amount');
            
            // Calculate net income
            $netIncome = $revenue - $expenses;
            
            // Calculate growth (compared to previous quarter)
            $prevQuarter = $quarter - 1;
            $prevYear = $year;
            if ($prevQuarter < 1) {
                $prevQuarter = 4;
                $prevYear = $year - 1;
            }
            
            $prevStartMonth = ($prevQuarter - 1) * 3 + 1;
            $prevEndMonth = $prevQuarter * 3;
            $prevStartDate = "{$prevYear}-{$prevStartMonth}-01";
            $prevEndDate = date('Y-m-t', strtotime("{$prevYear}-{$prevEndMonth}-01"));
            
            $prevRevenue = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->where('status', 'Approved')
                ->whereBetween('date_recorded', [$prevStartDate, $prevEndDate])
                ->sum('amount');
            
            $growth = $prevRevenue > 0 ? (($revenue - $prevRevenue) / $prevRevenue) * 100 : 0;
            
            return response()->json([
                'success' => true,
                'data' => [
                    'revenue' => floatval($revenue),
                    'expenses' => floatval($expenses),
                    'netIncome' => floatval($netIncome),
                    'growth' => round($growth, 2)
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
    
    // Get financial reports list
    public function getFinancialReports(Request $request)
    {
        try {
            $period = $request->get('period', '2024 Q1');
            
            $reports = [
                [
                    'id' => 1,
                    'title' => 'Official Treasury Transactions Report',
                    'description' => 'Comprehensive treasury transactions with official formatting',
                    'type' => 'official-treasury-report',
                    'lastUpdated' => date('Y-m-d')
                ],
                [
                    'id' => 2,
                    'title' => 'Official Invoices Report',
                    'description' => 'Complete invoices listing with official report format',
                    'type' => 'official-invoices-report',
                    'lastUpdated' => date('Y-m-d')
                ]
            ];
            
            return response()->json([
                'success' => true,
                'data' => $reports
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch financial reports',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    // Generate and download specific report
    public function downloadReport(Request $request, $reportType)
    {
        try {
            $period = $request->get('period', '2024 Q1');
            
            // Extract year and quarter from period
            preg_match('/(\d{4}) Q(\d)/', $period, $matches);
            $year = $matches[1] ?? date('Y');
            $quarter = $matches[2] ?? 1;
            
            // Calculate date range for the quarter
            $startMonth = ($quarter - 1) * 3 + 1;
            $endMonth = $quarter * 3;
            $startDate = "{$year}-{$startMonth}-01";
            $endDate = date('Y-m-t', strtotime("{$year}-{$endMonth}-01"));
            
            $reportData = [];
            
            switch ($reportType) {
                case 'official-treasury-report':
                    $reportData = $this->generateOfficialTreasuryReport($startDate, $endDate);
                    break;
                case 'official-invoices-report':
                    $reportData = $this->generateOfficialInvoicesReport($startDate, $endDate);
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid report type'
                    ], 400);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Report generated successfully',
                'report' => [
                    'type' => $reportType,
                    'period' => $period,
                    'generatedAt' => date('Y-m-d H:i:s'),
                    'data' => $reportData
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    // Get available period options
    public function getPeriodOptions()
    {
        try {
            // Get distinct years and quarters from treasury transactions
            $periods = DB::table('treasury_transactions')
                ->select(DB::raw('YEAR(date_recorded) as year, QUARTER(date_recorded) as quarter'))
                ->distinct()
                ->orderBy('year', 'desc')
                ->orderBy('quarter', 'desc')
                ->get();
            
            $periodOptions = [];
            foreach ($periods as $period) {
                $periodOptions[] = $period->year . ' Q' . $period->quarter;
            }
            
            // If no periods found, return default options
            if (empty($periodOptions)) {
                $currentYear = date('Y');
                $currentQuarter = ceil(date('n') / 3);
                for ($i = 0; $i < 4; $i++) {
                    $quarter = $currentQuarter - $i;
                    $year = $currentYear;
                    if ($quarter < 1) {
                        $quarter += 4;
                        $year--;
                    }
                    $periodOptions[] = $year . ' Q' . $quarter;
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => $periodOptions
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch period options',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    // Get detailed report data for viewing
    public function getReportData(Request $request, $reportType)
    {
        try {
            $period = $request->get('period', '2024 Q1');
            
            // Extract year and quarter from period
            preg_match('/(\d{4}) Q(\d)/', $period, $matches);
            $year = $matches[1] ?? date('Y');
            $quarter = $matches[2] ?? 1;
            
            // Calculate date range for the quarter
            $startMonth = ($quarter - 1) * 3 + 1;
            $endMonth = $quarter * 3;
            $startDate = "{$year}-{$startMonth}-01";
            $endDate = date('Y-m-t', strtotime("{$year}-{$endMonth}-01"));
            
            $reportData = [];
            
            switch ($reportType) {
                case 'official-treasury-report':
                    $reportData = $this->generateOfficialTreasuryReport($startDate, $endDate);
                    break;
                case 'official-invoices-report':
                    $reportData = $this->generateOfficialInvoicesReport($startDate, $endDate);
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid report type'
                    ], 400);
            }
            
            return response()->json([
                'success' => true,
                'data' => $reportData,
                'period' => $period,
                'reportType' => $reportType,
                'dateRange' => [
                    'start' => $startDate,
                    'end' => $endDate
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch report data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    // Official Treasury Transactions Report
    private function generateOfficialTreasuryReport($startDate, $endDate)
    {
        $transactions = DB::table('treasury_transactions as tt')
            ->leftJoin('users as recorded_by', 'tt.recorded_by', '=', 'recorded_by.user_id')
            ->leftJoin('users as reviewed_by', 'tt.reviewed_by', '=', 'reviewed_by.user_id')
            ->leftJoin('payments as p', 'tt.reference_id', '=', 'p.payment_id')
            ->leftJoin('students as s', 'p.student_id', '=', 's.student_id')
            ->leftJoin('expenses as e', 'tt.reference_id', '=', 'e.expense_id')
            ->select(
                'tt.transaction_id',
                'tt.type',
                'tt.reference_id',
                'tt.description',
                'tt.amount',
                'tt.date_recorded',
                'tt.status',
                'tt.remarks',
                'tt.school_year',
                'tt.semester',
                'tt.created_at',
                'tt.updated_at',
                'recorded_by.full_name as recorded_by_name',
                'reviewed_by.full_name as reviewed_by_name',
                's.first_name as student_first_name',
                's.last_name as student_last_name',
                's.student_id',
                'e.paid_to as expense_recipient',
                'e.category as expense_category'
            )
            ->whereBetween('tt.date_recorded', [$startDate, $endDate])
            ->orderBy('tt.date_recorded', 'desc')
            ->get();

        // Detailed summary with breakdown
        $summary = DB::table('treasury_transactions')
            ->select(
                DB::raw('SUM(CASE WHEN type = "income" AND status IN ("Approved", "Paid") THEN amount ELSE 0 END) as total_income'),
                DB::raw('SUM(CASE WHEN type = "expense" AND status IN ("Approved", "Paid") THEN amount ELSE 0 END) as total_expenses'),
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('COUNT(CASE WHEN type = "income" THEN 1 END) as income_count'),
                DB::raw('COUNT(CASE WHEN type = "expense" THEN 1 END) as expense_count'),
                DB::raw('COUNT(CASE WHEN status = "Pending" THEN 1 END) as pending_count'),
                DB::raw('COUNT(CASE WHEN status = "Approved" THEN 1 END) as approved_count'),
                DB::raw('COUNT(CASE WHEN status = "Paid" THEN 1 END) as paid_count'),
                DB::raw('COUNT(CASE WHEN status = "Rejected" THEN 1 END) as rejected_count')
            )
            ->whereBetween('date_recorded', [$startDate, $endDate])
            ->first();

        // Income by category (from payments)
        $incomeByCategory = DB::table('payments as p')
            ->join('treasury_transactions as tt', 'p.payment_id', '=', 'tt.reference_id')
            ->select('p.type', DB::raw('SUM(p.amount_paid) as total'))
            ->whereBetween('tt.date_recorded', [$startDate, $endDate])
            ->where('tt.type', 'income')
            ->groupBy('p.type')
            ->get();

        // Expenses by category
        $expensesByCategory = DB::table('expenses as e')
            ->join('treasury_transactions as tt', 'e.expense_id', '=', 'tt.reference_id')
            ->select('e.category', DB::raw('SUM(e.amount) as total'))
            ->whereBetween('tt.date_recorded', [$startDate, $endDate])
            ->where('tt.type', 'expense')
            ->groupBy('e.category')
            ->get();

        return [
            'transactions' => $transactions,
            'summary' => $summary,
            'income_by_category' => $incomeByCategory,
            'expenses_by_category' => $expensesByCategory,
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
                'quarter' => ceil(date('n', strtotime($startDate)) / 3)
            ],
            'report_metadata' => [
                'generated_at' => date('Y-m-d H:i:s'),
                'report_type' => 'Official Treasury Transactions Report',
                'institution' => 'Private College School'
            ]
        ];
    }

    // Official Invoices Report
    private function generateOfficialInvoicesReport($startDate, $endDate)
    {
        $invoices = DB::table('invoices as i')
            ->leftJoin('users as creator', 'i.created_by', '=', 'creator.user_id')
            ->leftJoin('budgets as b', 'i.budget_id', '=', 'b.budget_id')
            ->leftJoin('accounting_entries as ae', 'i.invoice_id', '=', 'ae.invoice_id')
            ->select(
                'i.invoice_id',
                'i.invoice_number',
                'i.invoice_date',
                'i.due_date',
                'i.recipient_name',
                'i.recipient_email',
                'i.recipient_address',
                'i.description',
                'i.quantity',
                'i.price_per_unit',
                'i.amount',
                'i.category',
                'i.status',
                'i.notes',
                'i.created_at',
                'i.updated_at',
                'creator.full_name as created_by_name',
                'b.category as budget_category',
                'b.planned_amount as budget_amount',
                'ae.entry_date as accounting_entry_date',
                'ae.entry_type as accounting_entry_type'
            )
            ->whereBetween('i.invoice_date', [$startDate, $endDate])
            ->orderBy('i.invoice_date', 'desc')
            ->get();

        // Comprehensive summary
        $summary = DB::table('invoices')
            ->select(
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as total_paid'),
                DB::raw('SUM(CASE WHEN status = "sent" THEN amount ELSE 0 END) as total_pending'),
                DB::raw('SUM(CASE WHEN status = "overdue" THEN amount ELSE 0 END) as total_overdue'),
                DB::raw('SUM(CASE WHEN status = "draft" THEN amount ELSE 0 END) as total_draft'),
                DB::raw('COUNT(CASE WHEN status = "paid" THEN 1 END) as paid_count'),
                DB::raw('COUNT(CASE WHEN status = "sent" THEN 1 END) as sent_count'),
                DB::raw('COUNT(CASE WHEN status = "overdue" THEN 1 END) as overdue_count'),
                DB::raw('COUNT(CASE WHEN status = "draft" THEN 1 END) as draft_count'),
                DB::raw('COUNT(CASE WHEN status = "cancelled" THEN 1 END) as cancelled_count')
            )
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->first();

        // Invoices by category
        $invoicesByCategory = DB::table('invoices')
            ->select('category', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->groupBy('category')
            ->get();

        // Aging analysis
        $agingAnalysis = DB::table('invoices')
            ->select(
                DB::raw('CASE 
                    WHEN DATEDIFF(CURDATE(), due_date) <= 0 THEN "Not Due"
                    WHEN DATEDIFF(CURDATE(), due_date) BETWEEN 1 AND 30 THEN "1-30 Days"
                    WHEN DATEDIFF(CURDATE(), due_date) BETWEEN 31 AND 60 THEN "31-60 Days"
                    WHEN DATEDIFF(CURDATE(), due_date) BETWEEN 61 AND 90 THEN "61-90 Days"
                    ELSE "Over 90 Days"
                END as aging_bucket'),
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->where('status', 'sent')
            ->groupBy('aging_bucket')
            ->get();

        return [
            'invoices' => $invoices,
            'summary' => $summary,
            'invoices_by_category' => $invoicesByCategory,
            'aging_analysis' => $agingAnalysis,
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
                'quarter' => ceil(date('n', strtotime($startDate)) / 3)
            ],
            'report_metadata' => [
                'generated_at' => date('Y-m-d H:i:s'),
                'report_type' => 'Official Invoices Report',
                'institution' => 'Private College School'
            ]
        ];
    }
}