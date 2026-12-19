<?php

namespace App\Services;

use App\Models\KittyInstallment;
use App\Models\KittyMembership;
use App\Models\KittyPlan;
use App\Models\User;
use App\Notifications\KittyInstallmentReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KittyService
{
    public function enroll(User $user, KittyPlan $plan): KittyMembership
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'This plan is not open for enrollment.']);
        }
        if ($plan->starts_at && $plan->starts_at->isFuture()) {
            throw ValidationException::withMessages(['plan' => 'This plan has not started.']);
        }
        if ($plan->ends_at && $plan->ends_at->isPast()) {
            throw ValidationException::withMessages(['plan' => 'This plan is closed.']);
        }
        if ($plan->enrollment_limit !== null && $plan->memberships()->where('status', '!=', 'cancelled')->count() >= $plan->enrollment_limit) {
            throw ValidationException::withMessages(['plan' => 'This plan has reached its enrollment limit.']);
        }
        $existing = $plan->memberships()->where('user_id', $user->id)->whereIn('status', ['active', 'completed'])->exists();
        if ($existing) {
            throw ValidationException::withMessages(['plan' => 'You already have this plan in progress.']);
        }

        return DB::transaction(function () use ($user, $plan) {
            $enrolled = now();
            $matures = $plan->frequency === 'weekly'
                ? $enrolled->copy()->addWeeks($plan->duration_count)
                : $enrolled->copy()->addMonths($plan->duration_count);

            $membership = $plan->memberships()->create([
                'user_id' => $user->id,
                'status' => 'active',
                'enrolled_at' => $enrolled,
                'matures_at' => $matures,
            ]);

            for ($i = 1; $i <= $plan->duration_count; $i++) {
                $due = $plan->frequency === 'weekly'
                    ? $enrolled->copy()->addWeeks($i - 1)
                    : $enrolled->copy()->addMonths($i - 1);
                $membership->installments()->create([
                    'sequence' => $i,
                    'due_on' => $due->toDateString(),
                    'amount' => $plan->installment_amount,
                    'status' => 'pending',
                ]);
            }

            return $membership->load('installments', 'plan');
        });
    }

    public function markInstallmentPaid(KittyInstallment $installment, ?string $reference, ?int $staffId = null): void
    {
        if ($installment->status === 'paid') {
            return;
        }

        DB::transaction(function () use ($installment, $reference) {
            $installment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_reference' => $reference,
            ]);
            $membership = $installment->membership()->lockForUpdate()->first();
            $open = $membership->installments()->where('status', '!=', 'paid')->where('status', '!=', 'waived')->count();
            if ($open === 0 && $membership->status === 'active') {
                $membership->update(['status' => 'completed']);
            }
        });
    }

    public function refreshStatuses(): int
    {
        $overdue = KittyInstallment::query()
            ->where('status', 'pending')
            ->whereDate('due_on', '<', now()->toDateString())
            ->update(['status' => 'overdue']);

        $reminders = KittyInstallment::query()
            ->with('membership.user', 'membership.plan')
            ->whereIn('status', ['pending', 'overdue'])
            ->whereNull('reminded_at')
            ->whereDate('due_on', '<=', now()->addDays(3)->toDateString())
            ->get();

        foreach ($reminders as $installment) {
            $user = $installment->membership?->user;
            if ($user) {
                $user->notify(new KittyInstallmentReminder($installment));
            }
            $installment->update(['reminded_at' => now()]);
        }

        return $overdue;
    }

    public function redeem(KittyMembership $membership): void
    {
        if (! in_array($membership->status, ['active', 'completed'], true)) {
            throw ValidationException::withMessages(['membership' => 'This membership cannot be redeemed.']);
        }
        $unpaid = $membership->installments()->whereNotIn('status', ['paid', 'waived'])->exists();
        if ($unpaid) {
            throw ValidationException::withMessages(['membership' => 'All installments must be paid before redemption.']);
        }
        $membership->update([
            'status' => 'redeemed',
            'redeemed_at' => now(),
        ]);
    }
}
