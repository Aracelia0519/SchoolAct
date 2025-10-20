<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MakePaymentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\CashManagementController;
use App\Http\Controllers\PaymentHistoryController;
use App\Http\Controllers\TreasuryReportController;
use App\Http\Controllers\TreasuryDashboardController;
use App\Http\Controllers\AccountantDashboardController;
use App\Http\Controllers\RecordTransactionController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\FinancialPlanningController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\AccountantHistoryController;
use App\Http\Controllers\BankRequestController;


// Login route (no auth)
Route::post('/login', [AuthController::class, 'login']);

// Protected routes using CustomAuth middleware
Route::middleware('custom.auth')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// ★★★★★★★★★★★★★★★★★★★★★ TREASURY ★★★★★★★★★★★★★★★★★★★★★

// Treasury Dashboard routes (no authentication)
Route::prefix('treasury-dashboard')->group(function () {
    Route::get('/data', [TreasuryDashboardController::class, 'getDashboardData']);
    Route::get('/cash-flow-trend', [TreasuryDashboardController::class, 'getCashFlowTrend']);
});

// Payment routes without authentication
Route::prefix('payments')->group(function () {
    Route::get('/categories', [PaymentController::class, 'getPaymentCategories']);
    Route::post('/search-student', [PaymentController::class, 'searchStudent']);
    Route::post('/process', [PaymentController::class, 'processPayment']);
    Route::get('/recent', [PaymentController::class, 'getRecentPayments']);
    Route::get('/receipt', [PaymentController::class, 'getReceiptData']);
});

Route::prefix('make-payment')->group(function () {
    Route::get('/categories', [MakePaymentController::class, 'getPaymentCategories']);
    Route::get('/stats', [MakePaymentController::class, 'getPaymentStats']);
    Route::get('/treasury-payments', [MakePaymentController::class, 'getTreasuryPayments']);
    Route::get('/ready-to-pay', [MakePaymentController::class, 'getReadyToPay']);
    Route::get('/invoices', [MakePaymentController::class, 'getInvoices']);
    Route::get('/invoices/{invoiceId}', [MakePaymentController::class, 'getInvoiceDetails']);
    Route::post('/process-invoice', [MakePaymentController::class, 'processInvoicePayment']);
    Route::post('/process-ready-payment', [MakePaymentController::class, 'processReadyPayment']);
    Route::post('/process', [MakePaymentController::class, 'processPayment']);
    Route::get('/recent-payments', [MakePaymentController::class, 'getRecentPayments']);
    Route::get('/bank-accounts', [MakePaymentController::class, 'getBankAccounts']);
    Route::get('/client-bank-accounts', [MakePaymentController::class, 'getClientBankAccounts']); // Add this
});

Route::prefix('cash-management')->group(function () {
    Route::get('/overview', [CashManagementController::class, 'getOverview']);
    Route::get('/recent-activity', [CashManagementController::class, 'getRecentActivity']);
    Route::get('/accounts', [CashManagementController::class, 'getAccounts']);
    Route::post('/accounts', [CashManagementController::class, 'createAccount']);
    Route::put('/accounts/{id}', [CashManagementController::class, 'updateAccount']);
    Route::delete('/accounts/{id}', [CashManagementController::class, 'deleteAccount']);
    Route::post('/transfer', [CashManagementController::class, 'transferFunds']);
    Route::post('/cash-deposit', [CashManagementController::class, 'cashDeposit']);
    Route::post('/cash-withdrawal', [CashManagementController::class, 'cashWithdrawal']);
    Route::post('/reconcile', [CashManagementController::class, 'reconcileAccount']);
});

Route::prefix('payment-history')->group(function () {
    Route::get('/stats', [PaymentHistoryController::class, 'getPaymentStats']);
    Route::get('/transactions', [PaymentHistoryController::class, 'getPaymentHistory']);
    Route::get('/transaction/{id}', [PaymentHistoryController::class, 'getPaymentDetails']);
});

// Treasury Report routes (no authentication)
Route::prefix('treasury-reports')->group(function () {
    Route::get('/cash-flow', [TreasuryReportController::class, 'getCashFlow']);
    Route::get('/outstanding-balances', [TreasuryReportController::class, 'getOutstandingBalances']);
    Route::get('/overdue-payments', [TreasuryReportController::class, 'getOverduePayments']);
    Route::get('/cash-flow-trend', [TreasuryReportController::class, 'getCashFlowTrend']);
    Route::get('/official-treasury-report', [TreasuryReportController::class, 'getOfficialTreasuryReport']);
    Route::get('/official-invoices-report', [TreasuryReportController::class, 'getOfficialInvoicesReport']);
    Route::get('/financial-overview', [TreasuryReportController::class, 'getFinancialOverview']);
    Route::post('/export', [TreasuryReportController::class, 'exportReport']);
});

// ★★★★★★★★★★★★★★★★★★★★★ ACCOUNTANT ★★★★★★★★★★★★★★★★★★★★★
Route::prefix('accountant-dashboard')->group(function () {
    Route::get('/data', [AccountantDashboardController::class, 'getDashboardData']);
    Route::get('/financial-trends', [AccountantDashboardController::class, 'getFinancialTrends']);
    Route::get('/budget-vs-actual', [AccountantDashboardController::class, 'getBudgetVsActual']);
    Route::get('/recent-activities', [AccountantDashboardController::class, 'getRecentActivities']);
});

// Record Transaction routes (no authentication)
Route::prefix('record-transaction')->group(function () {
    Route::get('/categories', [RecordTransactionController::class, 'getCategories']);
    Route::get('/transactions', [RecordTransactionController::class, 'getTransactions']);
    Route::get('/stats', [RecordTransactionController::class, 'getStats']);
    Route::post('/add', [RecordTransactionController::class, 'addTransaction']);
    Route::get('/transaction/{id}', [RecordTransactionController::class, 'getTransactionDetails']);
    Route::put('/update-status/{id}', [RecordTransactionController::class, 'updateTransactionStatus']);
});
// Update the invoices route group in api.php
Route::prefix('invoices')->group(function () {
    Route::get('/', [InvoicesController::class, 'getInvoices']);
    Route::get('/stats', [InvoicesController::class, 'getInvoiceStats']);
    Route::get('/budgets', [InvoicesController::class, 'getBudgets']);
    Route::get('/{invoiceId}', [InvoicesController::class, 'getInvoiceDetails']);
    Route::post('/create', [InvoicesController::class, 'createInvoice']);
    Route::put('/{invoiceId}/status', [InvoicesController::class, 'updateInvoiceStatus']);
    Route::delete('/{invoiceId}', [InvoicesController::class, 'deleteInvoice']);
    Route::post('/export', [InvoicesController::class, 'exportReport']);
});

// Financial Planning routes (no authentication)
Route::prefix('financial-planning')->group(function () {
    Route::get('/overview-stats', [FinancialPlanningController::class, 'getOverviewStats']);
    Route::get('/department-budgets', [FinancialPlanningController::class, 'getDepartmentBudgets']);
    Route::get('/financial-plans', [FinancialPlanningController::class, 'getFinancialPlans']);
    Route::get('/budget-utilization', [FinancialPlanningController::class, 'getBudgetUtilization']);
    Route::get('/budget-status-counts', [FinancialPlanningController::class, 'getBudgetStatusCounts']);
    Route::post('/create-budget', [FinancialPlanningController::class, 'createBudget']);
    Route::post('/export-report', [FinancialPlanningController::class, 'exportFinancialReport']);
    
});

Route::prefix('financial-reports')->group(function () {
    Route::get('/dashboard-data', [FinancialReportController::class, 'getDashboardData']);
    Route::get('/reports-list', [FinancialReportController::class, 'getFinancialReports']);
    Route::get('/period-options', [FinancialReportController::class, 'getPeriodOptions']);
    Route::get('/report-data/{reportType}', [FinancialReportController::class, 'getReportData']);
    Route::get('/download/{reportType}', [FinancialReportController::class, 'downloadReport']);
});

Route::prefix('accountant-history')->group(function () {
    Route::get('/entries', [AccountantHistoryController::class, 'getAuditEntries']);
    Route::get('/stats', [AccountantHistoryController::class, 'getDashboardStats']);
    Route::post('/export', [AccountantHistoryController::class, 'exportAuditLog']);
});

// Bank Request routes (no authentication)
Route::prefix('bank-requests')->group(function () {
    Route::get('/', [BankRequestController::class, 'getBankRequests']);
    Route::get('/pending', [BankRequestController::class, 'getPendingRequests']);
    Route::get('/stats', [BankRequestController::class, 'getRequestStats']);
    Route::post('/approve', [BankRequestController::class, 'approveRequest']);
    Route::post('/reject', [BankRequestController::class, 'rejectRequest']);
    Route::post('/deposit', [BankRequestController::class, 'createDepositRequest']);
    Route::post('/withdrawal', [BankRequestController::class, 'createWithdrawalRequest']);
    Route::post('/transfer', [BankRequestController::class, 'createTransferRequest']);
});

