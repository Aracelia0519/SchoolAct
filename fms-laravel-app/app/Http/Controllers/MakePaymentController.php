<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MakePaymentController extends Controller
{
    /**
     * Get payment categories
     */
    public function getPaymentCategories()
    {
        $categories = [
            [
                'id' => 1,
                'name' => 'Vendor Payments',
                'description' => 'Pay suppliers, contractors, and service providers',
                'icon' => 'fas fa-truck',
                'color' => 'bg-gradient-to-br from-blue-500 to-blue-600',
                'accentColor' => 'text-blue-600',
                'category' => 'external'
            ],
            [
                'id' => 2,
                'name' => 'Utility Bills',
                'description' => 'Electricity, water, internet, and other utilities',
                'icon' => 'fas fa-bolt',
                'color' => 'bg-gradient-to-br from-yellow-500 to-yellow-600',
                'accentColor' => 'text-yellow-600',
                'category' => 'operational'
            ],
            [
                'id' => 3,
                'name' => 'Staff Salaries',
                'description' => 'Employee payroll and compensation',
                'icon' => 'fas fa-users',
                'color' => 'bg-gradient-to-br from-green-500 to-green-600',
                'accentColor' => 'text-green-600',
                'category' => 'internal'
            ],
            [
                'id' => 4,
                'name' => 'Operational Costs',
                'description' => 'Office supplies, maintenance, and daily expenses',
                'icon' => 'fas fa-cogs',
                'color' => 'bg-gradient-to-br from-purple-500 to-purple-600',
                'accentColor' => 'text-purple-600',
                'category' => 'operational'
            ],
            [
                'id' => 5,
                'name' => 'Reimbursements',
                'description' => 'Employee expense reimbursements',
                'icon' => 'fas fa-receipt',
                'color' => 'bg-gradient-to-br from-red-500 to-red-600',
                'accentColor' => 'text-red-600',
                'category' => 'internal'
            ],
            [
                'id' => 6,
                'name' => 'Rent & Lease',
                'description' => 'Property rentals and equipment leases',
                'icon' => 'fas fa-building',
                'color' => 'bg-gradient-to-br from-indigo-500 to-indigo-600',
                'accentColor' => 'text-indigo-600',
                'category' => 'operational'
            ]
        ];

        return response()->json([
            'success' => true,
            'categories' => $categories
        ]);
    }

    /**
     * Get payment statistics
     */
    public function getPaymentStats()
    {
        try {
            // Get current semester settings
            $semesterSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $semesterSettings->school_year ?? '2025-2026';
            $semester = $semesterSettings->semester ?? '1st';

            // Pending Payments (expenses with pending treasury transactions)
            $pendingPayments = DB::table('expenses')
                ->join('treasury_transactions', 'expenses.expense_id', '=', 'treasury_transactions.reference_id')
                ->where('treasury_transactions.type', 'expense')
                ->where('treasury_transactions.status', 'Pending')
                ->where('expenses.school_year', $schoolYear)
                ->where('expenses.semester', $semester)
                ->sum('expenses.amount');

            // This Month Payments
            $thisMonthPayments = DB::table('expenses')
                ->join('treasury_transactions', 'expenses.expense_id', '=', 'treasury_transactions.reference_id')
                ->where('treasury_transactions.type', 'expense')
                ->where('treasury_transactions.status', 'Paid')
                ->whereMonth('expenses.date_paid', date('m'))
                ->whereYear('expenses.date_paid', date('Y'))
                ->where('expenses.school_year', $schoolYear)
                ->where('expenses.semester', $semester)
                ->sum('expenses.amount');

            // Vendors Count (unique payees)
            $vendorsCount = DB::table('expenses')
                ->where('expenses.school_year', $schoolYear)
                ->where('expenses.semester', $semester)
                ->distinct('paid_to')
                ->count('paid_to');

            // Due Soon (payments due within 7 days)
            $dueSoon = DB::table('expenses')
                ->join('treasury_transactions', 'expenses.expense_id', '=', 'treasury_transactions.reference_id')
                ->where('treasury_transactions.type', 'expense')
                ->where('treasury_transactions.status', 'Approved')
                ->where('expenses.school_year', $schoolYear)
                ->where('expenses.semester', $semester)
                ->whereBetween('expenses.date_paid', [now(), now()->addDays(7)])
                ->sum('expenses.amount');

            return response()->json([
                'success' => true,
                'stats' => [
                    'pending_payments' => $pendingPayments ?? 0,
                    'this_month' => $thisMonthPayments ?? 0,
                    'vendors_count' => $vendorsCount ?? 0,
                    'due_soon' => $dueSoon ?? 0
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch payment stats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get treasury payments for display
     */
    public function getTreasuryPayments()
    {
        try {
            $payments = DB::table('treasury_transactions')
                ->select(
                    'treasury_transactions.transaction_id',
                    'treasury_transactions.description',
                    'treasury_transactions.amount',
                    'treasury_transactions.date_recorded',
                    'treasury_transactions.status',
                    'treasury_transactions.remarks',
                    'treasury_transactions.school_year',
                    'treasury_transactions.semester',
                    'treasury_transactions.created_at',
                    'treasury_transactions.updated_at',
                    'expenses.paid_to',
                    'expenses.payment_method',
                    'expenses.date_paid',
                    'expenses.category'
                )
                ->leftJoin('expenses', 'treasury_transactions.reference_id', '=', 'expenses.expense_id')
                ->where('treasury_transactions.type', 'expense')
                ->orderBy('treasury_transactions.date_recorded', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'payments' => $payments
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch treasury payments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get invoices with draft status
     */
    public function getInvoices()
    {
        try {
            $invoices = DB::table('invoices')
                ->select(
                    'invoices.*',
                    'budgets.category as budget_category',
                    'users.full_name as created_by_name'
                )
                ->leftJoin('budgets', 'invoices.budget_id', '=', 'budgets.budget_id')
                ->leftJoin('users', 'invoices.created_by', '=', 'users.user_id')
                ->where('invoices.status', 'draft')
                ->orderBy('invoices.invoice_date', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'invoices' => $invoices
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch invoices: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get invoice details by ID
     */
    public function getInvoiceDetails($invoiceId)
    {
        try {
            $invoice = DB::table('invoices')
                ->select(
                    'invoices.*',
                    'budgets.category as budget_category',
                    'budgets.planned_amount as budget_amount',
                    'users.full_name as created_by_name'
                )
                ->leftJoin('budgets', 'invoices.budget_id', '=', 'budgets.budget_id')
                ->leftJoin('users', 'invoices.created_by', '=', 'users.user_id')
                ->where('invoices.invoice_id', $invoiceId)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'invoice' => $invoice
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch invoice details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process invoice payment
     */
    public function processInvoicePayment(Request $request)
    {
        try {
            $validated = $request->validate([
                'invoice_id' => 'required|integer|exists:invoices,invoice_id',
                'payment_method' => 'required|string|in:bank-transfer,check,cash,online',
                'payment_date' => 'required|date',
                'notes' => 'nullable|string'
            ]);

            // Get user from token manually (similar to PaymentController)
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

            // Get invoice details
            $invoice = DB::table('invoices')
                ->where('invoice_id', $validated['invoice_id'])
                ->where('status', 'draft')
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found or already processed'
                ], 404);
            }

            // Get current semester settings
            $semesterSettings = DB::table('semester_settings')
                ->orderBy('id', 'desc')
                ->first();

            $schoolYear = $semesterSettings->school_year ?? '2025-2026';
            $semester = $semesterSettings->semester ?? '1st';

            // Generate auto reference number
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));

            // Update invoice status to 'sent' (not paid yet - payment is just scheduled)
            DB::table('invoices')
                ->where('invoice_id', $validated['invoice_id'])
                ->update([
                    'status' => 'sent', // Changed back to 'sent' - not paid yet
                    'updated_at' => now()
                ]);

            // Insert into expenses table
            $expenseId = DB::table('expenses')->insertGetId([
                'category' => $invoice->category ?? 'Invoice Payment',
                'description' => $invoice->description,
                'amount' => $invoice->amount,
                'paid_to' => $invoice->recipient_name,
                'payment_method' => $validated['payment_method'],
                'date_paid' => $validated['payment_date'],
                'recorded_by' => $userId, // Use the user ID we obtained
                'school_year' => $schoolYear,
                'semester' => $semester,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Insert into treasury_transactions table with Pending status
            $transactionId = DB::table('treasury_transactions')->insertGetId([
                'type' => 'expense',
                'reference_id' => $expenseId, // Link to the expense record
                'description' => 'Invoice Payment - ' . $invoice->description,
                'amount' => $invoice->amount,
                'date_recorded' => now(),
                'recorded_by' => $userId, // Use the user ID we obtained
                'school_year' => $schoolYear,
                'semester' => $semester,
                'status' => 'Pending',
                'reviewed_by' => null,
                'remarks' => $invoice->invoice_number,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // DO NOT insert into accounting_entries table as requested
            // This prevents data from being added to accounting_entries

            return response()->json([
                'success' => true,
                'message' => 'Invoice payment scheduled successfully!',
                'data' => [
                    'invoice_id' => $invoice->invoice_id,
                    'transaction_id' => $transactionId,
                    'expense_id' => $expenseId,
                    'invoice_number' => $invoice->invoice_number
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice payment processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request)
{
    try {
        $validated = $request->validate([
            'payeeName' => 'required|string|max:255',
            'payeeType' => 'required|string|in:vendor,utility,employee,other',
            'amount' => 'required|numeric|min:0.01',
            'paymentDate' => 'required|date',
            'dueDate' => 'nullable|date',
            'paymentMethod' => 'required|string|in:bank-transfer,check,cash,online',
            'description' => 'nullable|string',
            'category' => 'required|string',
            'urgency' => 'required|string|in:low,normal,high,urgent',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,account_id' // Add this
        ]);

        // Get user from token manually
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

        // Generate auto reference and invoice numbers
        $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        // Get current semester settings
        $semesterSettings = DB::table('semester_settings')
            ->orderBy('id', 'desc')
            ->first();

        $schoolYear = $semesterSettings->school_year ?? '2025-2026';
        $semester = $semesterSettings->semester ?? '1st';

        // INSERT INTO EXPENSES TABLE
        $expenseId = DB::table('expenses')->insertGetId([
            'category' => $validated['category'],
            'description' => $validated['description'] ?? 'Payment for ' . $validated['payeeName'],
            'amount' => $validated['amount'],
            'paid_to' => $validated['payeeName'],
            'payment_method' => $validated['paymentMethod'],
            'date_paid' => $validated['paymentDate'],
            'recorded_by' => $userId,
            'school_year' => $schoolYear,
            'semester' => $semester,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Handle bank transfer - deduct from bank account
        if ($validated['paymentMethod'] === 'bank-transfer' && !empty($validated['bank_account_id'])) {
            $bankAccount = DB::table('bank_accounts')
                ->where('account_id', $validated['bank_account_id'])
                ->first();

            if ($bankAccount) {
                // Check if sufficient balance
                if ($bankAccount->current_balance >= $validated['amount']) {
                    // Deduct from bank account
                    DB::table('bank_accounts')
                        ->where('account_id', $validated['bank_account_id'])
                        ->update([
                            'current_balance' => DB::raw('current_balance - ' . $validated['amount']),
                            'balance_change' => DB::raw('balance_change - ' . $validated['amount']),
                            'updated_at' => now()
                        ]);
                } else {
                    // If insufficient balance, still create the record but mark it differently
                    // You might want to handle this differently based on your business logic
                }
            }
        }

        // Insert into treasury_transactions table
        $transactionId = DB::table('treasury_transactions')->insertGetId([
            'type' => 'expense',
            'reference_id' => $expenseId,
            'description' => $validated['description'] ?? $validated['category'] . ' - ' . $validated['payeeName'],
            'amount' => $validated['amount'],
            'date_recorded' => now(),
            'recorded_by' => $userId,
            'school_year' => $schoolYear,
            'semester' => $semester,
            'status' => 'Pending',
            'reviewed_by' => null,
            'remarks' => $invoiceNumber . ($validated['paymentMethod'] === 'bank-transfer' ? ' | Bank Transfer' : ''),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment scheduled successfully!',
            'data' => [
                'transaction_id' => $transactionId,
                'expense_id' => $expenseId,
                'invoice_number' => $invoiceNumber,
                'payment_details' => $validated
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Payment processing failed: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Get recent payments
     */
    public function getRecentPayments()
    {
        try {
            $recentPayments = DB::table('expenses')
                ->select(
                    'expenses.expense_id',
                    'expenses.category',
                    'expenses.description',
                    'expenses.amount',
                    'expenses.paid_to',
                    'expenses.payment_method',
                    'expenses.date_paid',
                    'expenses.school_year',
                    'expenses.semester',
                    'treasury_transactions.status'
                )
                ->leftJoin('treasury_transactions', 'expenses.expense_id', '=', 'treasury_transactions.reference_id')
                ->where('treasury_transactions.type', 'expense')
                ->orderBy('expenses.date_paid', 'desc')
                ->limit(10)
                ->get();

            return response()->json([
                'success' => true,
                'payments' => $recentPayments
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch recent payments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get ready to pay transactions (Approved status)
     */
    public function getReadyToPay()
    {
        try {
            $transactions = DB::table('treasury_transactions')
                ->select(
                    'treasury_transactions.transaction_id',
                    'treasury_transactions.description',
                    'treasury_transactions.amount',
                    'treasury_transactions.date_recorded',
                    'treasury_transactions.status',
                    'treasury_transactions.remarks',
                    'expenses.expense_id',
                    'expenses.category',
                    'expenses.paid_to',
                    'expenses.payment_method',
                    'expenses.date_paid'
                )
                ->leftJoin('expenses', 'treasury_transactions.reference_id', '=', 'expenses.expense_id')
                ->where('treasury_transactions.type', 'expense')
                ->where('treasury_transactions.status', 'Approved')
                ->orderBy('treasury_transactions.date_recorded', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'transactions' => $transactions
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch ready to pay transactions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process ready to pay payment - ONLY HERE DO WE MARK INVOICE AS PAID
     */
    /**
 * Process ready to pay payment - ONLY HERE DO WE MARK INVOICE AS PAID
 */
public function processReadyPayment(Request $request)
{
    try {
        $validated = $request->validate([
            'transaction_id' => 'required|integer|exists:treasury_transactions,transaction_id',
            'payment_method' => 'required|string|in:bank-transfer,check,cash,online',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,account_id',
            'recipient_bank_account_id' => 'nullable|integer|exists:bank_accounts,account_id' // Add this
        ]);

        // Get the transaction
        $transaction = DB::table('treasury_transactions')
            ->where('transaction_id', $validated['transaction_id'])
            ->where('status', 'Approved')
            ->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found or not approved'
            ], 404);
        }

        // Get the related expense
        $expense = DB::table('expenses')
            ->where('expense_id', $transaction->reference_id)
            ->first();

        if (!$expense) {
            return response()->json([
                'success' => false,
                'message' => 'Related expense not found'
            ], 404);
        }

        // Handle bank transfer - deduct from bank account and credit recipient
        if ($validated['payment_method'] === 'bank-transfer') {
            // Validate both bank accounts are provided for bank transfer
            if (empty($validated['bank_account_id']) || empty($validated['recipient_bank_account_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Both source and recipient bank accounts are required for bank transfer'
                ], 400);
            }

            $sourceBankAccount = DB::table('bank_accounts')
                ->where('account_id', $validated['bank_account_id'])
                ->first();

            $recipientBankAccount = DB::table('bank_accounts')
                ->where('account_id', $validated['recipient_bank_account_id'])
                ->first();

            if (!$sourceBankAccount || !$recipientBankAccount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid bank account selected'
                ], 400);
            }

            // Check if sufficient balance in source account
            if ($sourceBankAccount->current_balance >= $transaction->amount) {
                    $amount = floatval($transaction->amount);

                    // Deduct from source bank account
                    DB::table('bank_accounts')
                        ->where('account_id', $validated['bank_account_id'])
                        ->update([
                            'current_balance' => DB::raw('current_balance - ' . $amount),
                            'balance_change'  => -abs($amount), // Store as negative
                            'updated_at'      => now(),
                        ]);

                    // Add to recipient bank account
                    DB::table('bank_accounts')
                        ->where('account_id', $validated['recipient_bank_account_id'])
                        ->update([
                            'current_balance' => DB::raw('current_balance + ' . $amount),
                            'balance_change'  => abs($amount), // Store as positive
                            'updated_at'      => now(),
                        ]);

                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient balance in selected bank account',
                    ], 400);
                }

        }

        // Update expense with actual payment details
        DB::table('expenses')
            ->where('expense_id', $transaction->reference_id)
            ->update([
                'payment_method' => $validated['payment_method'],
                'date_paid' => $validated['payment_date'],
                'updated_at' => now()
            ]);

        // Update transaction status to 'Paid'
        DB::table('treasury_transactions')
            ->where('transaction_id', $validated['transaction_id'])
            ->update([
                'status' => 'Paid',
                'remarks' => $validated['notes'] ?? 'Payment completed on ' . $validated['payment_date'],
                'updated_at' => now()
            ]);

        // Update invoice status to 'paid' when payment is actually confirmed
        if ($transaction->remarks) {
            if (Str::startsWith($transaction->remarks, 'INV-')) {
                DB::table('invoices')
                    ->where('invoice_number', $transaction->remarks)
                    ->update([
                        'status' => 'paid',
                        'updated_at' => now()
                    ]);
            } else {
                $invoice = DB::table('invoices')
                    ->where('description', 'like', '%' . $transaction->description . '%')
                    ->orWhere('recipient_name', $transaction->paid_to ?? '')
                    ->where('status', '!=', 'paid')
                    ->first();
                
                if ($invoice) {
                    DB::table('invoices')
                        ->where('invoice_id', $invoice->invoice_id)
                        ->update([
                            'status' => 'paid',
                            'updated_at' => now()
                        ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment processed successfully and invoice marked as paid!',
            'data' => [
                'transaction_id' => $transaction->transaction_id,
                'expense_id' => $expense->expense_id,
                'amount' => $transaction->amount
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Payment processing failed: ' . $e->getMessage()
        ], 500);
    }
}

    public function getBankAccounts()
{
    try {
        $accounts = DB::table('bank_accounts')
            ->where('account_category', 'internal')
            ->where('account_type', '!=', 'client')
            ->orderBy('account_name')
            ->get();

        return response()->json([
            'success' => true,
            'accounts' => $accounts
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch bank accounts: ' . $e->getMessage()
        ], 500);
    }
}
public function getClientBankAccounts()
{
    try {
        $accounts = DB::table('bank_accounts')
            ->where('account_category', 'client')
            ->where('account_type', 'client')
            ->orderBy('account_name')
            ->get();

        return response()->json([
            'success' => true,
            'accounts' => $accounts
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch client bank accounts: ' . $e->getMessage()
        ], 500);
    }
}
}