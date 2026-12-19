<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\ContactMessage;
use App\Models\HomepageSection;
use App\Models\HomepageSlide;
use App\Models\Metal;
use App\Models\Order;
use App\Models\Permission;
use App\Models\PricingRule;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RateService;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentAdminController extends Controller
{
    public function dashboard()
    {
        $sales = Order::query()->where('payment_status', 'paid')->where('status', '!=', 'cancelled');

        return view('admin.dashboard', [
            'orders' => Order::query()->count(),
            'sales' => (clone $sales)->sum('total'),
            'pendingPayments' => Order::query()->where('payment_status', 'pending')->count(),
            'customers' => User::query()->whereHas('role', fn ($query) => $query->where('slug', 'customer'))->count(),
            'lowStock' => \App\Models\Product::query()->where('track_inventory', true)->where('quantity', '<=', (int) Settings::get('low_stock_threshold', 2))->count(),
            'kittyCount' => \App\Models\KittyMembership::query()->where('status', 'active')->count(),
            'kittyPaid' => \App\Models\KittyInstallment::query()->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'recentOrders' => Order::query()->latest()->take(6)->get(),
            'activity' => AdminActivityLog::query()->with('user')->latest()->take(8)->get(),
            'chart' => Order::query()
                ->selectRaw('date(placed_at) as day, sum(total) as total')
                ->where('placed_at', '>=', now()->subDays(13))
                ->where('status', '!=', 'cancelled')
                ->groupBy('day')
                ->orderBy('day')
                ->get(),
        ]);
    }

    public function categories(Request $request)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'parent_id' => ['nullable', 'exists:categories,id'],
                'description' => ['nullable', 'string'],
            ]);
            Category::query()->create([
                ...$data,
                'slug' => Str::slug($data['name']),
                'is_active' => true,
            ]);

            return back()->with('status', 'Category saved.');
        }

        return view('admin.categories', ['categories' => Category::query()->with('parent')->orderBy('sort')->get()]);
    }

    public function collections(Request $request)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string']]);
            Collection::query()->create([...$data, 'slug' => Str::slug($data['name']), 'is_active' => true]);

            return back()->with('status', 'Collection saved.');
        }

        return view('admin.collections', ['collections' => Collection::query()->orderBy('sort')->get()]);
    }

    public function rates(RateService $rates)
    {
        return view('admin.rates', [
            'metals' => Metal::query()->with('purities')->get(),
            'current' => $rates->current(),
            'history' => \App\Models\MetalRate::query()->with('metal', 'purity', 'author')->latest('effective_at')->paginate(20),
        ]);
    }

    public function storeRate(Request $request, RateService $rates)
    {
        $data = $request->validate([
            'metal_id' => ['required', 'exists:metals,id'],
            'purity_option_id' => ['required', 'exists:purity_options,id'],
            'rate_per_gram' => ['required', 'numeric', 'min:0'],
            'effective_at' => ['required', 'date'],
            'source_note' => ['nullable', 'string', 'max:180'],
        ]);
        $rates->record((int) $data['metal_id'], (int) $data['purity_option_id'], (string) $data['rate_per_gram'], $data['effective_at'], $data['source_note'] ?? null, $request->user());

        return back()->with('status', 'Rate saved and catalogue prices refreshed.');
    }

    public function pricing()
    {
        return view('admin.pricing', ['rules' => PricingRule::query()->orderBy('component')->get()]);
    }

    public function storePricing(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'component' => ['required', Rule::in(['making', 'wastage', 'tax', 'additional'])],
            'calc_type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0'],
            'scope' => ['required', Rule::in(['global', 'category', 'product'])],
            'scope_id' => ['nullable', 'integer'],
        ]);
        $rule = PricingRule::query()->create([...$data, 'is_active' => true]);
        app(\App\Services\PricingService::class)->refreshAll();
        $audit->log('pricing.updated', $rule, $data);

        return back()->with('status', 'Pricing rule saved.');
    }

    public function homepage()
    {
        return view('admin.homepage', [
            'sections' => HomepageSection::query()->with('slides')->orderBy('sort')->get(),
        ]);
    }

    public function storeSection(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['hero', 'categories', 'products', 'collections', 'rates', 'kitty', 'story', 'contact', 'banner'])],
            'title' => ['nullable', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:240'],
            'body' => ['nullable', 'string'],
            'variant' => ['nullable', Rule::in(['single', 'carousel', 'video'])],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:200'],
        ]);
        $section = HomepageSection::query()->create([
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'body' => $data['body'] ?? null,
            'payload' => [
                'variant' => $data['variant'] ?? 'single',
                'cta_label' => $data['cta_label'] ?? null,
                'cta_url' => $data['cta_url'] ?? null,
                'autoplay' => $request->boolean('autoplay'),
                'duration' => (int) $request->input('duration', 6000),
                'muted' => true,
                'loop' => $request->boolean('loop'),
            ],
            'sort' => (int) HomepageSection::query()->max('sort') + 1,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->filled('slide_title')) {
            $section->slides()->create([
                'title' => $request->input('slide_title'),
                'description' => $request->input('slide_description'),
                'cta_label' => $request->input('slide_cta_label'),
                'cta_url' => $request->input('slide_cta_url'),
                'media_type' => 'image',
                'is_active' => true,
                'sort' => 1,
            ]);
        }

        return back()->with('status', 'Section saved.');
    }

    public function moveSection(Request $request, HomepageSection $section)
    {
        $payload = $section->payload ?? [];
        $payload['cta_label'] = $request->input('cta_label', $payload['cta_label'] ?? null);
        $payload['cta_url'] = $request->input('cta_url', $payload['cta_url'] ?? null);
        $payload['autoplay'] = $request->boolean('autoplay');
        $payload['duration'] = max(2000, (int) $request->input('duration', $payload['duration'] ?? 6000));
        $section->update([
            'sort' => max(0, (int) $request->input('sort', $section->sort)),
            'is_active' => $request->boolean('is_active'),
            'title' => $request->input('title', $section->title),
            'subtitle' => $request->input('subtitle', $section->subtitle),
            'body' => $request->input('body', $section->body),
            'payload' => $payload,
        ]);

        return back()->with('status', 'Section updated.');
    }

    public function storeSlide(Request $request, HomepageSection $section)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:400'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:200'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('store.image_max_kb')],
        ]);
        $path = $request->hasFile('image') ? $request->file('image')->store('homepage', 'public') : null;
        $section->slides()->create([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'cta_label' => $data['cta_label'] ?? null,
            'cta_url' => $data['cta_url'] ?? null,
            'image_path' => $path,
            'media_type' => $path ? 'image' : 'image',
            'alt' => $data['title'] ?? $section->title,
            'sort' => (int) $section->slides()->max('sort') + 1,
            'is_active' => true,
        ]);

        return back()->with('status', 'Slide added.');
    }

    public function destroySection(HomepageSection $section)
    {
        $section->delete();

        return back()->with('status', 'Section removed.');
    }

    public function destroySlide(HomepageSlide $slide)
    {
        $slide->delete();

        return back();
    }

    public function pages()
    {
        return view('admin.pages', ['pages' => CmsPage::query()->orderBy('title')->get()]);
    }

    public function updatePage(Request $request, CmsPage $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:280'],
        ]);
        $page->update([...$data, 'is_published' => $request->boolean('is_published')]);

        return back()->with('status', 'Page saved.');
    }

    public function settings()
    {
        return view('admin.settings', ['settings' => Settings::all()]);
    }

    public function updateSettings(Request $request, AuditLogger $audit)
    {
        $keys = [
            'business_name', 'tagline', 'phone', 'email', 'address', 'hours', 'whatsapp',
            'currency_code', 'currency_symbol', 'tax_label', 'shipping_flat_rate', 'shipping_free_over',
            'low_stock_threshold', 'diamond_default_per_carat', 'seo_title', 'seo_description',
            'payment_webhook_secret',
        ];
        foreach ($keys as $key) {
            if ($request->has($key)) {
                Settings::put($key, $request->input($key), 'business');
            }
        }
        foreach (['wallet_enabled', 'wallet_checkout_enabled', 'payment_sandbox_enabled', 'payment_store_enabled', 'rate_history_enabled', 'kitty_checkout_enabled'] as $flag) {
            Settings::put($flag, $request->boolean($flag) ? '1' : '0', 'business');
        }
        $audit->log('settings.updated', null, ['keys' => $keys]);

        return back()->with('status', 'Settings saved.');
    }

    public function users()
    {
        return view('admin.users', [
            'users' => User::query()->with('role')->whereHas('role', fn ($query) => $query->where('slug', '!=', 'customer'))->get(),
            'roles' => Role::query()->with('permissions')->get(),
            'permissions' => Permission::query()->orderBy('group')->get(),
        ]);
    }

    public function storeUser(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $data['role_id'],
            'status' => 'active',
        ]);
        $audit->log('role.assigned', $user, ['role_id' => $user->role_id]);

        return back()->with('status', 'Staff account created.');
    }

    public function reports(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();
        $orders = Order::query()->whereBetween('placed_at', [$from->startOfDay(), $to->endOfDay()])->where('status', '!=', 'cancelled');

        return view('admin.reports', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'orderCount' => (clone $orders)->count(),
            'revenue' => (clone $orders)->where('payment_status', 'paid')->sum('total'),
            'discount' => (clone $orders)->sum('discount'),
            'byStatus' => (clone $orders)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
            'coupons' => \App\Models\CouponRedemption::query()->whereBetween('created_at', [$from, $to->endOfDay()])->selectRaw('coupon_id, count(*) as uses, sum(amount) as amount')->groupBy('coupon_id')->with('coupon')->get(),
        ]);
    }

    public function messages()
    {
        return view('admin.messages', ['messages' => ContactMessage::query()->latest()->paginate(20)]);
    }
}
