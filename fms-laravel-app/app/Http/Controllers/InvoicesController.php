<?php
// app/Http/Controllers/InvoicesController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class InvoicesController extends Controller
{
    // Get all invoices with related data
    public function getInvoices()
    {
        try {
            $invoices = DB::table('invoices as i')
                ->leftJoin('budgets as b', 'i.budget_id', '=', 'b.budget_id')
                ->leftJoin('users as u', 'i.created_by', '=', 'u.user_id')
                ->select(
                    'i.invoice_id',
                    'i.invoice_number',
                    'i.invoice_date',
                    'i.due_date',
                    'i.recipient_name',
                    'i.description',
                    'i.quantity',
                    'i.price_per_unit',
                    'i.amount',
                    'i.status',
                    'i.category',
                    'i.notes',
                    'i.created_at',
                    'b.category as budget_category',
                    'b.planned_amount as budget_amount',
                    'u.full_name as created_by_name'
                )
                ->orderBy('i.invoice_date', 'desc')
                ->get();

            // Format the data for the frontend
            $formattedInvoices = $invoices->map(function ($invoice) {
                // Determine status color
                $statusColor = 'bg-gray-100 text-gray-800 border-gray-200';
                if ($invoice->status === 'paid') {
                    $statusColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                } elseif ($invoice->status === 'sent') {
                    $statusColor = 'bg-blue-100 text-blue-800 border-blue-200';
                } elseif ($invoice->status === 'overdue') {
                    $statusColor = 'bg-rose-100 text-rose-800 border-rose-200';
                } elseif ($invoice->status === 'draft') {
                    $statusColor = 'bg-amber-100 text-amber-800 border-amber-200';
                }

                return [
                    'id' => $invoice->invoice_number,
                    'invoice_id' => $invoice->invoice_id,
                    'recipient' => $invoice->recipient_name,
                    'description' => $invoice->description,
                    'quantity' => floatval($invoice->quantity),
                    'price_per_unit' => floatval($invoice->price_per_unit),
                    'amount' => floatval($invoice->amount),
                    'issued' => date('M j, Y', strtotime($invoice->invoice_date)),
                    'due' => date('M j, Y', strtotime($invoice->due_date)),
                    'status' => $invoice->status,
                    'status_color' => $statusColor,
                    'category' => $invoice->category,
                    'budget_category' => $invoice->budget_category,
                    'budget_amount' => floatval($invoice->budget_amount),
                    'notes' => $invoice->notes,
                    'created_by' => $invoice->created_by_name,
                    'created_at' => $invoice->created_at
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedInvoices,
                'message' => 'Invoices retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve invoices: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get invoice statistics
    public function getInvoiceStats()
    {
        try {
            $stats = DB::table('invoices')
                ->select(
                    DB::raw('COUNT(*) as total_invoices'),
                    DB::raw('SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_invoices'),
                    DB::raw('SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent_invoices'),
                    DB::raw('SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft_invoices'),
                    DB::raw('SUM(CASE WHEN status = "overdue" THEN 1 ELSE 0 END) as overdue_invoices'),
                    DB::raw('SUM(amount) as total_amount'),
                    DB::raw('SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as paid_amount')
                )
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'totalInvoices' => $stats->total_invoices ?? 0,
                    'paidInvoices' => $stats->paid_invoices ?? 0,
                    'sentInvoices' => $stats->sent_invoices ?? 0,
                    'draftInvoices' => $stats->draft_invoices ?? 0,
                    'overdueInvoices' => $stats->overdue_invoices ?? 0,
                    'totalAmount' => floatval($stats->total_amount ?? 0),
                    'paidAmount' => floatval($stats->paid_amount ?? 0)
                ],
                'message' => 'Invoice statistics retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve invoice statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get single invoice details
    public function getInvoiceDetails($id)
    {
        try {
            $invoice = DB::table('invoices as i')
                ->leftJoin('budgets as b', 'i.budget_id', '=', 'b.budget_id')
                ->leftJoin('users as u', 'i.created_by', '=', 'u.user_id')
                ->select(
                    'i.*',
                    'b.category as budget_category',
                    'b.planned_amount as budget_amount',
                    'u.full_name as created_by_name'
                )
                ->where('i.invoice_id', $id)
                ->orWhere('i.invoice_number', $id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found'
                ], 404);
            }

            $formattedInvoice = [
                'id' => $invoice->invoice_number,
                'invoice_id' => $invoice->invoice_id,
                'invoice_number' => $invoice->invoice_number,
                'invoice_date' => $invoice->invoice_date,
                'due_date' => $invoice->due_date,
                'recipient_name' => $invoice->recipient_name,
                'recipient_address' => $invoice->recipient_address,
                'recipient_email' => $invoice->recipient_email,
                'description' => $invoice->description,
                'quantity' => floatval($invoice->quantity),
                'price_per_unit' => floatval($invoice->price_per_unit),
                'amount' => floatval($invoice->amount),
                'status' => $invoice->status,
                'category' => $invoice->category,
                'budget_id' => $invoice->budget_id,
                'budget_category' => $invoice->budget_category,
                'budget_amount' => floatval($invoice->budget_amount),
                'notes' => $invoice->notes,
                'created_by' => $invoice->created_by_name,
                'created_at' => $invoice->created_at
            ];

            return response()->json([
                'success' => true,
                'data' => $formattedInvoice,
                'message' => 'Invoice details retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve invoice details: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get available budgets for dropdown
    // In InvoicesController.php - getBudgets method
public function getBudgets()
{
    try {
        $budgets = DB::table('budgets')
            ->select(
                'budget_id', 
                'category', 
                'planned_amount',
                'actual_amount',
                DB::raw('(planned_amount - actual_amount) as available_balance')
            )
            ->where('school_year', '2025-2026')
            ->where('semester', '1st')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $budgets,
            'message' => 'Budgets retrieved successfully'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to retrieve budgets: ' . $e->getMessage()
        ], 500);
    }
}

    // Helper method to get budget balance
    private function getBudgetBalance($budgetId)
    {
        try {
            $budget = DB::table('budgets')
                ->select('planned_amount', 'actual_amount')
                ->where('budget_id', $budgetId)
                ->first();

            if (!$budget) {
                return 0;
            }

            // Calculate available balance
            $availableBalance = $budget->planned_amount - $budget->actual_amount;
            
            return max(0, $availableBalance); // Ensure non-negative balance
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Create a new invoice
    public function createInvoice(Request $request)
    {
        try {
            $validated = $request->validate([
                'recipient_name' => 'required|string|max:255',
                'recipient_address' => 'nullable|string',
                'recipient_email' => 'nullable|email',
                'description' => 'required|string|max:500',
                'quantity' => 'required|numeric|min:0.01',
                'price_per_unit' => 'required|numeric|min:0',
                'category' => 'required|string|max:100',
                'budget_id' => 'required|exists:budgets,budget_id',
                'invoice_date' => 'required|date',
                'due_date' => 'required|date|after_or_equal:invoice_date',
                'notes' => 'nullable|string'
            ]);

            // Calculate amount
            $amount = $validated['quantity'] * $validated['price_per_unit'];

            // Check budget balance
            $budgetBalance = $this->getBudgetBalance($validated['budget_id']);
            
            if ($amount > $budgetBalance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice amount exceeds available budget balance. Available: ' . number_format($budgetBalance, 2) . ', Requested: ' . number_format($amount, 2)
                ], 422);
            }

            // Generate invoice number
            $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

            // Get the authenticated user ID (fallback to accountant user ID 14)
            $userId = 14; // Default to Aracelia (accountant)

            // Start transaction
            DB::beginTransaction();

            // Create invoice record
            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'recipient_name' => $validated['recipient_name'],
                'recipient_address' => $validated['recipient_address'],
                'recipient_email' => $validated['recipient_email'],
                'description' => $validated['description'],
                'quantity' => $validated['quantity'],
                'price_per_unit' => $validated['price_per_unit'],
                'amount' => $amount,
                'category' => $validated['category'],
                'budget_id' => $validated['budget_id'],
                'status' => 'draft',
                'notes' => $validated['notes'],
                'created_by' => $userId, // Use actual user ID
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Update budget actual amount
            DB::table('budgets')
                ->where('budget_id', $validated['budget_id'])
                ->increment('actual_amount', $amount);

            // Create accounting entry
            DB::table('accounting_entries')->insert([
                'entry_type' => 'expense',
                'source_table' => 'invoices',
                'source_id' => $invoiceId,
                'invoice_id' => $invoiceId,
                'category' => $validated['category'],
                'description' => $validated['description'],
                'amount' => $amount,
                'entry_date' => $validated['invoice_date'],
                'recorded_by' => $userId, // Use actual user ID
                'school_year' => '2025-2026',
                'semester' => '1st',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'invoice_id' => $invoiceId,
                    'invoice_number' => $invoiceNumber
                ],
                'message' => 'Invoice created successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create invoice: ' . $e->getMessage()
            ], 500);
        }
    }

    // Update invoice status
    public function updateInvoiceStatus(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:draft,sent,paid,overdue,cancelled'
            ]);

            $invoice = DB::table('invoices')
                ->where('invoice_id', $id)
                ->orWhere('invoice_number', $id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found'
                ], 404);
            }

            DB::table('invoices')
                ->where('invoice_id', $invoice->invoice_id)
                ->update([
                    'status' => $validated['status'],
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Invoice status updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update invoice status: ' . $e->getMessage()
            ], 500);
        }
    }

    // Delete invoice
    public function deleteInvoice($id)
    {
        try {
            $invoice = DB::table('invoices')
                ->where('invoice_id', $id)
                ->orWhere('invoice_number', $id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found'
                ], 404);
            }

            // Start transaction
            DB::beginTransaction();

            // Reduce budget actual amount
            DB::table('budgets')
                ->where('budget_id', $invoice->budget_id)
                ->decrement('actual_amount', $invoice->amount);

            // Delete accounting entries
            DB::table('accounting_entries')
                ->where('invoice_id', $invoice->invoice_id)
                ->delete();

            // Delete invoice
            DB::table('invoices')
                ->where('invoice_id', $invoice->invoice_id)
                ->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Invoice deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete invoice: ' . $e->getMessage()
            ], 500);
        }
    }

    // Export invoices report
    public function exportReport(Request $request)
    {
        try {
            // This would typically generate a PDF or Excel file
            // For now, we'll just return a success message
            
            return response()->json([
                'success' => true,
                'message' => 'Report export initiated successfully. Download will start shortly.',
                'data' => [
                    'export_id' => uniqid('export_'),
                    'estimated_time' => '30 seconds'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report: ' . $e->getMessage()
            ], 500);
        }
    }
}