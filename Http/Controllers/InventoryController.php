<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\ProductUnitConversion;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $business = $request->user()->business;

        $groups = ProductGroup::withCount('products')
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        $products = Product::with(['group', 'primaryUnit', 'secondaryUnit', 'unitConversions.unit'])
            ->where('business_id', $business->id)
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status'   => 'success',
                'groups'   => $groups,
                'units'    => $units,
                'products' => $products,
            ]);
        }

        return view('inventory.index', compact('groups', 'units', 'products'));
    }

    public function storeProductGroup(Request $request)
    {
        $business = $request->user()->business;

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
        $business = $request->user()->business;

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
        $business = $request->user()->business;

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
                'sales_price'                => (float) $validated['sales_price'],
                'sales_tax_inclusive'        => (bool) ($validated['sales_tax_inclusive'] ?? false),
                'mrp'                        => $validated['mrp'] ?? null,
                'wholesale_price'            => $validated['wholesale_price'] ?? null,
                'secondary_unit_sales_price' => $validated['secondary_unit_sales_price'] ?? null,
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
}
