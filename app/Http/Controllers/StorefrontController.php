<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\ContactMessage;
use App\Models\HomepageSection;
use App\Models\KittyPlan;
use App\Models\Metal;
use App\Models\Product;
use App\Services\KittyService;
use App\Services\PricingService;
use App\Services\RateService;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StorefrontController extends Controller
{
    public function home(Request $request)
    {
        $preview = $request->boolean('preview') && $request->user()?->hasPermission('cms.manage');
        $sections = HomepageSection::query()
            ->when(! $preview, fn ($query) => $query->where('is_active', true))
            ->with(['slides' => fn ($query) => $query->when(! $preview, fn ($slides) => $slides->where('is_active', true))->orderBy('sort')])
            ->orderBy('sort')
            ->get();

        return view('store.home', [
            'sections' => $sections,
            'preview' => $preview,
            'categories' => Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort')->with('children')->get(),
            'featuredProducts' => Product::query()->where('is_active', true)->where('is_featured', true)->with('media', 'metal', 'purity')->take(4)->get(),
            'newProducts' => Product::query()->where('is_active', true)->where('is_new', true)->with('media', 'metal', 'purity')->latest()->take(8)->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('sort')->take(3)->get(),
            'rates' => app(RateService::class)->current(),
            'plans' => KittyPlan::query()->where('is_active', true)->orderBy('installment_amount')->take(2)->get(),
        ]);
    }

    public function catalogue(Request $request, ?Category $category = null)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'metal' => ['nullable', 'integer'],
            'purity' => ['nullable', 'integer'],
            'collection' => ['nullable', 'integer'],
            'gemstone' => ['nullable', Rule::in(['diamond', 'gemstone'])],
            'availability' => ['nullable', Rule::in(['in_stock', 'made_to_order'])],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_weight' => ['nullable', 'numeric', 'min:0'],
            'max_weight' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'name'])],
        ]);

        $query = Product::query()->where('is_active', true)->with('media', 'metal', 'purity', 'category');

        if ($category) {
            $ids = Category::query()->where('parent_id', $category->id)->pluck('id')->push($category->id);
            $query->whereIn('category_id', $ids);
        }
        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('summary', 'like', $term));
        }
        if (! empty($filters['metal'])) {
            $query->where('metal_id', $filters['metal']);
        }
        if (! empty($filters['purity'])) {
            $query->where('purity_option_id', $filters['purity']);
        }
        if (! empty($filters['collection'])) {
            $query->whereHas('collections', fn ($inner) => $inner->where('collections.id', $filters['collection']));
        }
        if (($filters['gemstone'] ?? null) === 'diamond') {
            $query->whereHas('diamondSpecs');
        }
        if (($filters['gemstone'] ?? null) === 'gemstone') {
            $query->whereHas('gemstoneSpecs');
        }
        if (! empty($filters['availability'])) {
            $query->where('stock_status', $filters['availability']);
        }
        if (isset($filters['min_price'])) {
            $query->where('cached_price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('cached_price', '<=', $filters['max_price']);
        }
        if (isset($filters['min_weight'])) {
            $query->where('net_weight', '>=', $filters['min_weight']);
        }
        if (isset($filters['max_weight'])) {
            $query->where('net_weight', '<=', $filters['max_weight']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('cached_price'),
            'price_desc' => $query->orderByDesc('cached_price'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('store.catalogue', [
            'products' => $query->paginate(12)->withQueryString(),
            'category' => $category,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort')->get(),
            'metals' => Metal::query()->where('is_active', true)->with('purities')->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function category(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        return $this->catalogue($request, $category);
    }

    public function product(Product $product, PricingService $pricing)
    {
        abort_unless($product->is_active, 404);
        $product->load('media', 'metal', 'purity', 'category', 'variants', 'diamondSpecs', 'gemstoneSpecs', 'collections', 'tags');

        return view('store.product', [
            'product' => $product,
            'quote' => $pricing->quote($product),
            'related' => Product::query()
                ->where('is_active', true)
                ->where('id', '!=', $product->id)
                ->where('category_id', $product->category_id)
                ->with('media')
                ->take(4)
                ->get(),
        ]);
    }

    public function rates(RateService $rates)
    {
        return view('store.rates', [
            'rates' => $rates->current(),
            'history' => Settings::bool('rate_history_enabled', true)
                ? \App\Models\MetalRate::query()->with('metal', 'purity', 'author')->orderByDesc('effective_at')->paginate(20)
                : null,
        ]);
    }

    public function calculator()
    {
        return view('store.calculator', [
            'metals' => Metal::query()->where('is_active', true)->with('purities')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'quote' => null,
        ]);
    }

    public function calculate(Request $request, PricingService $pricing)
    {
        $data = $request->validate([
            'metal_id' => ['required', 'exists:metals,id'],
            'purity_option_id' => ['required', 'exists:purity_options,id'],
            'net_weight' => ['required', 'numeric', 'min:0.001'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'making_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'making_value' => ['nullable', 'numeric', 'min:0'],
            'wastage_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'wastage_value' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'diamond_carat' => ['nullable', 'numeric', 'min:0'],
            'diamond_count' => ['nullable', 'integer', 'min:1'],
            'diamond_rate' => ['nullable', 'numeric', 'min:0'],
            'gemstone_value' => ['nullable', 'numeric', 'min:0'],
            'gemstone_type' => ['nullable', 'string', 'max:80'],
        ]);

        return view('store.calculator', [
            'metals' => Metal::query()->where('is_active', true)->with('purities')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'quote' => $pricing->estimate($data),
            'input' => $data,
        ]);
    }

    public function kitty()
    {
        return view('store.kitty.index', [
            'plans' => KittyPlan::query()->where('is_active', true)->orderBy('installment_amount')->get(),
        ]);
    }

    public function kittyShow(KittyPlan $plan)
    {
        abort_unless($plan->is_active, 404);

        return view('store.kitty.show', ['plan' => $plan]);
    }

    public function enroll(KittyPlan $plan, KittyService $kitty)
    {
        $membership = $kitty->enroll(request()->user(), $plan);

        return redirect()->route('account.kitty')->with('status', 'You are enrolled in '.$membership->plan->name.'.');
    }

    public function page(CmsPage $page)
    {
        abort_unless($page->is_published, 404);

        return view('store.page', ['page' => $page]);
    }

    public function contact()
    {
        return view('store.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);
        ContactMessage::query()->create($data);

        return back()->with('status', 'Message received. The store will reply from the contact details you entered.');
    }
}
