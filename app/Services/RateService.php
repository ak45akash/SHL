<?php

namespace App\Services;

use App\Models\MetalRate;
use App\Models\User;
use Illuminate\Support\Collection;

class RateService
{
    public function current(): Collection
    {
        return MetalRate::query()
            ->with(['metal', 'purity'])
            ->where('effective_at', '<=', now())
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->get()
            ->unique(fn (MetalRate $rate) => $rate->metal_id.'-'.$rate->purity_option_id)
            ->values();
    }

    public function record(int $metalId, int $purityId, string $ratePerGram, string $effectiveAt, ?string $note, ?User $actor): MetalRate
    {
        $rate = MetalRate::query()->create([
            'metal_id' => $metalId,
            'purity_option_id' => $purityId,
            'rate_per_gram' => $ratePerGram,
            'effective_at' => $effectiveAt,
            'source_note' => $note,
            'created_by' => $actor?->id,
        ]);

        app(AuditLogger::class)->log('rate.updated', $rate, [
            'rate_per_gram' => $rate->rate_per_gram,
            'effective_at' => $effectiveAt,
        ]);
        app(PricingService::class)->refreshAll();

        return $rate;
    }
}
