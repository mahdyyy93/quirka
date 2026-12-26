<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PricingSetting;
use App\Models\PrintletRemittance;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class WalletService
{
    /** Customer payment states that allow an order's earnings to be booked. */
    private const BOOKABLE_PAYMENT_STATUSES = ['paid', 'verified'];

    /**
     * Hold artist earnings and platform cut in escrow when an order is delivered.
     *
     * Only orders whose customer payment is confirmed (Instapay `paid`, COD `verified`) are booked, so
     * marking an unpaid order as delivered cannot credit anyone.
     */
    public function holdOrderEarnings(Order $order): void
    {
        if (! in_array($order->payment_status, self::BOOKABLE_PAYMENT_STATUSES, true)) {
            Log::warning("WalletService: Order #{$order->id} delivered with payment status '{$order->payment_status}'; earnings not booked.");

            return;
        }

        if (! $order->delivered_at) {
            $order->updateQuietly(['delivered_at' => now()]);
        }

        $holdingDays = (int) (PricingSetting::current()->payout_holding_days ?? 14);
        $holdUntil = $order->delivered_at->copy()->addDays($holdingDays);

        $order->load('items');

        // 1. Process Artist Cuts
        $itemsByArtist = $order->items->whereNotNull('artist_id')->groupBy('artist_id');

        foreach ($itemsByArtist as $artistId => $items) {
            // An artist's own discount code comes out of their profit.
            $totalArtistCut = round((float) $items->sum(function ($item) {
                return (float) ($item->artist_profit ?? 0.00) * (int) ($item->quantity ?? 1) - (float) ($item->artist_discount ?? 0.00);
            }), 2);

            if ($totalArtistCut <= 0.00) {
                continue;
            }

            DB::transaction(function () use ($artistId, $items, $order, $totalArtistCut, $holdUntil, $holdingDays) {
                $wallet = Wallet::forUser($artistId);
                $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

                // Idempotency: Do not duplicate hold for this order
                $alreadyHeld = WalletTransaction::where('wallet_id', $wallet->id)
                    ->where('reference_type', Order::class)
                    ->where('reference_id', $order->id)
                    ->where('category', 'order_escrow_hold')
                    ->exists();

                if ($alreadyHeld) {
                    return;
                }

                $beforePending = (float) $wallet->pending_balance;
                $beforeBal = (float) $wallet->balance;

                $wallet->pending_balance = $beforePending + $totalArtistCut;
                $wallet->save();

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'credit',
                    'category' => 'order_escrow_hold',
                    'amount' => $totalArtistCut,
                    'balance_before' => $beforeBal,
                    'balance_after' => $beforeBal,
                    'pending_balance_before' => $beforePending,
                    'pending_balance_after' => $wallet->pending_balance,
                    'status' => 'pending',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'hold_until' => $holdUntil,
                    'description' => "Earnings hold for Order #{$order->id} ({$holdingDays}-day delivery escrow)",
                    'metadata' => [
                        'order_id' => $order->id,
                        'holding_days' => $holdingDays,
                        'items_count' => $items->count(),
                    ],
                ]);

                Log::info("WalletService: Escrowed {$totalArtistCut} EGP for Artist #{$artistId} on Order #{$order->id} (Clears: {$holdUntil->toDateString()})");
            });
        }

        // 2. Process Quirka Platform Revenue Cut
        $totalPlatformCut = (float) $order->items->sum(function ($item) {
            $cut = (float) ($item->platform_cut ?? 0.00);
            $fee = (float) ($item->platform_fixed_fee ?? 0.00);

            // A platform discount code comes out of Quirka's cut.
            return ($cut + $fee) * (int) ($item->quantity ?? 1) - (float) ($item->platform_discount ?? 0.00);
        });
        $totalPlatformCut = round($totalPlatformCut, 2);

        if ($totalPlatformCut > 0.00) {
            DB::transaction(function () use ($order, $totalPlatformCut) {
                $platformWallet = Wallet::platform();
                $platformWallet = Wallet::where('id', $platformWallet->id)->lockForUpdate()->first();

                $alreadyRecorded = WalletTransaction::where('wallet_id', $platformWallet->id)
                    ->where('reference_type', Order::class)
                    ->where('reference_id', $order->id)
                    ->where('category', 'platform_fee_collected')
                    ->exists();

                if ($alreadyRecorded) {
                    return;
                }

                $beforeBal = (float) $platformWallet->balance;
                $platformWallet->balance = $beforeBal + $totalPlatformCut;
                $platformWallet->save();

                WalletTransaction::create([
                    'wallet_id' => $platformWallet->id,
                    'type' => 'credit',
                    'category' => 'platform_fee_collected',
                    'amount' => $totalPlatformCut,
                    'balance_before' => $beforeBal,
                    'balance_after' => $platformWallet->balance,
                    'pending_balance_before' => (float) $platformWallet->pending_balance,
                    'pending_balance_after' => (float) $platformWallet->pending_balance,
                    'status' => 'completed',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'description' => "Platform net revenue collected from delivered Order #{$order->id}",
                    'metadata' => ['order_id' => $order->id],
                ]);

                Log::info("WalletService: Recorded {$totalPlatformCut} EGP platform revenue on Order #{$order->id}");
            });
        }
    }

    /**
     * Record a manual payout transfer from Quirka to an artist (via Instapay, Vodafone Cash, or Bank).
     *
     * Only matured escrow holds (`hold_until` passed) can be paid, and a payout always settles whole
     * holds: `$amount` must equal the sum of the holds it covers (all matured holds, or only those of
     * `$orderIds`), and cannot exceed the wallet's pending balance (which is net of any clawback debt).
     * Exactly those holds are marked cleared.
     *
     * @param  list<int>  $orderIds
     */
    public function recordManualArtistPayout(
        Wallet $wallet,
        float $amount,
        string $transferReference,
        User $admin,
        array $orderIds = [],
        ?string $notes = null
    ): WalletTransaction {
        if ($amount <= 0.00) {
            throw new InvalidArgumentException('Payout amount must be greater than zero.');
        }

        return DB::transaction(function () use ($wallet, $amount, $transferReference, $admin, $orderIds, $notes) {
            $lockedWallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $holds = WalletTransaction::eligibleForPayout()
                ->where('wallet_id', $lockedWallet->id)
                ->where('category', 'order_escrow_hold')
                ->when($orderIds !== [], fn ($query) => $query->whereIn('reference_id', $orderIds))
                ->orderBy('hold_until')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $matured = $this->cents($holds->sum('amount'));

            if ($matured === 0) {
                throw new InvalidArgumentException('There are no matured earnings to pay out yet.');
            }

            if ($this->cents($amount) !== $matured) {
                throw new InvalidArgumentException(sprintf('A payout must settle whole matured holds: EGP %s is matured, EGP %s was requested.', number_format($matured / 100, 2), number_format($amount, 2)));
            }

            if ($this->cents($lockedWallet->pending_balance) < $matured) {
                throw new InvalidArgumentException('The matured earnings exceed the artist pending balance (an earlier clawback is netted against it); select fewer orders.');
            }

            $beforePending = (float) $lockedWallet->pending_balance;
            $beforeBal = (float) $lockedWallet->balance;

            $lockedWallet->pending_balance = $beforePending - $amount;
            $lockedWallet->total_paid_out = (float) $lockedWallet->total_paid_out + $amount;
            $lockedWallet->save();

            WalletTransaction::whereIn('id', $holds->modelKeys())->update([
                'status' => 'cleared',
                'cleared_at' => now(),
                'transfer_reference' => $transferReference,
            ]);

            $payoutTx = WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => 'debit',
                'category' => 'manual_artist_payout',
                'amount' => $amount,
                'balance_before' => $beforeBal,
                'balance_after' => $beforeBal,
                'pending_balance_before' => $beforePending,
                'pending_balance_after' => $lockedWallet->pending_balance,
                'status' => 'completed',
                'transfer_reference' => $transferReference,
                'transferred_by' => $admin->id,
                'cleared_at' => now(),
                'description' => 'Manual payout transfer'.($lockedWallet->payout_method ? " via {$lockedWallet->payout_method}" : '')." (Ref: {$transferReference})",
                'metadata' => [
                    'notes' => $notes,
                    'order_ids' => $holds->pluck('reference_id')->all(),
                    'hold_ids' => $holds->modelKeys(),
                    'admin_name' => $admin->name,
                ],
            ]);

            Log::info("WalletService: Admin #{$admin->id} recorded {$amount} EGP payout to Artist #{$lockedWallet->user_id} (Ref: {$transferReference})");

            return $payoutTx;
        });
    }

    /**
     * Reverse an order's earnings when it is cancelled or returned.
     *
     * A hold still in escrow is simply cancelled. A hold that was already paid out is clawed back: the
     * artist's pending balance goes down by the paid amount (it may go negative, which is netted against
     * future earnings before the next payout). The platform fee, if booked, is reversed as well. Every
     * reversal is idempotent per wallet and order.
     */
    public function cancelOrderEscrow(Order $order): void
    {
        $holds = WalletTransaction::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('category', 'order_escrow_hold')
            ->whereIn('status', ['pending', 'cleared'])
            ->get();

        foreach ($holds as $holdRow) {
            DB::transaction(function () use ($holdRow, $order) {
                $wallet = Wallet::whereKey($holdRow->wallet_id)->lockForUpdate()->firstOrFail();
                $hold = WalletTransaction::whereKey($holdRow->id)->lockForUpdate()->firstOrFail();

                if ($hold->status === 'pending') {
                    $this->reverseHold($wallet, $hold, $order, 'order_escrow_cancel', 'cancelled', "Escrow hold cancelled due to cancellation of Order #{$order->id}");
                    $hold->update(['status' => 'cancelled']);
                } elseif ($hold->status === 'cleared') {
                    $this->reverseHold($wallet, $hold, $order, 'order_clawback', 'completed', "Clawback of earnings already paid out for cancelled Order #{$order->id}");
                }
            });
        }

        $this->reversePlatformFee($order);
    }

    protected function reverseHold(Wallet $wallet, WalletTransaction $hold, Order $order, string $category, string $status, string $description): void
    {
        $alreadyReversed = WalletTransaction::where('wallet_id', $wallet->id)
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('category', $category)
            ->exists();

        if ($alreadyReversed) {
            return;
        }

        $beforePending = (float) $wallet->pending_balance;
        $wallet->pending_balance = $beforePending - (float) $hold->amount;
        $wallet->save();

        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'debit',
            'category' => $category,
            'amount' => $hold->amount,
            'balance_before' => (float) $wallet->balance,
            'balance_after' => (float) $wallet->balance,
            'pending_balance_before' => $beforePending,
            'pending_balance_after' => $wallet->pending_balance,
            'status' => $status,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'description' => $description,
            'metadata' => ['hold_id' => $hold->id],
        ]);

        Log::info("WalletService: {$category} of {$hold->amount} EGP for Wallet #{$wallet->id} on cancelled Order #{$order->id}");
    }

    protected function reversePlatformFee(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $platformWallet = Wallet::whereKey(Wallet::platform()->id)->lockForUpdate()->firstOrFail();

            $collected = WalletTransaction::where('wallet_id', $platformWallet->id)
                ->where('reference_type', Order::class)
                ->where('reference_id', $order->id)
                ->where('category', 'platform_fee_collected')
                ->first();

            $alreadyReversed = WalletTransaction::where('wallet_id', $platformWallet->id)
                ->where('reference_type', Order::class)
                ->where('reference_id', $order->id)
                ->where('category', 'platform_fee_reversed')
                ->exists();

            if (! $collected || $alreadyReversed) {
                return;
            }

            $beforeBal = (float) $platformWallet->balance;
            $platformWallet->balance = $beforeBal - (float) $collected->amount;
            $platformWallet->save();

            WalletTransaction::create([
                'wallet_id' => $platformWallet->id,
                'type' => 'debit',
                'category' => 'platform_fee_reversed',
                'amount' => $collected->amount,
                'balance_before' => $beforeBal,
                'balance_after' => $platformWallet->balance,
                'pending_balance_before' => (float) $platformWallet->pending_balance,
                'pending_balance_after' => (float) $platformWallet->pending_balance,
                'status' => 'completed',
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'description' => "Platform fee reversed for cancelled Order #{$order->id}",
                'metadata' => ['collected_transaction_id' => $collected->id],
            ]);
        });
    }

    /**
     * Whole minor units, so money comparisons never depend on float noise.
     */
    protected function cents(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Record a Printlet COD remittance deposited into Quirka's bank account.
     */
    public function recordPrintletRemittance(
        float $amount,
        string $remittanceDate,
        string $referenceNumber,
        User $admin,
        ?string $notes = null
    ): PrintletRemittance {
        if ($amount <= 0.00) {
            throw new InvalidArgumentException('Remittance amount must be greater than zero.');
        }

        return PrintletRemittance::create([
            'amount' => $amount,
            'remittance_date' => $remittanceDate,
            'reference_number' => $referenceNumber,
            'status' => 'received',
            'notes' => $notes,
            'recorded_by' => $admin->id,
        ]);
    }
}
