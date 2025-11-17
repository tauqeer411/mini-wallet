<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /**
     * Get transaction history and current balance for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Get all transactions where user is sender or receiver
        $transactions = Transaction::where('sender_id', $user->id)
            ->orWhere('receiver_id', $user->id)
            ->with(['sender:id,name,email', 'receiver:id,name,email'])
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json([
            'balance' => (float) $user->balance,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'transactions' => $transactions,
        ]);
    }

    /**
     * Execute a new money transfer with commission.
     * 
     * This method uses database transactions and row-level locking
     * to ensure data integrity and handle high concurrency.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|integer|exists:users,id|different:' . $request->user()->id,
            'amount' => 'required|numeric|min:0.01|max:999999999.99',
        ], [
            'receiver_id.different' => 'You cannot transfer money to yourself.',
            'receiver_id.exists' => 'The recipient does not exist.',
            'amount.min' => 'The minimum transfer amount is 0.01.',
            'amount.max' => 'The maximum transfer amount is 999,999,999.99.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $sender = $request->user();
        $receiverId = $request->input('receiver_id');
        $amount = (float) $request->input('amount');
        $commissionRate = 0.015; // 1.5%
        $commissionFee = $amount * $commissionRate;
        $totalDebit = $amount + $commissionFee;

        // Use database transaction with row-level locking to prevent race conditions
        try {
            DB::beginTransaction();

            // Lock sender row for update to prevent concurrent balance modifications
            $sender = User::where('id', $sender->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate sender has sufficient balance
            if ($sender->balance < $totalDebit) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Insufficient balance',
                    'errors' => [
                        'amount' => ['You do not have sufficient balance. Required: ' . number_format($totalDebit, 2) . ', Available: ' . number_format($sender->balance, 2)],
                    ],
                ], 422);
            }

            // Lock receiver row for update
            $receiver = User::where('id', $receiverId)
                ->lockForUpdate()
                ->firstOrFail();

            // Update balances atomically
            $sender->balance -= $totalDebit;
            $receiver->balance += $amount;

            // Save both users
            if (!$sender->save() || !$receiver->save()) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Transfer failed. Please try again.',
                ], 500);
            }

            // Create transaction record
            $transaction = Transaction::create([
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id,
                'amount' => $amount,
                'commission_fee' => $commissionFee,
            ]);

            // Refresh both users to get updated balances
            $sender->refresh();
            $receiver->refresh();

            DB::commit();

            // Broadcast real-time event via Pusher (with refreshed balances)
            event(new \App\Events\TransactionCreated($transaction));

            return response()->json([
                'message' => 'Transfer completed successfully',
                'transaction' => $transaction->load(['sender:id,name,email', 'receiver:id,name,email']),
                'new_balance' => (float) $sender->balance,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Transfer failed',
                'error' => config('app.debug') ? $e->getMessage() : 'An error occurred. Please try again.',
            ], 500);
        }
    }
}
