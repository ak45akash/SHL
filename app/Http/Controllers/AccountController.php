<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\KittyInstallment;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\KittyService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index()
    {
        $user = request()->user();

        return view('account.dashboard', [
            'orders' => $user->orders()->latest()->take(5)->get(),
            'memberships' => $user->kittyMemberships()->with('plan')->latest()->take(3)->get(),
            'wallet' => $user->wallet,
        ]);
    }

    public function profile()
    {
        return view('account.profile');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);
        $user->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('status', 'Profile updated.');
    }

    public function addresses()
    {
        return view('account.addresses', ['addresses' => request()->user()->addresses()->latest()->get()]);
    }

    public function storeAddress(Request $request)
    {
        $data = $this->addressData($request);
        if ($request->boolean('is_default')) {
            $request->user()->addresses()->update(['is_default' => false]);
        }
        $request->user()->addresses()->create($data);

        return back()->with('status', 'Address saved.');
    }

    public function destroyAddress(Address $address)
    {
        abort_unless($address->user_id === request()->user()->id, 403);
        $address->delete();

        return back();
    }

    public function orders()
    {
        return view('account.orders', [
            'orders' => request()->user()->orders()->latest()->paginate(10),
        ]);
    }

    public function order(Order $order)
    {
        abort_unless($order->user_id === request()->user()->id, 403);

        return view('account.order', ['order' => $order->load('items', 'payments', 'histories')]);
    }

    public function cancel(Request $request, Order $order, CheckoutService $checkout)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $checkout->cancel($order, $request->user(), $data['note'] ?? 'Cancelled by customer');

        return back()->with('status', 'Order cancelled.');
    }

    public function wallet()
    {
        abort_unless(Settings::bool('wallet_enabled', true), 404);
        $wallet = app(\App\Services\WalletService::class)->for(request()->user());

        return view('account.wallet', [
            'wallet' => $wallet,
            'entries' => $wallet->entries()->paginate(20),
        ]);
    }

    public function kitty()
    {
        return view('account.kitty', [
            'memberships' => request()->user()->kittyMemberships()->with('plan', 'installments')->latest()->get(),
            'sandbox' => Settings::bool('payment_sandbox_enabled', true),
        ]);
    }

    public function payInstallment(KittyInstallment $installment, KittyService $kitty)
    {
        abort_unless(Settings::bool('payment_sandbox_enabled', true), 403);
        abort_unless($installment->membership?->user_id === request()->user()->id, 403);
        $kitty->markInstallmentPaid($installment, 'sandbox-'.now()->timestamp);

        return back()->with('status', 'Sandbox payment recorded for installment '.$installment->sequence.'.');
    }

    public function preferences(Request $request)
    {
        $data = $request->validate([
            'order_email' => ['nullable', 'boolean'],
            'kitty_email' => ['nullable', 'boolean'],
        ]);
        foreach (['order' => 'order_email', 'kitty' => 'kitty_email'] as $type => $field) {
            $request->user()->notificationPreferences()->updateOrCreate(
                ['channel' => 'mail', 'notification_type' => $type],
                ['enabled' => $request->boolean($field)],
            );
        }

        return back()->with('status', 'Notification preferences saved.');
    }

    private function addressData(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'line1' => ['required', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'postal_code' => ['required', 'string', 'max:12'],
            'country' => ['nullable', 'string', 'max:80'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }
}
