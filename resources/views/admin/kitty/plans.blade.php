@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Kitty plans</h1>
<form method="post" action="{{ route('admin.kitty.store') }}" class="mt-6 grid gap-3 md:grid-cols-2">
    @csrf
    <label class="text-sm">Name<input class="field mt-1" name="name" required></label>
    <label class="text-sm">Installment<input class="field mt-1" name="installment_amount" required></label>
    <label class="text-sm">Frequency<select class="field mt-1" name="frequency"><option value="monthly">Monthly</option><option value="weekly">Weekly</option></select></label>
    <label class="text-sm">Installments<input class="field mt-1" name="duration_count" required></label>
    <label class="text-sm">Benefit<select class="field mt-1" name="benefit_type"><option value="none">None configured</option><option value="making_charge_waiver">Making charge waiver %</option><option value="bonus_percent">Bonus % to wallet</option><option value="store_credit">Fixed store credit</option></select></label>
    <label class="text-sm">Benefit value<input class="field mt-1" name="benefit_value" value="0"></label>
    <label class="text-sm md:col-span-2">Eligibility<textarea class="field mt-1" name="eligibility"></textarea></label>
    <label class="text-sm md:col-span-2">Terms<textarea class="field mt-1" name="terms" rows="4"></textarea></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <div><button class="btn btn-primary" type="submit">Create plan</button></div>
</form>
<ul class="mt-8 space-y-3 text-sm">@foreach ($plans as $plan)<li class="card p-4"><strong>{{ $plan->name }}</strong> · {{ \App\Support\Money::format($plan->installment_amount) }} · {{ $plan->memberships_count }} members · {{ $plan->benefitSummary() }}</li>@endforeach</ul>
@endsection
