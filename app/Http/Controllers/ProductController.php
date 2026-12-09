<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'unit'])->orderBy('product_name');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%")
                    ->orWhere('hsn_code', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->query('category_id')) {
            $query->where('category_id', $catId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('products.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'categories' => ProductCategory::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'categories' => ProductCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
            'nextCode' => SequenceService::next('products', 'product_code', 'PRD-', 3),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_code' => ['nullable', 'string', 'max:40', Rule::unique('products', 'product_code')->where('company_id', TenantContext::id())],
            'product_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'hsn_code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['product_code'] = $validated['product_code'] ?: SequenceService::next('products', 'product_code', 'PRD-', 3);
        $product = Product::create($validated);

        AuditService::log('product_created', $product, null, $product->toArray(), "Created product {$product->product_name}");

        return redirect()->route('products.index')->with('success', "Product {$product->product_name} created.");
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'unit', 'bookingItems.booking.vendor']);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => ProductCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:40', Rule::unique('products', 'product_code')->where('company_id', TenantContext::id())->ignore($product->id)],
            'product_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'hsn_code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', "Product {$product->product_name} updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->bookingItems()->exists()) {
            return back()->with('error', 'Cannot delete product used in existing bookings. Mark it Inactive instead.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'short_code' => ['required', 'string', 'max:20', Rule::unique('units', 'short_code')->where('company_id', TenantContext::id())],
            'allows_decimal' => ['nullable', 'boolean'],
        ]);

        Unit::create([
            'name' => $validated['name'],
            'short_code' => strtolower($validated['short_code']),
            'allows_decimal' => $request->boolean('allows_decimal'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Custom unit added.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('product_categories', 'name')->where('company_id', TenantContext::id())],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ProductCategory::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Product category added.');
    }
}
