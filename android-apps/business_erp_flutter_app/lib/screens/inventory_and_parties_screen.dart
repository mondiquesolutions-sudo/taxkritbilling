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
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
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
                if (_groups.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int>(
                    value: _groups.any((g) => g['id'] == groupId) ? groupId : _groups.first['id'] as int,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Product Group', border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8)),
                    items: _groups.map((g) => DropdownMenuItem<int>(value: g['id'] as int, child: Text('${g['name']}'))).toList(),
                    onChanged: (v) => setModalState(() => groupId = v ?? groupId),
                  ),
                ],
                if (_units.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<int>(
                          value: _units.any((u) => u['id'] == primaryUnitId) ? primaryUnitId : _units.first['id'] as int,
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Primary Unit *', border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8)),
                          items: _units.map((u) => DropdownMenuItem<int>(value: u['id'] as int, child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)))).toList(),
                          onChanged: (v) => setModalState(() => primaryUnitId = v ?? primaryUnitId),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: DropdownButtonFormField<int?>(
                          value: (secondaryUnitId != null && _units.any((u) => u['id'] == secondaryUnitId)) ? secondaryUnitId : null,
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Secondary Unit', border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8)),
                          items: [
                            const DropdownMenuItem<int?>(value: null, child: Text('None', style: TextStyle(fontSize: 12))),
                            ..._units.map((u) => DropdownMenuItem<int?>(value: u['id'] as int, child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)))),
                          ],
                          onChanged: (v) => setModalState(() => secondaryUnitId = v),
                        ),
                      ),
                    ],
                  ),
                ],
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

  void _openAddUnitSheet() {
    final nameCtrl = TextEditingController();
    final shortCtrl = TextEditingController();
    final uqcCtrl = TextEditingController();
    bool allowDecimal = true;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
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
                const Text('Add Inventory Unit (UQC)', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Unit Name * (e.g. Pieces, Kilograms)')),
                Row(
                  children: [
                    Expanded(child: TextField(controller: shortCtrl, textCapitalization: TextCapitalization.characters, decoration: const InputDecoration(labelText: 'Short Name * (e.g. PCS)'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: uqcCtrl, textCapitalization: TextCapitalization.characters, decoration: const InputDecoration(labelText: 'GST UQC Code * (e.g. PCS)'))),
                  ],
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Allow Decimal Quantities', style: TextStyle(fontSize: 13)),
                  value: allowDecimal,
                  onChanged: (v) => setModalState(() => allowDecimal = v),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () async {
                      final name = nameCtrl.text.trim();
                      final shortName = shortCtrl.text.trim().toUpperCase();
                      final uqc = uqcCtrl.text.trim().isNotEmpty ? uqcCtrl.text.trim().toUpperCase() : shortName;
                      if (name.isEmpty || shortName.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Please enter Unit Name and Short Name')),
                        );
                        return;
                      }
                      final res = await ErpMobileApiService.createUnit({
                        'name': name,
                        'short_name': shortName,
                        'uqc_code': uqc,
                        'allow_decimal': allowDecimal,
                      });
                      if (!ctx.mounted) return;
                      if (res['status'] == 'success' || res['unit'] != null) {
                        Navigator.pop(ctx);
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(backgroundColor: const Color(0xFF059669), content: Text('Unit "$shortName" added successfully!')),
                        );
                        _loadData();
                      } else {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to add unit')),
                        );
                      }
                    },
                    child: const Text('Save Inventory Unit'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final physicalProducts = _products.where((p) => (p['item_type'] ?? 'product').toString().toLowerCase() != 'service').toList();

    return Scaffold(
      floatingActionButton: _subTab == 'inventory'
          ? FloatingActionButton.extended(
              onPressed: _openAddProductSheet,
              icon: const Icon(Icons.add_box),
              label: const Text('Add Product'),
            )
          : _subTab == 'units'
              ? FloatingActionButton.extended(
                  onPressed: _openAddUnitSheet,
                  icon: const Icon(Icons.straighten),
                  label: const Text('Add Unit'),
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
                ButtonSegment(value: 'inventory', label: Text('Products (${physicalProducts.length})')),
                ButtonSegment(value: 'units', label: Text('Units (${_units.length})')),
                ButtonSegment(value: 'parties', label: Text('Parties (${_parties.length})')),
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
                            itemCount: physicalProducts.length,
                            itemBuilder: (ctx, i) {
                              final p = physicalProducts[i];
                              final pUnit = p['primary_unit']?['short_name'] ?? 'PCS';
                              final sUnit = p['secondary_unit']?['short_name'];

                              return Card(
                                margin: const EdgeInsets.only(bottom: 10),
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Expanded(child: Text(p['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15))),
                                          IconButton(
                                            icon: const Icon(Icons.edit_rounded, color: Colors.indigo, size: 20),
                                            tooltip: 'Edit Product',
                                            onPressed: () => _openEditProductSheet(p),
                                          ),
                                        ],
                                      ),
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
                        : _subTab == 'units'
                            ? ListView.builder(
                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                itemCount: _units.length,
                                itemBuilder: (ctx, i) {
                                  final u = _units[i];
                                  return Card(
                                    margin: const EdgeInsets.only(bottom: 8),
                                    child: ListTile(
                                      leading: CircleAvatar(
                                        backgroundColor: const Color(0xFFEEF2FF),
                                        child: Text(
                                          '${u['short_name'] ?? 'U'}',
                                          style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                                        ),
                                      ),
                                      title: Text('${u['name'] ?? ''} (${u['short_name'] ?? ''})', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                                      subtitle: Text('UQC: ${u['uqc_code'] ?? u['short_name'] ?? 'N/A'} • Decimal: ${u['allow_decimal'] == true ? 'Yes' : 'No'}', style: const TextStyle(fontSize: 12)),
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
                                  trailing: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Column(
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Text('Dr: ₹${pt['current_receivable']}', style: const TextStyle(fontSize: 11, color: Colors.green, fontWeight: FontWeight.bold)),
                                          Text('Cr: ₹${pt['current_payable']}', style: const TextStyle(fontSize: 11, color: Colors.red, fontWeight: FontWeight.bold)),
                                        ],
                                      ),
                                      IconButton(
                                        icon: const Icon(Icons.edit_rounded, color: Colors.indigo, size: 20),
                                        tooltip: 'Edit Party',
                                        onPressed: () => _openEditPartySheet(pt),
                                      ),
                                      IconButton(
                                        icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                                        tooltip: 'Delete Party',
                                        onPressed: () => _confirmDeleteParty(pt),
                                      ),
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

  Future<void> _confirmDeleteParty(Map<String, dynamic> pt) async {
    final int? partyId = int.tryParse('${pt['id']}');
    if (partyId == null) return;
    final partyName = (pt['name'] ?? 'this party').toString();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete Party'),
        content: Text('Delete "$partyName"? This action cannot be undone.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    final res = await ErpMobileApiService.deleteParty(partyId);
    if (!mounted) return;
    if (res['status'] == 'success') {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Party deleted'), backgroundColor: Colors.green),
      );
      _loadData();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Could not delete party'), backgroundColor: Colors.red),
      );
    }
  }

  void _openEditProductSheet(Map<String, dynamic> p) {
    final nameCtrl = TextEditingController(text: '${p['name'] ?? ''}');
    final skuCtrl = TextEditingController(text: '${p['sku'] ?? ''}');
    final hsnCtrl = TextEditingController(text: '${p['hsn_sac_code'] ?? ''}');
    final buyPriceCtrl = TextEditingController(text: '${p['purchase_price'] ?? 0}');
    final sellPriceCtrl = TextEditingController(text: '${p['sales_price'] ?? 0}');
    final gstCtrl = TextEditingController(text: '${p['gst_rate'] ?? 18}');
    final stockCtrl = TextEditingController(text: '${p['current_stock'] ?? 0}');
    final reorderCtrl = TextEditingController(text: '${p['reorder_level'] ?? 10}');

    int primaryUnitId = p['primary_unit_id'] ?? (_units.isNotEmpty ? _units.first['id'] : 1);
    int? secondaryUnitId = p['secondary_unit_id'];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(left: 20, right: 20, top: 20, bottom: MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Edit Product', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Product Name *')),
                Row(children: [
                  Expanded(child: TextField(controller: skuCtrl, decoration: const InputDecoration(labelText: 'SKU *'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: hsnCtrl, decoration: const InputDecoration(labelText: 'HSN/SAC *'))),
                ]),
                if (_units.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Row(children: [
                    Expanded(
                      child: DropdownButtonFormField<int>(
                        value: _units.any((u) => u['id'] == primaryUnitId) ? primaryUnitId : _units.first['id'] as int,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Primary Unit *', border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8)),
                        items: _units.map((u) => DropdownMenuItem<int>(value: u['id'] as int, child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)))).toList(),
                        onChanged: (v) => setModalState(() => primaryUnitId = v ?? primaryUnitId),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: DropdownButtonFormField<int?>(
                        value: (secondaryUnitId != null && _units.any((u) => u['id'] == secondaryUnitId)) ? secondaryUnitId : null,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Secondary Unit', border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8)),
                        items: [
                          const DropdownMenuItem<int?>(value: null, child: Text('None', style: TextStyle(fontSize: 12))),
                          ..._units.map((u) => DropdownMenuItem<int?>(value: u['id'] as int, child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)))),
                        ],
                        onChanged: (v) => setModalState(() => secondaryUnitId = v),
                      ),
                    ),
                  ]),
                ],
                Row(children: [
                  Expanded(child: TextField(controller: buyPriceCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Purchase Price (₹)'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: sellPriceCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Sales Price (₹)'))),
                ]),
                Row(children: [
                  Expanded(child: TextField(controller: gstCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'GST %'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: stockCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Current Stock'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: reorderCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Reorder Alert'))),
                ]),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () async {
                      final payload = {
                        'product_group_id': p['product_group_id'] ?? (_groups.isNotEmpty ? _groups.first['id'] : 1),
                        'item_type': p['item_type'] ?? 'product',
                        'name': nameCtrl.text.trim(),
                        'sku': skuCtrl.text.trim(),
                        'hsn_sac_code': hsnCtrl.text.trim(),
                        'primary_unit_id': primaryUnitId,
                        'secondary_unit_id': secondaryUnitId,
                        'conversion_rate': double.tryParse('${p['conversion_rate'] ?? 1}') ?? 1,
                        'purchase_price': double.tryParse(buyPriceCtrl.text) ?? 0,
                        'sales_price': double.tryParse(sellPriceCtrl.text) ?? 0,
                        'tax_preference': p['tax_preference'] ?? 'taxable',
                        'gst_rate': double.tryParse(gstCtrl.text) ?? 18,
                        'current_stock': double.tryParse(stockCtrl.text) ?? 0,
                        'reorder_level': double.tryParse(reorderCtrl.text) ?? 10,
                      };
                      final res = await ErpMobileApiService.updateProduct(p['id'], payload);
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (res['status'] == 'success') {
                        _loadData();
                      } else if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res['message'] ?? 'Update failed')));
                      }
                    },
                    child: const Text('Save Product Changes'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _openEditPartySheet(Map<String, dynamic> pt) {
    final nameCtrl = TextEditingController(text: '${pt['name'] ?? ''}');
    final phoneCtrl = TextEditingController(text: '${pt['phone'] ?? ''}');
    final emailCtrl = TextEditingController(text: '${pt['email'] ?? ''}');
    final gstinCtrl = TextEditingController(text: '${pt['gstin'] ?? ''}');
    final stateCtrl = TextEditingController(text: '${pt['billing_state_code'] ?? '27'}');
    final cityCtrl = TextEditingController(text: '${pt['billing_city'] ?? ''}');
    final addrCtrl = TextEditingController(text: '${pt['billing_address'] ?? ''}');
    String partyType = '${pt['party_type'] ?? 'client'}';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.only(left: 20, right: 20, top: 20, bottom: MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Edit Client / Vendor', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                DropdownButtonFormField<String>(
                  value: ['client', 'vendor', 'both'].contains(partyType) ? partyType : 'client',
                  decoration: const InputDecoration(labelText: 'Party Type'),
                  items: const [
                    DropdownMenuItem(value: 'client', child: Text('Client (Customer)')),
                    DropdownMenuItem(value: 'vendor', child: Text('Vendor (Supplier)')),
                    DropdownMenuItem(value: 'both', child: Text('Both')),
                  ],
                  onChanged: (v) => setSheetState(() => partyType = v ?? 'client'),
                ),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Name *')),
                Row(children: [
                  Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Email'))),
                ]),
                Row(children: [
                  Expanded(flex: 2, child: TextField(controller: gstinCtrl, decoration: const InputDecoration(labelText: 'GSTIN'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: stateCtrl, decoration: const InputDecoration(labelText: 'State Code'))),
                ]),
                TextField(controller: cityCtrl, decoration: const InputDecoration(labelText: 'City')),
                TextField(controller: addrCtrl, decoration: const InputDecoration(labelText: 'Billing Address')),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () async {
                      final payload = {
                        'party_type': partyType,
                        'name': nameCtrl.text.trim(),
                        'phone': phoneCtrl.text.trim(),
                        'email': emailCtrl.text.trim(),
                        'gstin': gstinCtrl.text.trim().toUpperCase(),
                        'billing_state_code': stateCtrl.text.trim().padLeft(2, '0'),
                        'billing_city': cityCtrl.text.trim(),
                        'billing_address': addrCtrl.text.trim(),
                      };
                      final res = await ErpMobileApiService.updateParty(pt['id'], payload);
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (res['status'] == 'success') {
                        _loadData();
                      } else if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res['message'] ?? 'Update failed')));
                      }
                    },
                    child: const Text('Save Party Changes'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
