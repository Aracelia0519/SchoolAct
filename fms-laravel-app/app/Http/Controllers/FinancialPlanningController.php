<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialPlanningController extends Controller
{
    // Get overview statistics
    public function getOverviewStats()
{
    try {
        // Get current school year and semester from settings
        $currentSettings = DB::table('semester_settings')
            ->orderBy('id', 'desc')
            ->first();

        if (!$currentSettings) {
            return response()->json([
                'totalBudget' => 0,
                'totalSpent' => 0,
                'remainingBudget' => 0,
                'availableFunds' => 0,
                'departments' => 0,
                'activeSemesters' => 0
            ]);
        }

        $schoolYear = $currentSettings->school_year;
        $semester = $currentSettings->semester;

        // Calculate total budget (sum of all planned amounts from budgets table)
        $totalBudget = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('planned_amount');

        // ✅ FIXED: Calculate total spent from budgets.actual_amount instead of expenses table
        $totalSpent = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('actual_amount');

        // Calculate current available funds (total income - total allocated budget for current semester)
        $totalIncome = DB::table('treasury_transactions')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->where('type', 'income')
            ->where('status', 'Approved')
            ->sum('amount');

        // ✅ FIXED: Use total budget allocation as "expenses" for available funds calculation
        $totalAllocatedBudget = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('planned_amount');

        $availableFunds = $totalIncome - $totalAllocatedBudget;

        // Count departments (from courses table)
        $departmentsCount = DB::table('courses')->count();

        // Count active semesters (always 1 for current implementation)
        $activeSemesters = 1;

        return response()->json([
            'totalBudget' => floatval($totalBudget),
            'totalSpent' => floatval($totalSpent),
            'remainingBudget' => floatval($totalBudget - $totalSpent),
            'availableFunds' => floatval($availableFunds),
            'departments' => $departmentsCount,
            'activeSemesters' => $activeSemesters
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to fetch overview stats: ' . $e->getMessage()
        ], 500);
    }
}

    // Get department budgets
    public function getDepartmentBudgets()
    {
        try {
            $currentSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            if (!$currentSettings) {
                return response()->json([]);
            }

            $schoolYear = $currentSettings->school_year;
            $semester = $currentSettings->semester;

            // Fetch budgets directly (no course join)
            $budgets = DB::table('budgets')
                ->where('school_year', $schoolYear)
                ->where('semester', $semester)
                ->select(
                    'budgets.budget_id as id',
                    'budgets.category',
                    'budgets.school_year',
                    'budgets.semester',
                    'budgets.planned_amount as allocated',
                    'budgets.actual_amount as spent',
                    DB::raw('(budgets.planned_amount - budgets.actual_amount) as remaining'),
                    // In getDepartmentBudgets() method, replace the status calculation with:
                    DB::raw('CASE 
                        WHEN budgets.planned_amount = 0 THEN "no-budget"
                        WHEN (budgets.actual_amount / budgets.planned_amount) <= 1.0 THEN "on-track"
                        WHEN (budgets.actual_amount / budgets.planned_amount) <= 1.15 THEN "watch"
                        ELSE "over-budget"
                    END as status'),
                    DB::raw('ROUND(
                        CASE 
                            WHEN budgets.planned_amount > 0 
                            THEN (budgets.actual_amount / budgets.planned_amount) * 100 
                            ELSE 0 
                        END, 0
                    ) as progress')
                )
                ->get();

            return response()->json($budgets);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch department budgets: ' . $e->getMessage()
            ], 500);
        }
    }


    // Get financial plans
    public function getFinancialPlans()
    {
        try {
            // Return empty array since we don't have a financial_plans table
            return response()->json([]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch financial plans: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get budget utilization
    public function getBudgetUtilization()
{
    try {
        $currentSettings = DB::table('semester_settings')
            ->orderBy('id', 'desc')
            ->first();

        if (!$currentSettings) {
            return response()->json(['utilization' => 0]);
        }

        $schoolYear = $currentSettings->school_year;
        $semester = $currentSettings->semester;

        $totalBudget = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('planned_amount');

        // ✅ FIXED: Use budgets.actual_amount instead of expenses table
        $totalSpent = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('actual_amount');

        $utilization = $totalBudget > 0 ? ($totalSpent / $totalBudget) * 100 : 0;

        return response()->json(['utilization' => round($utilization, 1)]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to fetch budget utilization: ' . $e->getMessage()
        ], 500);
    }
}

    // Create new budget
    public function createBudget(Request $request)
{
    try {
        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'planned_amount' => 'required|numeric|min:0',
            'school_year' => 'required|string',
            'semester' => 'required|in:1st,2nd'
        ]);

        // Get current semester settings
        $currentSettings = DB::table('semester_settings')
            ->orderBy('id', 'desc')
            ->first();

        if (!$currentSettings) {
            return response()->json([
                'error' => 'No semester settings found'
            ], 400);
        }

        $schoolYear = $currentSettings->school_year;
        $semester = $currentSettings->semester;

        // Calculate total income from treasury_transactions
        $totalIncome = DB::table('treasury_transactions')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->where('type', 'income')
            ->where('status', 'Approved')
            ->sum('amount');

        // ✅ Calculate total expenses from budgets table instead of treasury_transactions
        $totalExpenses = DB::table('budgets')
            ->where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->sum('planned_amount');

        // Calculate available funds
        $availableFunds = $totalIncome - $totalExpenses;

        // Check if new budget exceeds available funds
        if ($validated['planned_amount'] > $availableFunds) {
            return response()->json([
                'error' => 'Budget exceeds available funds. Available: ' . number_format($availableFunds, 2) . 
                          ', Requested: ' . number_format($validated['planned_amount'], 2)
            ], 400);
        }

        // Insert new budget
        $budgetId = DB::table('budgets')->insertGetId([
            'category' => $validated['category'],
            'planned_amount' => $validated['planned_amount'],
            'actual_amount' => 0,
            'school_year' => $schoolYear,
            'semester' => $semester,
            'created_at' => now()
        ]);

        return response()->json([
            'message' => 'Budget created successfully and funds reserved',
            'budget_id' => $budgetId
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to create budget: ' . $e->getMessage()
        ], 500);
    }
}


    // Export financial report
    public function exportFinancialReport()
    {
        try {
            // This would generate and return a PDF/Excel file in a real implementation
            return response()->json([
                'message' => 'Financial report export functionality would be implemented here',
                'download_url' => '#'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to export report: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get budget status counts
    public function getBudgetStatusCounts()
    {
        try {
            $budgets = $this->getDepartmentBudgets()->getData();
            
            if (isset($budgets->error)) {
                return response()->json([
                    'onTrack' => 0,
                    'overBudget' => 0
                ]);
            }

            $onTrack = collect($budgets)->where('status', 'on-track')->count();
            $overBudget = collect($budgets)->where('status', 'over-budget')->count();

            return response()->json([
                'onTrack' => $onTrack,
                'overBudget' => $overBudget
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch budget status counts: ' . $e->getMessage()
            ], 500);
        }
    }
}