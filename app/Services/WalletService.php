<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    public function for(User $user): Wallet
    {
        return Wallet::query()->firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function credit(User $user, string $amount, string $source, string $description, ?string $reference = null, ?int $staffUserId = null, array $meta = []): WalletLedgerEntry
    {
        return $this->move($user, 'credit', $amount, $source, $description, $reference, $staffUserId, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function debit(User $user, string $amount, string $source, string $description, ?string $reference = null, ?int $staffUserId = null, array $meta = []): WalletLedgerEntry
    {
        return $this->move($user, 'debit', $amount, $source, $description, $reference, $staffUserId, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function move(User $user, string $direction, string $amount, string $source, string $description, ?string $reference, ?int $staffUserId, array $meta): WalletLedgerEntry
    {
        $amount = Money::normalize($amount);
        if (Money::comp($amount, '0') !== 1) {
            throw new RuntimeException('Wallet amount must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $direction, $amount, $source, $description, $reference, $staffUserId, $meta) {
            $wallet = Wallet::query()->lockForUpdate()->firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
            $balance = Money::normalize($wallet->balance);
            if ($direction === 'debit' && Money::comp($balance, $amount) < 0) {
                throw new RuntimeException('Wallet balance is not enough.');
            }
            $next = $direction === 'credit' ? Money::add($balance, $amount) : Money::sub($balance, $amount);
            $wallet->forceFill(['balance' => $next])->save();

            return $wallet->entries()->create([
                'direction' => $direction,
                'amount' => $amount,
                'balance_after' => $next,
                'source' => $source,
                'reference' => $reference,
                'description' => $description,
                'staff_user_id' => $staffUserId,
                'meta' => $meta ?: null,
            ]);
        });
    }
}
