<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\ProductUnitConversion;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        // Auto ensure default unit and group exist
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'PCS'],
            ['name' => 'Pieces', 'uqc_code' => 'PCS', 'allow_decimal' => false]
        );
        ProductGroup::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'General Goods'],
            ['default_gst_rate' => 18, 'default_hsn_code' => '9999']
        );

        $groups = ProductGroup::withCount('products')
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        $allItems = Product::with(['group', 'primaryUnit', 'secondaryUnit', 'unitConversions.unit'])
            ->where('business_id', $business->id)
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => 'success',
                'groups'        => $groups,
                'units'         => $units,
                'products'      => $allItems,
                'service_items' => $allItems->where('item_type', 'service')->values(),
            ]);
        }

        $products = $allItems->where('item_type', '!=', 'service')->values();
        $serviceCount = $allItems->where('item_type', 'service')->count();

        return view('inventory.index', compact('groups', 'units', 'products', 'serviceCount'));
    }

    public function services(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        foreach ([
            ['short_name' => 'DAY',  'name' => 'Days (Per Day)',       'uqc_code' => 'DAY', 'allow_decimal' => true],
            ['short_name' => 'HRS',  'name' => 'Hours',                'uqc_code' => 'HRS', 'allow_decimal' => true],
            ['short_name' => 'MON',  'name' => 'Months',               'uqc_code' => 'MON', 'allow_decimal' => true],
            ['short_name' => 'PAGE', 'name' => 'Per Page (Printing)',  'uqc_code' => 'PAG', 'allow_decimal' => false],
            ['short_name' => 'BOOK', 'name' => 'Per Book (Printing)',  'uqc_code' => 'BK',  'allow_decimal' => false],
        ] as $u) {
            Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => $u['short_name']],
                ['name' => $u['name'], 'uqc_code' => $u['uqc_code'], 'allow_decimal' => $u['allow_decimal']]
            );
        }

        ProductGroup::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Printing & Services'],
            ['default_gst_rate' => 18, 'default_hsn_code' => '998912']
        );

        $groups = ProductGroup::withCount('products')
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        $services = Product::with(['group', 'primaryUnit'])
            ->where('business_id', $business->id)
            ->where('item_type', 'service')
            ->latest()
            ->get();

        $productCount = Product::where('business_id', $business->id)
            ->where('item_type', '!=', 'service')
            ->count();

        if ($request->expectsJson()) {
            return response()->json([
                'status'   => 'success',
                'groups'   => $groups,
                'units'    => $units,
                'services' => $services,
            ]);
        }

        return view('inventory.services', compact('groups', 'units', 'services', 'productCount'));
    }

    public function storeProductGroup(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'name'             => 'required|string|max:150',
            'code'             => 'nullable|string|max:50',
            'parent_id'        => 'nullable|exists:product_groups,id',
            'description'      => 'nullable|string',
            'default_hsn_code' => 'nullable|string|max:20',
            'default_gst_rate' => 'required|numeric|min:0|max:40',
        ]);

        $group = ProductGroup::create(array_merge($validated, [
            'business_id' => $business->id,
        ]));

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'product_group' => $group], 201)
            : back()->with('success', "Product Group [{$group->name}] created.");
    }

    public function storeUnit(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'name'          => 'required|string|max:50',
            'short_name'    => 'required|string|max:20',
            'uqc_code'      => 'required|string|max:15',
            'allow_decimal' => 'boolean',
        ]);

        $unit = Unit::create(array_merge($validated, [
            'business_id' => $business->id,
            'short_name'  => strtoupper($validated['short_name']),
            'uqc_code'    => strtoupper($validated['uqc_code']),
        ]));

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'unit' => $unit], 201)
            : back()->with('success', "Unit [{$unit->name} ({$unit->short_name})] added.");
    }

    public function storeProduct(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        // Auto ensure default group & unit exist
        $defaultGroup = ProductGroup::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'General Goods'],
            ['default_gst_rate' => 18, 'default_hsn_code' => '9999']
        );
        $defaultUnit = Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'PCS'],
            ['name' => 'Pieces', 'uqc_code' => 'PCS', 'allow_decimal' => false]
        );

        $groupId = $request->input('product_group_id');
        if (!$groupId || !ProductGroup::where('id', $groupId)->where('business_id', $business->id)->exists()) {
            $request->merge(['product_group_id' => $defaultGroup->id]);
        }

        $unitId = $request->input('primary_unit_id');
        if (!$unitId || !Unit::where('id', $unitId)->where('business_id', $business->id)->exists()) {
            $request->merge(['primary_unit_id' => $defaultUnit->id]);
        }

        if (!$request->has('item_type') || empty($request->input('item_type'))) {
            $request->merge(['item_type' => 'product']);
        }
        if (!$request->has('sku') || empty(trim((string)$request->input('sku')))) {
            $request->merge(['sku' => 'SKU-' . strtoupper(Str::random(6))]);
        }
        if (!$request->has('hsn_sac_code') || empty(trim((string)$request->input('hsn_sac_code')))) {
            $request->merge(['hsn_sac_code' => '9999']);
        }
        if (!$request->has('tax_preference') || empty($request->input('tax_preference'))) {
            $request->merge(['tax_preference' => 'taxable']);
        }
        if (!$request->has('gst_rate')) {
            $request->merge(['gst_rate' => 18]);
        }
        if (!$request->has('purchase_price')) {
            $request->merge(['purchase_price' => 0]);
        }
        if (!$request->has('sales_price')) {
            $request->merge(['sales_price' => 0]);
        }

        $validated = $request->validate([
            'product_group_id'          => 'required|exists:product_groups,id',
            'item_type'                 => 'required|in:product,service',
            'name'                      => 'required|string|max:200',
            'sku'                       => 'required|string|max:80',
            'barcode'                   => 'nullable|string|max:80',
            'hsn_sac_code'              => 'required|string|max:20',
            'description'               => 'nullable|string',
            'primary_unit_id'           => 'required|exists:units,id',
            'secondary_unit_id'         => 'nullable|exists:units,id',
            'conversion_rate'           => 'nullable|numeric|min:0.0001',
            'purchase_price'            => 'required|numeric|min:0',
            'purchase_tax_inclusive'    => 'boolean',
            'sales_price'               => 'required|numeric|min:0',
            'sales_tax_inclusive'       => 'boolean',
            'mrp'                       => 'nullable|numeric|min:0',
            'wholesale_price'           => 'nullable|numeric|min:0',
            'secondary_unit_sales_price'=> 'nullable|numeric|min:0',
            'tax_preference'            => 'required|in:taxable,exempt,nil_rated,non_gst',
            'gst_rate'                  => 'required|numeric|min:0|max:40',
            'cess_rate'                 => 'nullable|numeric|min:0|max:100',
            'opening_stock'             => 'nullable|numeric|min:0',
            'reorder_level'             => 'nullable|numeric|min:0',
            'alternate_units'           => 'nullable|array',
            'alternate_units.*.unit_id' => 'required_with:alternate_units|exists:units,id',
            'alternate_units.*.conversion_factor' => 'required_with:alternate_units|numeric|min:0.0001',
            'alternate_units.*.purchase_price'    => 'nullable|numeric|min:0',
            'alternate_units.*.sales_price'       => 'nullable|numeric|min:0',
        ]);

        return DB::transaction(function () use ($business, $validated, $request) {
            $gstRate = (float) $validated['gst_rate'];
            $openingStock = (float) ($validated['opening_stock'] ?? 0);
            $purchasePrice = (float) $validated['purchase_price'];

            $isSalesTaxInclusive = $request->boolean('sales_tax_inclusive') || $request->input('sales_tax_inclusive') == '1';
            $rawSalesPrice = (float) $validated['sales_price'];

            if ($isSalesTaxInclusive && $gstRate > 0) {
                $baseSalesPrice = round($rawSalesPrice / (1 + ($gstRate / 100)), 2);
                $mrp = $validated['mrp'] ?? $rawSalesPrice;
            } else {
                $baseSalesPrice = $rawSalesPrice;
                $mrp = $validated['mrp'] ?? round($rawSalesPrice * (1 + ($gstRate / 100)), 2);
            }

            $secSalesPrice = !empty($validated['secondary_unit_sales_price'])
                ? ($isSalesTaxInclusive && $gstRate > 0 ? round((float)$validated['secondary_unit_sales_price'] / (1 + ($gstRate / 100)), 2) : (float)$validated['secondary_unit_sales_price'])
                : null;

            $product = Product::create([
                'business_id'                => $business->id,
                'product_group_id'           => $validated['product_group_id'],
                'item_type'                  => $validated['item_type'],
                'name'                       => $validated['name'],
                'sku'                        => strtoupper($validated['sku']),
                'barcode'                    => $validated['barcode'] ?? null,
                'hsn_sac_code'               => $validated['hsn_sac_code'],
                'description'                => $validated['description'] ?? null,
                'primary_unit_id'            => $validated['primary_unit_id'],
                'secondary_unit_id'          => $validated['secondary_unit_id'] ?? null,
                'conversion_rate'            => (float) ($validated['conversion_rate'] ?? 1.0000),
                'purchase_price'             => $purchasePrice,
                'purchase_tax_inclusive'     => (bool) ($validated['purchase_tax_inclusive'] ?? false),
                'sales_price'                => $baseSalesPrice,
                'sales_tax_inclusive'        => $isSalesTaxInclusive,
                'mrp'                        => $mrp,
                'wholesale_price'            => $validated['wholesale_price'] ?? null,
                'secondary_unit_sales_price' => $secSalesPrice,
                'tax_preference'             => $validated['tax_preference'],
                'gst_rate'                   => $gstRate,
                'cgst_rate'                  => round($gstRate / 2, 2),
                'sgst_rate'                  => round($gstRate / 2, 2),
                'igst_rate'                  => $gstRate,
                'cess_rate'                  => (float) ($validated['cess_rate'] ?? 0),
                'opening_stock'              => $openingStock,
                'opening_stock_value'        => round($openingStock * $purchasePrice, 2),
                'current_stock'              => $openingStock,
                'reorder_level'              => (float) ($validated['reorder_level'] ?? 10),
                'is_active'                  => true,
            ]);

            if (!empty($validated['alternate_units'])) {
                foreach ($validated['alternate_units'] as $alt) {
                    ProductUnitConversion::create([
                        'product_id'        => $product->id,
                        'unit_id'           => $alt['unit_id'],
                        'conversion_factor' => $alt['conversion_factor'],
                        'purchase_price'    => $alt['purchase_price'] ?? ($purchasePrice * $alt['conversion_factor']),
                        'sales_price'       => $alt['sales_price'] ?? ((float) $validated['sales_price'] * $alt['conversion_factor']),
                    ]);
                }
            }

            if ($openingStock > 0) {
                StockMovement::create([
                    'business_id'           => $business->id,
                    'product_id'            => $product->id,
                    'voucher_type'          => 'opening',
                    'unit_id'               => $product->primary_unit_id,
                    'quantity_entered'      => $openingStock,
                    'primary_unit_quantity' => $openingStock,
                    'unit_cost'             => $purchasePrice,
                    'balance_after'         => $openingStock,
                    'movement_date'         => now()->toDateString(),
                    'remarks'               => 'Opening Stock',
                ]);
            }

            return $request->expectsJson()
                ? response()->json(['status' => 'success', 'product' => $product->load(['group', 'primaryUnit', 'secondaryUnit'])], 201)
                : back()->with('success', "Product [{$product->name}] with HSN {$product->hsn_sac_code} created.");
        });
    }

    public function updateProduct(Request $request, Product $product)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business || $product->business_id !== $business->id, 403);

        $validated = $request->validate([
            'product_group_id'           => 'required|exists:product_groups,id',
            'item_type'                  => 'required|in:product,service',
            'name'                       => 'required|string|max:200',
            'sku'                        => 'required|string|max:80',
            'barcode'                    => 'nullable|string|max:80',
            'hsn_sac_code'               => 'required|string|max:20',
            'description'                => 'nullable|string',
            'primary_unit_id'            => 'required|exists:units,id',
            'secondary_unit_id'          => 'nullable|exists:units,id',
            'conversion_rate'            => 'nullable|numeric|min:0.0001',
            'purchase_price'             => 'required|numeric|min:0',
            'purchase_tax_inclusive'     => 'nullable|boolean',
            'sales_price'                => 'required|numeric|min:0',
            'sales_tax_inclusive'        => 'nullable',
            'mrp'                        => 'nullable|numeric|min:0',
            'wholesale_price'            => 'nullable|numeric|min:0',
            'secondary_unit_sales_price' => 'nullable|numeric|min:0',
            'tax_preference'             => 'required|in:taxable,exempt,nil_rated,non_gst',
            'gst_rate'                   => 'required|numeric|min:0|max:40',
            'cess_rate'                  => 'nullable|numeric|min:0|max:100',
            'reorder_level'              => 'nullable|numeric|min:0',
            'current_stock'              => 'nullable|numeric|min:0',
        ]);

        $gstRate = (float) $validated['gst_rate'];
        $isSalesTaxInclusive = $request->boolean('sales_tax_inclusive') || $request->input('sales_tax_inclusive') == '1';
        $rawSalesPrice = (float) $validated['sales_price'];

        if ($isSalesTaxInclusive && $gstRate > 0) {
            $baseSalesPrice = round($rawSalesPrice / (1 + ($gstRate / 100)), 2);
            $mrp = $validated['mrp'] ?? $rawSalesPrice;
        } else {
            $baseSalesPrice = $rawSalesPrice;
            $mrp = $validated['mrp'] ?? round($rawSalesPrice * (1 + ($gstRate / 100)), 2);
        }

        $secSalesPrice = !empty($validated['secondary_unit_sales_price'])
            ? ($isSalesTaxInclusive && $gstRate > 0 ? round((float)$validated['secondary_unit_sales_price'] / (1 + ($gstRate / 100)), 2) : (float)$validated['secondary_unit_sales_price'])
            : null;

        $product->update([
            'product_group_id'           => $validated['product_group_id'],
            'item_type'                  => $validated['item_type'],
            'name'                       => $validated['name'],
            'sku'                        => strtoupper($validated['sku']),
            'barcode'                    => $validated['barcode'] ?? null,
            'hsn_sac_code'               => $validated['hsn_sac_code'],
            'description'                => $validated['description'] ?? null,
            'primary_unit_id'            => $validated['primary_unit_id'],
            'secondary_unit_id'          => $validated['secondary_unit_id'] ?? null,
            'conversion_rate'            => (float) ($validated['conversion_rate'] ?? 1.0000),
            'purchase_price'             => (float) $validated['purchase_price'],
            'purchase_tax_inclusive'     => (bool) ($validated['purchase_tax_inclusive'] ?? false),
            'sales_price'                => $baseSalesPrice,
            'sales_tax_inclusive'        => $isSalesTaxInclusive,
            'mrp'                        => $mrp,
            'wholesale_price'            => $validated['wholesale_price'] ?? null,
            'secondary_unit_sales_price' => $secSalesPrice,
            'tax_preference'             => $validated['tax_preference'],
            'gst_rate'                   => $gstRate,
            'cgst_rate'                  => round($gstRate / 2, 2),
            'sgst_rate'                  => round($gstRate / 2, 2),
            'igst_rate'                  => $gstRate,
            'cess_rate'                  => (float) ($validated['cess_rate'] ?? 0),
            'reorder_level'              => (float) ($validated['reorder_level'] ?? 10),
            'current_stock'              => array_key_exists('current_stock', $validated) && $validated['current_stock'] !== null ? (float) $validated['current_stock'] : $product->current_stock,
        ]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'product' => $product->fresh()])
            : back()->with('success', "Product [{$product->name}] updated successfully!");
    }
}
