import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../services/erp_api_service.dart';

class PurchaseBillScanScreen extends StatefulWidget {
  const PurchaseBillScanScreen({super.key});

  @override
  State<PurchaseBillScanScreen> createState() => _PurchaseBillScanScreenState();
}

class _PurchaseBillScanScreenState extends State<PurchaseBillScanScreen> {
  File? _selectedImage;
  bool _scanning = false;
  String? _errorMessage;
  Map<String, dynamic>? _scanResult;

  final ImagePicker _picker = ImagePicker();

  Future<void> _pickImage(ImageSource source) async {
    try {
      final XFile? picked = await _picker.pickImage(
        source: source,
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1920,
      );
      if (picked != null) {
        setState(() {
          _selectedImage = File(picked.path);
          _scanResult = null;
          _errorMessage = null;
        });
        await _scanBill();
      }
    } catch (e) {
      setState(() => _errorMessage = 'Could not pick image: $e');
    }
  }

  Future<void> _scanBill() async {
    if (_selectedImage == null) return;
    setState(() {
      _scanning = true;
      _errorMessage = null;
      _scanResult = null;
    });
    try {
      final result = await ErpMobileApiService.aiBillScan(_selectedImage!);
      if (result['status'] == 'success' || result['data'] != null) {
        setState(() => _scanResult = result['data'] ?? result);
      } else {
        setState(() => _errorMessage = result['message'] ?? 'AI scan failed. Please try again.');
      }
    } catch (e) {
      setState(() => _errorMessage = 'Network error during scan: $e');
    } finally {
      if (mounted) setState(() => _scanning = false);
    }
  }

  void _showPickerSheet() {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Select Bill Image',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 16),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFF4F46E5),
                  child: Icon(Icons.camera_alt, color: Colors.white),
                ),
                title: const Text('Take Photo with Camera'),
                subtitle: const Text('Use your camera to capture bill'),
                onTap: () {
                  Navigator.pop(context);
                  _pickImage(ImageSource.camera);
                },
              ),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFF059669),
                  child: Icon(Icons.photo_library, color: Colors.white),
                ),
                title: const Text('Choose from Gallery'),
                subtitle: const Text('Pick an existing bill photo'),
                onTap: () {
                  Navigator.pop(context);
                  _pickImage(ImageSource.gallery);
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _navigateToCreatePurchaseBill() {
    if (_scanResult == null) return;
    // Navigate with pre-filled data via arguments
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => _CreatePurchaseBillFromScanScreen(scanData: _scanResult!),
      ),
    );
  }

  Widget _buildScanResultCard() {
    final data = _scanResult!;
    final lineItems = data['line_items'] as List<dynamic>? ?? [];

    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.check_circle, color: Color(0xFF059669), size: 20),
                const SizedBox(width: 8),
                const Text(
                  'AI Scan Result',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF059669)),
                ),
                const Spacer(),
                Chip(
                  label: const Text('AI Extracted', style: TextStyle(fontSize: 10)),
                  backgroundColor: const Color(0xFFEEF2FF),
                  labelStyle: const TextStyle(color: Color(0xFF4F46E5)),
                ),
              ],
            ),
            const Divider(height: 20),
            _resultRow(Icons.store, 'Vendor Name', data['vendor_name']),
            _resultRow(Icons.fingerprint, 'GSTIN', data['vendor_gstin']),
            _resultRow(Icons.receipt, 'Invoice Number', data['invoice_number']),
            _resultRow(Icons.calendar_today, 'Invoice Date', data['invoice_date']),
            _resultRow(Icons.currency_rupee, 'Taxable Amount', data['taxable_amount'] != null ? '₹${data['taxable_amount']}' : null),
            _resultRow(Icons.percent, 'GST Amount', data['gst_amount'] != null ? '₹${data['gst_amount']}' : null),
            _resultRow(Icons.payments, 'Grand Total', data['grand_total'] != null ? '₹${data['grand_total']}' : null,
                highlighted: true),
            if (lineItems.isNotEmpty) ...[
              const SizedBox(height: 12),
              const Text(
                'Line Items',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
              const SizedBox(height: 6),
              ...lineItems.map((item) => Container(
                    margin: const EdgeInsets.only(bottom: 6),
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            item['description'] ?? item['name'] ?? 'Item',
                            style: const TextStyle(fontSize: 12),
                          ),
                        ),
                        Text(
                          'Qty: ${item['qty'] ?? item['quantity'] ?? 1}  ₹${item['amount'] ?? item['total'] ?? ''}',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  )),
            ],
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton.icon(
                onPressed: _navigateToCreatePurchaseBill,
                icon: const Icon(Icons.add_shopping_cart),
                label: const Text('Create Purchase Bill with This Data'),
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _resultRow(IconData icon, String label, dynamic value, {bool highlighted = false}) {
    if (value == null || value.toString().isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Icon(icon, size: 15, color: const Color(0xFF64748B)),
          const SizedBox(width: 8),
          Text('$label: ', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          Expanded(
            child: Text(
              '$value',
              style: TextStyle(
                fontSize: highlighted ? 14 : 12,
                fontWeight: highlighted ? FontWeight.bold : FontWeight.w500,
                color: highlighted ? const Color(0xFF4F46E5) : const Color(0xFF0F172A),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('AI Scan Purchase Bill'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
        actions: [
          if (_selectedImage != null && !_scanning)
            IconButton(
              icon: const Icon(Icons.refresh),
              tooltip: 'Re-scan',
              onPressed: _scanBill,
            ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Info banner
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFEEF2FF),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFF818CF8)),
              ),
              child: const Row(
                children: [
                  Icon(Icons.auto_awesome, color: Color(0xFF4F46E5), size: 20),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'AI-powered OCR extracts vendor name, GSTIN, invoice number, date, amounts and line items automatically.',
                      style: TextStyle(fontSize: 12, color: Color(0xFF3730A3)),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Image preview / placeholder
            GestureDetector(
              onTap: _showPickerSheet,
              child: Container(
                width: double.infinity,
                height: 200,
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: _selectedImage != null ? const Color(0xFF4F46E5) : Colors.grey.shade300,
                    width: 2,
                    style: _selectedImage == null ? BorderStyle.solid : BorderStyle.solid,
                  ),
                ),
                child: _selectedImage != null
                    ? ClipRRect(
                        borderRadius: BorderRadius.circular(14),
                        child: Image.file(_selectedImage!, fit: BoxFit.cover),
                      )
                    : const Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.document_scanner, size: 48, color: Color(0xFF94A3B8)),
                          SizedBox(height: 10),
                          Text(
                            'Tap to capture or select bill image',
                            style: TextStyle(color: Color(0xFF64748B), fontSize: 13),
                          ),
                        ],
                      ),
              ),
            ),
            const SizedBox(height: 16),

            // Buttons row
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _pickImage(ImageSource.camera),
                    icon: const Icon(Icons.camera_alt),
                    label: const Text('Camera'),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _pickImage(ImageSource.gallery),
                    icon: const Icon(Icons.photo_library),
                    label: const Text('Gallery'),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // Scanning indicator
            if (_scanning)
              const Center(
                child: Column(
                  children: [
                    CircularProgressIndicator(),
                    SizedBox(height: 12),
                    Text(
                      'AI scanning bill... please wait',
                      style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),

            // Error
            if (_errorMessage != null)
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.red.shade200),
                ),
                child: Row(
                  children: [
                    Icon(Icons.error_outline, color: Colors.red.shade700, size: 20),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        _errorMessage!,
                        style: TextStyle(color: Colors.red.shade800, fontSize: 13),
                      ),
                    ),
                  ],
                ),
              ),

            // Result card
            if (_scanResult != null) _buildScanResultCard(),
          ],
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Minimal Create Purchase Bill form pre-filled from scan
// ---------------------------------------------------------------------------
class _CreatePurchaseBillFromScanScreen extends StatefulWidget {
  final Map<String, dynamic> scanData;
  const _CreatePurchaseBillFromScanScreen({required this.scanData});

  @override
  State<_CreatePurchaseBillFromScanScreen> createState() =>
      _CreatePurchaseBillFromScanScreenState();
}

class _CreatePurchaseBillFromScanScreenState
    extends State<_CreatePurchaseBillFromScanScreen> {
  late final TextEditingController _vendorCtrl;
  late final TextEditingController _gstinCtrl;
  late final TextEditingController _invNoCtrl;
  late final TextEditingController _invDateCtrl;
  late final TextEditingController _totalCtrl;
  bool _saving = false;
  String? _error;
  String? _success;

  @override
  void initState() {
    super.initState();
    final d = widget.scanData;
    _vendorCtrl = TextEditingController(text: d['vendor_name'] ?? '');
    _gstinCtrl = TextEditingController(text: d['vendor_gstin'] ?? '');
    _invNoCtrl = TextEditingController(text: d['invoice_number'] ?? '');
    _invDateCtrl = TextEditingController(text: d['invoice_date'] ?? '');
    _totalCtrl = TextEditingController(text: '${d['grand_total'] ?? ''}');
  }

  Future<void> _save() async {
    setState(() { _saving = true; _error = null; _success = null; });
    try {
      final dDate = _invDateCtrl.text.trim().isNotEmpty
          ? _invDateCtrl.text.trim()
          : DateTime.now().toIso8601String().substring(0, 10);
      final payload = {
        'document_type': 'purchase_bill',
        'vendor_name': _vendorCtrl.text.trim(),
        'party_name': _vendorCtrl.text.trim(),
        'vendor_gstin': _gstinCtrl.text.trim(),
        'document_number': _invNoCtrl.text.trim(),
        'vendor_invoice_number': _invNoCtrl.text.trim(),
        'document_date': dDate,
        'invoice_date': dDate,
        'grand_total': double.tryParse(_totalCtrl.text) ?? 0,
        'line_items': widget.scanData['line_items'] ?? widget.scanData['items'] ?? [],
        'source': 'ai_scan',
      };
      final res = await ErpMobileApiService.createInvoice(payload);
      if (res['status'] == 'success' || res['invoice'] != null) {
        setState(() => _success = 'Purchase bill created successfully!');
        await Future.delayed(const Duration(seconds: 2));
        if (mounted) Navigator.pop(context);
      } else {
        setState(() => _error = res['message'] ?? 'Failed to create purchase bill.');
      }
    } catch (e) {
      setState(() => _error = 'Error: $e');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Create Purchase Bill'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            if (_success != null)
              Container(
                padding: const EdgeInsets.all(12),
                margin: const EdgeInsets.only(bottom: 12),
                decoration: BoxDecoration(
                  color: Colors.green.shade50,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(_success!, style: TextStyle(color: Colors.green.shade800)),
              ),
            if (_error != null)
              Container(
                padding: const EdgeInsets.all(12),
                margin: const EdgeInsets.only(bottom: 12),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(_error!, style: TextStyle(color: Colors.red.shade800)),
              ),
            _field(_vendorCtrl, 'Vendor Name', Icons.store),
            const SizedBox(height: 10),
            _field(_gstinCtrl, 'Vendor GSTIN', Icons.fingerprint),
            const SizedBox(height: 10),
            _field(_invNoCtrl, 'Vendor Invoice Number', Icons.receipt),
            const SizedBox(height: 10),
            _field(_invDateCtrl, 'Invoice Date', Icons.calendar_today),
            const SizedBox(height: 10),
            _field(_totalCtrl, 'Grand Total (₹)', Icons.currency_rupee,
                type: TextInputType.number),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 50,
              child: FilledButton.icon(
                onPressed: _saving ? null : _save,
                icon: _saving
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Icon(Icons.save),
                label: Text(_saving ? 'Saving...' : 'Save Purchase Bill'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController ctrl,
    String label,
    IconData icon, {
    TextInputType type = TextInputType.text,
  }) {
    return TextField(
      controller: ctrl,
      keyboardType: type,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon),
        border: const OutlineInputBorder(),
      ),
    );
  }
}
