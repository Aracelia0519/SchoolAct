<?php
// app/Http/Controllers/AccountantDashboardController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountantDashboardController extends Controller
{
    /**
     * Get dashboard overview data
     */
    public function getDashboardData()
    {
        try {
            // Get current school year and semester from settings
            $currentSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSettings->school_year ?? '2025-2026';
            $semester = $currentSettings->semester ?? '1st';

            // Calculate total revenue (income transactions with Approved status)
            $totalRevenue = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->where('status', 'Approved')
                ->sum('amount');

            // Calculate total expenses (expense transactions with Approved status)
            $totalExpenses = DB::table('treasury_transactions')
                ->where('type', 'expense')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->where('status', 'Paid')
                ->sum('amount');

            // Calculate net profit
            $netProfit = $totalRevenue - $totalExpenses;

            // Calculate growth percentage (compared to previous period)
            $previousRevenue = DB::table('treasury_transactions')
                ->where('type', 'income')
                ->where('school_year', '2024-2025') // Adjust based on your logic
                ->where('semester', '2nd')
                ->where('status', 'Approved')
                ->sum('amount');

            $growthPercentage = $previousRevenue > 0 ? 
                (($totalRevenue - $previousRevenue) / $previousRevenue) * 100 : 100; // 100% growth if no previous data

            // Get budget data
            $budgetData = DB::table('budgets')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->get();

            $totalBudget = $budgetData->sum('planned_amount');
            $totalActual = $budgetData->sum('actual_amount');

            // Get cash flow data (net of approved income and expenses)
            $cashFlow = DB::table('treasury_transactions')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->whereIn('status', ['Approved', 'Paid'])
                ->sum(DB::raw('CASE WHEN type = "income" THEN amount ELSE -amount END'));

            return response()->json([
                'success' => true,
                'data' => [
                    'financialData' => [
                        'revenue' => floatval($totalRevenue),
                        'expenses' => floatval($totalExpenses),
                        'profit' => floatval($netProfit),
                        'budget' => floatval($totalBudget),
                        'growth' => round($growthPercentage, 2),
                        'cashFlow' => floatval($cashFlow)
                    ],
                    'budgetData' => $budgetData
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

    /**
     * Get revenue and expenses trends
     */
    public function getFinancialTrends()
    {
        try {
            $currentSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSettings->school_year ?? '2025-2026';
            $semester = $currentSettings->semester ?? '1st';

            // Get monthly trends for the current semester (only approved transactions)
            $trends = DB::table('treasury_transactions')
                ->select(
                    DB::raw('MONTH(date_recorded) as month_number'),
                    DB::raw('MONTHNAME(date_recorded) as month_name'),
                    DB::raw('SUM(CASE WHEN type = "income" AND status = "Approved" THEN amount ELSE 0 END) as revenue'),
                    DB::raw('SUM(CASE WHEN type = "expense" AND status = "Paid" THEN amount ELSE 0 END) as expenses')
                )
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->groupBy('month_number', 'month_name')
                ->orderBy('month_number')
                ->get();

            // Format the data for the frontend
            $formattedTrends = $trends->map(function($item) {
                return [
                    'month' => $item->month_name,
                    'revenue' => floatval($item->revenue),
                    'expenses' => floatval($item->expenses)
                ];
            });

            // If no data, return sample data for current month
            

            return response()->json([
                'success' => true,
                'data' => $formattedTrends
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch financial trends',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get budget vs actual comparison
     */
    public function getBudgetVsActual()
    {
        try {
            $currentSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSettings->school_year ?? '2025-2026';
            $semester = $currentSettings->semester ?? '1st';

            // Get budget categories with actual spending
            $budgetData = DB::table('budgets as b')
                ->leftJoin('treasury_transactions as t', function($join) {
                    $join->on('b.category', '=', DB::raw('LOWER(t.description)'))
                         ->where('t.type', 'expense')
                         ->where('t.status', 'Paid');
                })
                ->select(
                    'b.category',
                    'b.planned_amount',
                    DB::raw('COALESCE(SUM(t.amount), 0) as actual_amount'),
                    DB::raw('(b.planned_amount - COALESCE(SUM(t.amount), 0)) as variance')
                )
                ->where('b.school_year', $schoolYear)
                ->where('b.semester', $semester)
                ->groupBy('b.category', 'b.planned_amount')
                ->get();

            // Format the data
            $formattedData = $budgetData->map(function($item) {
                return [
                    'category' => ucwords(str_replace('_', ' ', $item->category)),
                    'planned_amount' => floatval($item->planned_amount),
                    'actual_amount' => floatval($item->actual_amount),
                    'variance' => floatval($item->variance)
                ];
            });

            // If no budget data, return sample data based on common categories
            

            return response()->json([
                'success' => true,
                'data' => $formattedData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch budget vs actual data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get recent financial activities
     */
    public function getRecentActivities()
    {
        try {
            $currentSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $currentSettings->school_year ?? '2025-2026';
            $semester = $currentSettings->semester ?? '1st';

            // Get recent transactions (both income and expenses)
            $recentActivities = DB::table('treasury_transactions')
                ->select(
                    'transaction_id',
                    'description',
                    'amount',
                    'type',
                    'status',
                    'date_recorded'
                )
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->orderBy('date_recorded', 'desc')
                ->limit(10)
                ->get();

            // Format the data
            $formattedActivities = $recentActivities->map(function($activity) {
                return [
                    'transaction_id' => $activity->transaction_id,
                    'description' => $activity->description,
                    'amount' => floatval($activity->amount),
                    'type' => $activity->type,
                    'status' => $activity->status,
                    'date_recorded' => $activity->date_recorded
                ];
            });

            // If no recent activities, return sample data based on actual treasury transactions
            

            return response()->json([
                'success' => true,
                'data' => $formattedActivities
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch recent activities',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}