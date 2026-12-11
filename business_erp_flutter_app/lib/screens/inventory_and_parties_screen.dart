import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class InventoryAndPartiesScreen extends StatefulWidget {
  const InventoryAndPartiesScreen({super.key});

  @override
  State<InventoryAndPartiesScreen> createState() => _InventoryAndPartiesScreenState();
}

class _InventoryAndPartiesScreenState extends State<InventoryAndPartiesScreen> {
  String _subTab = 'inventory';
  List<dynamic> _products = [];
  List<dynamic> _groups = [];
  List<dynamic> _units = [];
  List<dynamic> _parties = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final inv = await ErpMobileApiService.getInventory();
      final prt = await ErpMobileApiService.getParties();
      setState(() {
        _products = inv['products'] ?? [];
        _groups = inv['groups'] ?? [];
        _units = inv['units'] ?? [];
        _parties = prt['parties'] ?? [];
      });
    } catch (_) {} finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _openAddProductSheet() {
    final nameCtrl = TextEditingController();
    final skuCtrl = TextEditingController();
    final hsnCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final buyPriceCtrl = TextEditingController(text: '500');
    final sellPriceCtrl = TextEditingController(text: '750');
    final convRateCtrl = TextEditingController(text: '12');
    final openStockCtrl = TextEditingController(text: '100');

    int groupId = _groups.isNotEmpty ? _groups.first['id'] : 1;
    int primaryUnitId = _units.isNotEmpty ? _units.first['id'] : 1;
    int? secondaryUnitId = _units.length > 1 ? _units[1]['id'] : null;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(
          left: 20,
          right: 20,
          top: 20,
          bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
        ),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('New Multi-Unit Product (HSN & GST)', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Product Name *')),
              Row(
                children: [
                  Expanded(child: TextField(controller: skuCtrl, decoration: const InputDecoration(labelText: 'SKU *'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: hsnCtrl, decoration: const InputDecoration(labelText: 'HSN/SAC Code *'))),
                ],
              ),
              Row(
                children: [
                  Expanded(child: TextField(controller: buyPriceCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Purchase Price (₹)'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: sellPriceCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Sales Price (₹)'))),
                ],
              ),
              Row(
                children: [
                  Expanded(child: TextField(controller: convRateCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: '1 Sec Unit = X Primary'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: openStockCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Opening Stock'))),
                ],
              ),
              TextField(controller: descCtrl, decoration: const InputDecoration(labelText: 'Description')),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () async {
                    final name = nameCtrl.text.trim();
                    if (name.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Please enter Product Name')),
                      );
                      return;
                    }
                    final res = await ErpMobileApiService.createProduct({
                      'product_group_id': groupId,
                      'item_type': 'product',
                      'name': name,
                      'sku': skuCtrl.text.trim().isNotEmpty ? skuCtrl.text.trim() : 'SKU-${DateTime.now().millisecondsSinceEpoch % 100000}',
                      'hsn_sac_code': hsnCtrl.text.trim().isNotEmpty ? hsnCtrl.text.trim() : '9999',
                      'description': descCtrl.text.trim(),
                      'primary_unit_id': primaryUnitId,
                      'secondary_unit_id': secondaryUnitId,
                      'conversion_rate': double.tryParse(convRateCtrl.text) ?? 12,
                      'purchase_price': double.tryParse(buyPriceCtrl.text) ?? 0,
                      'sales_price': double.tryParse(sellPriceCtrl.text) ?? 0,
                      'tax_preference': 'taxable',
                      'gst_rate': 18,
                      'opening_stock': double.tryParse(openStockCtrl.text) ?? 0,
                    });
                    if (!ctx.mounted) return;
                    if (res['status'] == 'success' || res['product'] != null) {
                      Navigator.pop(ctx);
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(backgroundColor: const Color(0xFF059669), content: Text('Product "$name" added successfully!')),
                      );
                      _loadData();
                    } else {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to add product')),
                      );
                    }
                  },
                  child: const Text('Save Multi-Unit Product'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openAddPartySheet() {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final gstinCtrl = TextEditingController();
    final billingAddrCtrl = TextEditingController();
    final billingCityCtrl = TextEditingController();
    final billingPinCtrl = TextEditingController();
    final shippingAddrCtrl = TextEditingController();
    final shippingCityCtrl = TextEditingController();
    final shippingPinCtrl = TextEditingController();
    String partyType = 'client';
    String stateCode = '27';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(
          left: 20,
          right: 20,
          top: 20,
          bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
        ),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('New Client / Vendor Profile (Billing & Shipping Address)', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Client / Vendor Name *')),
              Row(
                children: [
                  Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone *'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: gstinCtrl, decoration: const InputDecoration(labelText: 'GSTIN (15-Digit)'))),
                ],
              ),
              const SizedBox(height: 8),
              const Text('1. Billing Address', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Colors.indigo)),
              TextField(controller: billingAddrCtrl, decoration: const InputDecoration(labelText: 'Billing Street Address')),
              Row(
                children: [
                  Expanded(child: TextField(controller: billingCityCtrl, decoration: const InputDecoration(labelText: 'Billing City'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: billingPinCtrl, decoration: const InputDecoration(labelText: 'Billing Pincode'))),
                ],
              ),
              const SizedBox(height: 8),
              const Text('2. Shipping Address (Delivery Address)', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Colors.teal)),
              TextField(controller: shippingAddrCtrl, decoration: const InputDecoration(labelText: 'Shipping Street Address')),
              Row(
                children: [
                  Expanded(child: TextField(controller: shippingCityCtrl, decoration: const InputDecoration(labelText: 'Shipping City'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: shippingPinCtrl, decoration: const InputDecoration(labelText: 'Shipping Pincode'))),
                ],
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () async {
                    final name = nameCtrl.text.trim();
                    if (name.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Please enter Client / Vendor Name')),
                      );
                      return;
                    }
                    final phone = phoneCtrl.text.trim().isNotEmpty ? phoneCtrl.text.trim() : '9999999999';
                    final res = await ErpMobileApiService.createParty({
                      'party_type': partyType,
                      'name': name,
                      'phone': phone,
                      'gst_registration_type': gstinCtrl.text.isNotEmpty ? 'registered_regular' : 'unregistered',
                      'gstin': gstinCtrl.text.trim(),
                      'billing_state_code': stateCode,
                      'billing_address': billingAddrCtrl.text.trim(),
                      'billing_city': billingCityCtrl.text.trim(),
                      'billing_pincode': billingPinCtrl.text.trim(),
                      'shipping_state_code': stateCode,
                      'shipping_address': shippingAddrCtrl.text.isNotEmpty ? shippingAddrCtrl.text.trim() : billingAddrCtrl.text.trim(),
                      'shipping_city': shippingCityCtrl.text.isNotEmpty ? shippingCityCtrl.text.trim() : billingCityCtrl.text.trim(),
                      'shipping_pincode': shippingPinCtrl.text.isNotEmpty ? shippingPinCtrl.text.trim() : billingPinCtrl.text.trim(),
                    });
                    if (!ctx.mounted) return;
                    if (res['status'] == 'success' || res['party'] != null) {
                      Navigator.pop(ctx);
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(backgroundColor: const Color(0xFF059669), content: Text('Client/Vendor "$name" saved!')),
                      );
                      _loadData();
                    } else {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to save party')),
                      );
                    }
                  },
                  child: const Text('Save Client Profile (Billing & Shipping)'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      floatingActionButton: _subTab == 'inventory'
          ? FloatingActionButton.extended(
              onPressed: _openAddProductSheet,
              icon: const Icon(Icons.add_box),
              label: const Text('Add Product'),
            )
          : FloatingActionButton.extended(
              onPressed: _openAddPartySheet,
              icon: const Icon(Icons.person_add),
              label: const Text('Add Client / Vendor'),
            ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'inventory', label: Text('Multi-Unit Inventory (${_products.length})')),
                ButtonSegment(value: 'parties', label: Text('Clients & Vendors (${_parties.length})')),
              ],
              selected: {_subTab},
              onSelectionChanged: (s) => setState(() => _subTab = s.first),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _loadData,
                    child: _subTab == 'inventory'
                        ? ListView.builder(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            itemCount: _products.length,
                            itemBuilder: (ctx, i) {
                              final p = _products[i];
                              final pUnit = p['primary_unit']?['short_name'] ?? 'PCS';
                              final sUnit = p['secondary_unit']?['short_name'];

                              return Card(
                                margin: const EdgeInsets.only(bottom: 10),
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(p['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                                      Text(
                                        'Group: ${p['group']?['name'] ?? 'General'} • HSN: ${p['hsn_sac_code']} • GST: ${p['gst_rate']}%',
                                        style: const TextStyle(fontSize: 12, color: Colors.indigo),
                                      ),
                                      if (p['description'] != null)
                                        Text('${p['description']}', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                                      const Divider(height: 14),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text('Purchase: ₹${p['purchase_price']}/$pUnit', style: const TextStyle(fontSize: 12)),
                                          Text('Sales: ₹${p['sales_price']}/$pUnit', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                                          Text('Stock: ${p['current_stock']} $pUnit', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Colors.teal)),
                                        ],
                                      ),
                                      if (sUnit != null)
                                        Padding(
                                          padding: const EdgeInsets.only(top: 4),
                                          child: Text(
                                            'Multi-Unit Conversion: 1 $sUnit = ${p['conversion_rate']} $pUnit',
                                            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.deepOrange),
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                              );
                            },
                          )
                        : ListView.builder(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            itemCount: _parties.length,
                            itemBuilder: (ctx, i) {
                              final pt = _parties[i];
                              return Card(
                                margin: const EdgeInsets.only(bottom: 10),
                                child: ListTile(
                                  title: Text(pt['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                                  subtitle: Text(
                                    '${(pt['party_type'] ?? '').toString().toUpperCase()} • GSTIN: ${pt['gstin'] ?? 'Unreg'}\nBilling: ${pt['billing_address'] ?? 'N/A'}, ${pt['billing_city'] ?? ''}\nShipping: ${pt['shipping_address'] ?? pt['billing_address'] ?? 'N/A'}, ${pt['shipping_city'] ?? pt['billing_city'] ?? ''}',
                                    style: const TextStyle(fontSize: 11),
                                  ),
                                  isThreeLine: true,
                                  trailing: Column(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      Text('Dr: ₹${pt['current_receivable']}', style: const TextStyle(fontSize: 11, color: Colors.green, fontWeight: FontWeight.bold)),
                                      Text('Cr: ₹${pt['current_payable']}', style: const TextStyle(fontSize: 11, color: Colors.red, fontWeight: FontWeight.bold)),
                                    ],
                                  ),
                                ),
                              );
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }
}
