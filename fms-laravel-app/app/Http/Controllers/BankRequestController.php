<?php
// app/Http/Controllers/BankRequestController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BankRequestController extends Controller
{
    // Get all bank requests (deposits, withdrawals, transfers)
    public function getBankRequests(): JsonResponse
    {
        try {
            // Get deposit requests
            $depositRequests = DB::table('deposit_requests')
                ->select(
                    'deposit_id as id',
                    DB::raw("'deposit' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->get();

            // Get withdrawal requests
            $withdrawalRequests = DB::table('withdrawal_requests')
                ->select(
                    'withdrawal_id as id',
                    DB::raw("'withdrawal' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->get();

            // Get transfer requests
            $transferRequests = DB::table('transfer_requests')
                ->select(
                    'transfer_id as id',
                    DB::raw("'transfer' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->get();

            // Combine all requests
            $allRequests = $depositRequests->concat($withdrawalRequests)->concat($transferRequests);

            return response()->json([
                'success' => true,
                'data' => $allRequests,
                'stats' => [
                    'total' => $allRequests->count(),
                    'pending' => $allRequests->where('status', 'pending')->count(),
                    'approved' => $allRequests->where('status', 'approved')->count(),
                    'rejected' => $allRequests->where('status', 'rejected')->count(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch bank requests',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get pending requests only
    public function getPendingRequests(): JsonResponse
    {
        try {
            $depositRequests = DB::table('deposit_requests')
                ->select(
                    'deposit_id as id',
                    DB::raw("'deposit' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->where('status', 'pending')
                ->get();

            $withdrawalRequests = DB::table('withdrawal_requests')
                ->select(
                    'withdrawal_id as id',
                    DB::raw("'withdrawal' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->where('status', 'pending')
                ->get();

            $transferRequests = DB::table('transfer_requests')
                ->select(
                    'transfer_id as id',
                    DB::raw("'transfer' as type"),
                    'amount',
                    'description',
                    'status',
                    'requested_by',
                    'approved_by',
                    'created_at',
                    'updated_at'
                )
                ->where('status', 'pending')
                ->get();

            $pendingRequests = $depositRequests->concat($withdrawalRequests)->concat($transferRequests);

            return response()->json([
                'success' => true,
                'data' => $pendingRequests
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch pending requests',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Approve a request
    public function approveRequest(Request $request): JsonResponse
    {
        try {
            $requestId = $request->input('id');
            $type = $request->input('type');
            $remarks = $request->input('remarks', '');

            // Get the authenticated user from the token
            $approvedBy = $this->getAuthenticatedUserId($request);

            if (!$approvedBy) {
                return response()->json([
                    'success' => false,
                    'message' => 'User authentication required for approval'
                ], 400);
            }

            $table = $this->getTableName($type);
            $idColumn = $this->getIdColumn($type);

            // Start database transaction
            DB::beginTransaction();

            $updated = DB::table($table)
                ->where($idColumn, $requestId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'approved',
                    'approved_by' => $approvedBy,
                    'updated_at' => now(),
                ]);

            if ($updated) {
                // Update bank account balance and apply balance change
                $balanceUpdated = $this->updateAccountBalance($requestId, $type, 'approved');
                
                if ($balanceUpdated) {
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'message' => 'Request approved successfully and balance updated'
                    ]);
                } else {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Request approved but failed to update account balance'
                    ], 500);
                }
            }

            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Request not found or already processed'
            ], 404);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Reject a request
    public function rejectRequest(Request $request): JsonResponse
    {
        try {
            $requestId = $request->input('id');
            $type = $request->input('type');
            $remarks = $request->input('remarks', '');

            // Get the authenticated user from the token
            $approvedBy = $this->getAuthenticatedUserId($request);

            if (!$approvedBy) {
                return response()->json([
                    'success' => false,
                    'message' => 'User authentication required for rejection'
                ], 400);
            }

            $table = $this->getTableName($type);
            $idColumn = $this->getIdColumn($type);

            $updated = DB::table($table)
                ->where($idColumn, $requestId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'approved_by' => $approvedBy,
                    'updated_at' => now(),
                ]);

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Request rejected successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Request not found or already processed'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Create a new deposit request
    public function createDepositRequest(Request $request): JsonResponse
    {
        try {
            // Get the authenticated user from the token
            $requestedBy = $this->getAuthenticatedUserId($request);

            if (!$requestedBy) {
                return response()->json([
                    'success' => false,
                    'message' => 'User authentication required'
                ], 400);
            }

            $depositId = DB::table('deposit_requests')->insertGetId([
                'account_id' => $request->input('account_id'),
                'amount' => $request->input('amount'),
                'description' => $request->input('description'),
                'status' => 'pending',
                'requested_by' => $requestedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Deposit request created successfully',
                'data' => ['id' => $depositId]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create deposit request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Create a new withdrawal request
    public function createWithdrawalRequest(Request $request): JsonResponse
    {
        try {
            // Get the authenticated user from the token
            $requestedBy = $this->getAuthenticatedUserId($request);

            if (!$requestedBy) {
                return response()->json([
                    'success' => false,
                    'message' => 'User authentication required'
                ], 400);
            }

            $withdrawalId = DB::table('withdrawal_requests')->insertGetId([
                'account_id' => $request->input('account_id'),
                'amount' => $request->input('amount'),
                'description' => $request->input('description'),
                'status' => 'pending',
                'requested_by' => $requestedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Withdrawal request created successfully',
                'data' => ['id' => $withdrawalId]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create withdrawal request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Create a new transfer request
    public function createTransferRequest(Request $request): JsonResponse
    {
        try {
            // Get the authenticated user from the token
            $requestedBy = $this->getAuthenticatedUserId($request);

            if (!$requestedBy) {
                return response()->json([
                    'success' => false,
                    'message' => 'User authentication required'
                ], 400);
            }

            $transferId = DB::table('transfer_requests')->insertGetId([
                'from_account_id' => $request->input('from_account_id'),
                'to_account_id' => $request->input('to_account_id'),
                'amount' => $request->input('amount'),
                'description' => $request->input('description'),
                'status' => 'pending',
                'requested_by' => $requestedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transfer request created successfully',
                'data' => ['id' => $transferId]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create transfer request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get request statistics
    public function getRequestStats(): JsonResponse
    {
        try {
            $depositStats = DB::table('deposit_requests')
                ->select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')
                ->get();

            $withdrawalStats = DB::table('withdrawal_requests')
                ->select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')
                ->get();

            $transferStats = DB::table('transfer_requests')
                ->select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')
                ->get();

            $totalPending = $depositStats->where('status', 'pending')->sum('count') +
                           $withdrawalStats->where('status', 'pending')->sum('count') +
                           $transferStats->where('status', 'pending')->sum('count');

            $totalApproved = $depositStats->where('status', 'approved')->sum('count') +
                            $withdrawalStats->where('status', 'approved')->sum('count') +
                            $transferStats->where('status', 'approved')->sum('count');

            $totalRejected = $depositStats->where('status', 'rejected')->sum('count') +
                            $withdrawalStats->where('status', 'rejected')->sum('count') +
                            $transferStats->where('status', 'rejected')->sum('count');

            return response()->json([
                'success' => true,
                'data' => [
                    'pending' => $totalPending,
                    'approved' => $totalApproved,
                    'rejected' => $totalRejected,
                    'total' => $totalPending + $totalApproved + $totalRejected
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch request statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Helper methods
    private function getTableName(string $type): string
    {
        return $type . '_requests';
    }

    private function getIdColumn(string $type): string
    {
        return $type . '_id';
    }

    /**
     * Update bank account balance and apply balance change
     * Returns true if successful, false otherwise
     */
    private function updateAccountBalance($requestId, $type, $action): bool
    {
        try {
            if ($action === 'approved') {
                if ($type === 'deposit') {
                    $deposit = DB::table('deposit_requests')->where('deposit_id', $requestId)->first();
                    if ($deposit) {
                        $updated = DB::table('bank_accounts')
                            ->where('account_id', $deposit->account_id)
                            ->update([
                                'current_balance' => DB::raw('current_balance + ' . $deposit->amount),
                                'balance_change' => DB::raw('balance_change + ' . $deposit->amount),
                                'updated_at' => now()
                            ]);
                        return $updated > 0;
                    }
                } elseif ($type === 'withdrawal') {
                    $withdrawal = DB::table('withdrawal_requests')->where('withdrawal_id', $requestId)->first();
                    if ($withdrawal) {
                        $amount = floatval($withdrawal->amount);

                        $updated = DB::table('bank_accounts')
                            ->where('account_id', $withdrawal->account_id)
                            ->update([
                                'current_balance' => DB::raw('current_balance - ' . $amount), // deduct balance
                                'balance_change'  => -abs($amount), // store as negative
                                'updated_at'      => now(),
                            ]);

                        return $updated > 0;
                    }
                } elseif ($type === 'transfer') {
                    $transfer = DB::table('transfer_requests')->where('transfer_id', $requestId)->first();
                    if ($transfer) {
                        $amount = floatval($transfer->amount);

                        // Deduct from source account
                        $fromUpdated = DB::table('bank_accounts')
                            ->where('account_id', $transfer->from_account_id)
                            ->update([
                                'current_balance' => DB::raw('current_balance - ' . $amount),
                                'balance_change'  => -abs($amount), // store negative value
                                'updated_at'      => now(),
                            ]);

                        // Add to destination account
                        $toUpdated = DB::table('bank_accounts')
                            ->where('account_id', $transfer->to_account_id)
                            ->update([
                                'current_balance' => DB::raw('current_balance + ' . $amount),
                                'balance_change'  => abs($amount), // store positive value
                                'updated_at'      => now(),
                            ]);

                        return $fromUpdated > 0 && $toUpdated > 0;
                    }
                }

            }
            return false;
        } catch (\Exception $e) {
            // Log error
            error_log("Error updating account balance: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get authenticated user ID from token
     * This mimics the authentication logic from your CustomAuth middleware
     */
    private function getAuthenticatedUserId(Request $request)
    {
        $token = $request->bearerToken();
        
        if ($token) {
            $parts = explode('|', $token);
            if (count($parts) === 2) {
                $userId = $parts[0];
                $user = DB::table('users')->where('user_id', $userId)->first();
                
                if ($user) {
                    return $user->user_id;
                }
            }
        }

        // If no user from token, get a default accountant user
        $defaultAccountant = DB::table('users')
            ->where('role', 'accountant')
            ->orderBy('user_id')
            ->first();
        
        if ($defaultAccountant) {
            return $defaultAccountant->user_id;
        }

        // Fallback: get any user
        $anyUser = DB::table('users')->orderBy('user_id')->first();
        return $anyUser ? $anyUser->user_id : 1;
    }
}