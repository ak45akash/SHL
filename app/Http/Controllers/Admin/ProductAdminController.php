<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Metal;
use App\Models\Product;
use App\Models\ProductCadFile;
use App\Models\ProductMedia;
use App\Models\Tag;
use App\Services\AuditLogger;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductAdminController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('category', 'metal')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"))
            ->latest()
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.form', $this->formData(new Product));
    }

    public function store(Request $request, PricingService $pricing, AuditLogger $audit)
    {
        $product = new Product;
        $this->fill($product, $request);
        $product->save();
        $this->syncRelations($product, $request);
        $this->storeUploads($product, $request);
        $pricing->refreshCachedPrice($product);
        $audit->log('product.created', $product);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product created.');
    }

    public function edit(Product $product)
    {
        $product->load('media', 'cadFiles', 'variants', 'diamondSpecs', 'gemstoneSpecs', 'collections', 'tags');

        return view('admin.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product, PricingService $pricing, AuditLogger $audit)
    {
        $manualChanged = $request->input('price_mode') === 'manual'
            && (string) $request->input('manual_price') !== (string) $product->manual_price;
        $this->fill($product, $request);
        if ($manualChanged) {
            $product->price_set_by = $request->user()->id;
            $product->price_set_at = now();
            $audit->log('price.override', $product, ['manual_price' => $product->manual_price]);
        }
        $product->save();
        $this->syncRelations($product, $request);
        $this->storeUploads($product, $request);
        $pricing->refreshCachedPrice($product);
        $audit->log('product.updated', $product);

        return back()->with('status', 'Product saved.');
    }

    public function destroy(Product $product, AuditLogger $audit)
    {
        $audit->log('product.deleted', $product, ['sku' => $product->sku]);
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product archived.');
    }

    public function cover(ProductMedia $media)
    {
        abort_unless($media->type === 'image', 422);
        $media->product->media()->where('type', 'image')->update(['is_cover' => false]);
        $media->update(['is_cover' => true]);

        return back()->with('status', 'Cover image updated.');
    }

    public function moveMedia(Request $request, ProductMedia $media)
    {
        $direction = $request->input('direction') === 'up' ? -1 : 1;
        $swap = $media->product->media()
            ->where('type', $media->type)
            ->where('sort', $direction < 0 ? '<' : '>', $media->sort)
            ->orderBy('sort', $direction < 0 ? 'desc' : 'asc')
            ->first();
        if ($swap) {
            $current = $media->sort;
            $media->update(['sort' => $swap->sort]);
            $swap->update(['sort' => $current]);
        }

        return back();
    }

    public function destroyMedia(ProductMedia $media)
    {
        if (! str_starts_with($media->path, 'brand/')) {
            Storage::disk('public')->delete($media->path);
        }
        $media->delete();

        return back();
    }

    public function downloadCad(ProductCadFile $cad, AuditLogger $audit)
    {
        abort_unless(request()->user()->hasPermission('cad.download'), 403);
        abort_if(str_contains($cad->path, '..'), 404);
        $audit->log('cad.download', $cad, ['product_id' => $cad->product_id]);

        return Storage::disk($cad->disk)->download($cad->path, $cad->original_name);
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'metals' => Metal::query()->with('purities')->where('is_active', true)->get(),
        ];
    }

    private function fill(Product $product, Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product->id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'jewellery_type' => ['required', 'string', 'max:40'],
            'summary' => ['nullable', 'string', 'max:280'],
            'description' => ['nullable', 'string'],
            'staff_notes' => ['nullable', 'string'],
            'metal_id' => ['nullable', 'exists:metals,id'],
            'purity_option_id' => ['nullable', 'exists:purity_options,id'],
            'gross_weight' => ['nullable', 'numeric', 'min:0'],
            'net_weight' => ['nullable', 'numeric', 'min:0'],
            'size' => ['nullable', 'string', 'max:40'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'price_mode' => ['required', Rule::in(['calculated', 'manual'])],
            'manual_price' => ['nullable', 'numeric', 'min:0'],
            'making_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'making_value' => ['nullable', 'numeric', 'min:0'],
            'wastage_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'wastage_value' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'stock_status' => ['required', Rule::in(['in_stock', 'made_to_order', 'out_of_stock'])],
            'track_inventory' => ['nullable', 'boolean'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'delivery_note' => ['nullable', 'string'],
            'customization_schema' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:280'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('store.image_max_kb')],
            'video' => ['nullable', 'file', 'mimes:mp4,webm', 'max:'.config('store.video_max_kb')],
            'cad' => ['nullable', 'file', 'max:'.config('store.cad_max_kb')],
        ]);

        $product->fill([
            ...collect($data)->only([
                'name', 'sku', 'category_id', 'jewellery_type', 'summary', 'description', 'staff_notes',
                'metal_id', 'purity_option_id', 'gross_weight', 'net_weight', 'size', 'dimensions',
                'price_mode', 'manual_price', 'making_type', 'making_value', 'wastage_type', 'wastage_value',
                'additional_charges', 'stock_status', 'quantity', 'delivery_note', 'meta_title', 'meta_description',
            ])->all(),
            'slug' => $product->slug ?: Str::slug($data['name']).'-'.Str::lower($data['sku']),
            'track_inventory' => $request->boolean('track_inventory'),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_new' => $request->boolean('is_new'),
            'additional_charges' => $data['additional_charges'] ?? 0,
            'quantity' => $data['quantity'] ?? 0,
            'customization_schema' => $this->schema($request->input('customization_schema')),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);
    }

    private function schema(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customization_schema' => 'Customization must be a JSON list of fields.',
            ]);
        }

        return $decoded;
    }

    private function syncRelations(Product $product, Request $request): void
    {
        $product->collections()->sync($request->input('collection_ids', []));
        $product->tags()->sync($request->input('tag_ids', []));

        if ($request->filled('variant_name')) {
            $product->variants()->updateOrCreate(
                ['sku' => $request->input('variant_sku') ?: $product->sku.'-OPT'],
                [
                    'name' => $request->input('variant_name'),
                    'price_adjustment' => $request->input('variant_price', 0),
                    'weight_adjustment' => $request->input('variant_weight', 0),
                    'is_active' => true,
                ],
            );
        }

        if ($request->filled('diamond_carat')) {
            $payload = [
                'shape' => $request->input('diamond_shape'),
                'carat' => $request->input('diamond_carat'),
                'color' => $request->input('diamond_color'),
                'clarity' => $request->input('diamond_clarity'),
                'cut' => $request->input('diamond_cut'),
                'count' => $request->input('diamond_count', 1),
                'price_basis' => $request->input('diamond_basis', 'per_carat'),
                'price_value' => $request->input('diamond_price', 0),
                'certification' => $request->input('diamond_certification'),
                'notes' => $request->input('diamond_notes'),
            ];
            $spec = $product->diamondSpecs()->first();
            $spec ? $spec->update($payload) : $product->diamondSpecs()->create($payload);
        }

        if ($request->filled('gemstone_type')) {
            $payload = [
                'stone_type' => $request->input('gemstone_type'),
                'shape' => $request->input('gemstone_shape'),
                'carat' => $request->input('gemstone_carat', 0),
                'count' => $request->input('gemstone_count', 1),
                'price_basis' => $request->input('gemstone_basis', 'fixed'),
                'price_value' => $request->input('gemstone_price', 0),
                'notes' => $request->input('gemstone_notes'),
            ];
            $spec = $product->gemstoneSpecs()->first();
            $spec ? $spec->update($payload) : $product->gemstoneSpecs()->create($payload);
        }
    }

    private function storeUploads(Product $product, Request $request): void
    {
        foreach ($request->file('images', []) as $index => $file) {
            $path = $file->store('products/'.$product->id, 'public');
            $product->media()->create([
                'type' => 'image',
                'path' => $path,
                'alt' => $product->name,
                'sort' => $product->media()->count() + $index,
                'is_cover' => ! $product->media()->where('type', 'image')->exists(),
            ]);
        }

        if ($request->hasFile('video')) {
            $path = $request->file('video')->store('products/'.$product->id, 'public');
            $product->media()->create([
                'type' => 'video',
                'path' => $path,
                'alt' => $product->name.' video',
                'sort' => 100,
            ]);
        }

        if ($request->hasFile('cad')) {
            $file = $request->file('cad');
            $extension = strtolower($file->getClientOriginalExtension());
            $allowed = config('store.cad_extensions');
            if (! in_array($extension, $allowed, true)) {
                abort(422, 'That CAD file type is not allowed.');
            }
            $path = $file->store('products/'.$product->id, 'cad');
            $product->cadFiles()->create([
                'disk' => 'cad',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'extension' => $extension,
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
