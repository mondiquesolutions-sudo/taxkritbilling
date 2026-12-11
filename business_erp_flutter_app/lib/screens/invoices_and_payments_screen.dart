import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:printing/printing.dart';
import '../services/erp_api_service.dart';
import 'purchase_bill_scan_screen.dart';
import 'send_invoice_screen.dart';

class InvoicesAndPaymentsScreen extends StatefulWidget {
  const InvoicesAndPaymentsScreen({super.key});

  @override
  State<InvoicesAndPaymentsScreen> createState() => _InvoicesAndPaymentsScreenState();
}

class _InvoicesAndPaymentsScreenState extends State<InvoicesAndPaymentsScreen> {
  String _selectedDocType = 'sales_invoice';
  List<dynamic> _invoices = [];
  bool _loading = true;
  int? _filterBranchId;
  List<dynamic> _branches = [];

  final Map<String, String> _docTypes = const {
    'sales_invoice': 'Sales Invoice',
    'quotation': 'Quotation',
    'sales_return': 'Sales Return',
    'purchase_bill': 'Purchase Bill',
    'purchase_return': 'Purchase Return (Debit Note)',
    'purchase_order': 'Purchase Order',
  };

  @override
  void initState() {
    super.initState();
    _loadBranches();
    _loadInvoices();
  }

  Future<void> _loadBranches() async {
    List<dynamic> brList = List.from(ErpMobileApiService.allowedBranches);
    if (brList.isEmpty) {
      final res = await ErpMobileApiService.getBranchesAndUsers();
      if (res['status'] == 'success' && res['branches'] != null) {
        brList = res['branches'] as List<dynamic>;
      }
    }
    if (mounted) {
      setState(() => _branches = brList);
    }
  }

  Future<void> _loadInvoices() async {
    setState(() => _loading = true);
    try {
      final res = await ErpMobileApiService.getInvoices(_selectedDocType, branchId: _filterBranchId);
      setState(() {
        _invoices = res['invoices'] ?? [];
        if (res['branches'] != null && _branches.isEmpty) {
          _branches = res['branches'] as List<dynamic>;
        }
      });
    } catch (_) {} finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _handleDirectPdfAction(BuildContext context, Map<String, dynamic> inv) async {
    final invId = inv['id'];
    final docNum = inv['document_number'] ?? 'INV-$invId';
    final safeFileName = docNum.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_');

    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (bCtx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.picture_as_pdf_rounded, color: Color(0xFF4F46E5), size: 24),
                  const SizedBox(width: 10),
                  Text('Document PDF & Print: $docNum', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                ],
              ),
              const SizedBox(height: 16),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFF3E8FF),
                  child: Icon(Icons.visibility_rounded, color: Color(0xFF7E22CE)),
                ),
                title: const Text('View PDF Overview', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Interactive full-screen preview with zoom, pinch & page navigation', style: TextStyle(fontSize: 12)),
                onTap: () {
                  Navigator.pop(bCtx);
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => PdfOverviewScreen(
                        invoiceId: invId,
                        documentNumber: docNum,
                        documentType: inv['document_type'] ?? 'Invoice',
                      ),
                    ),
                  );
                },
              ),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFEEF2FF),
                  child: Icon(Icons.print, color: Color(0xFF4F46E5)),
                ),
                title: const Text('Direct Mobile Print', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Print directly via Android Spooler / Wi-Fi / Thermal / Bluetooth', style: TextStyle(fontSize: 12)),
                onTap: () async {
                  Navigator.pop(bCtx);
                  await _directPrintPdf(context, invId, safeFileName);
                },
              ),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFDCFCE7),
                  child: Icon(Icons.share, color: Color(0xFF15803D)),
                ),
                title: const Text('Share PDF File (WhatsApp / Apps)', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Send original PDF file directly to WhatsApp contact or email', style: TextStyle(fontSize: 12)),
                onTap: () async {
                  Navigator.pop(bCtx);
                  await _shareDirectPdf(context, invId, safeFileName);
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _directPrintPdf(BuildContext context, int invId, String fileName) async {
    try {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Rendering invoice PDF for direct printing...'), duration: Duration(seconds: 2)),
      );
      final token = ErpMobileApiService.bearerToken ?? '';
      final pdfUrl = '${ErpMobileApiService.baseUrl}/invoices/$invId/pdf?preview=1${token.isNotEmpty ? '&token=$token' : ''}';
      final res = await http.get(
        Uri.parse(pdfUrl),
        headers: {
          ...ErpMobileApiService.headers,
          'Accept': 'application/pdf',
        },
      ).timeout(const Duration(seconds: 30));
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty) {
        await Printing.layoutPdf(
          onLayout: (format) async => res.bodyBytes,
          name: '$fileName.pdf',
        );
      } else {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Failed to load PDF (${res.statusCode})'), backgroundColor: Colors.red),
          );
        }
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Direct Print Error: $e'), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _shareDirectPdf(BuildContext context, int invId, String fileName) async {
    try {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Preparing PDF file for sharing...'), duration: Duration(seconds: 2)),
      );
      final token = ErpMobileApiService.bearerToken ?? '';
      final pdfUrl = '${ErpMobileApiService.baseUrl}/invoices/$invId/pdf?preview=1${token.isNotEmpty ? '&token=$token' : ''}';
      final res = await http.get(
        Uri.parse(pdfUrl),
        headers: {
          ...ErpMobileApiService.headers,
          'Accept': 'application/pdf',
        },
      ).timeout(const Duration(seconds: 30));
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty) {
        await Printing.sharePdf(
          bytes: res.bodyBytes,
          filename: '$fileName.pdf',
        );
      } else {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Failed to load PDF (${res.statusCode})'), backgroundColor: Colors.red),
          );
        }
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Share PDF Error: $e'), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _showSwitchBankSheet(BuildContext context, Map<String, dynamic> inv) async {
    final invId = inv['id'];
    final docNum = inv['document_number'] ?? '';
    final currentBankId = inv['bank_account_id'];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (bCtx) => _SwitchBankBottomSheet(
        invId: invId,
        docNum: docNum,
        currentBankId: currentBankId != null ? int.tryParse('$currentBankId') : null,
        onSwitched: () {
          _loadInvoices();
        },
      ),
    );
  }

  void _showCreateModal() {
    _openCreateInvoiceModal(_selectedDocType);
  }

  void _openCreateInvoiceModal(String docType) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _CreateInvoiceSheet(
        docType: docType,
        docTitle: _docTypes[docType] ?? 'Document',
        onCreated: () {
          _loadInvoices();
        },
      ),
    );
  }

  void _showMultiGatewayPaymentSheet(Map<String, dynamic> invoice) {
    final amountCtrl = TextEditingController(text: '${invoice['balance_due']}');
    String selectedGateway = 'bhim_upi';

    final gateways = {
      'bhim_upi': 'BHIM UPI (Scan & Pay)',
      'razorpay': 'Razorpay PG (Cards, NetBanking)',
      'bank_transfer': 'NEFT / RTGS / IMPS Bank Transfer',
      'cash': 'Cash Counter',
    };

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
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Collect / Pay ${invoice['document_number']}',
                style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: amountCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(
                  labelText: 'Amount (₹)',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: selectedGateway,
                decoration: const InputDecoration(
                  labelText: 'Select Payment Gateway',
                  border: OutlineInputBorder(),
                ),
                items: gateways.entries
                    .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value, style: const TextStyle(fontSize: 13))))
                    .toList(),
                onChanged: (v) => setModalState(() => selectedGateway = v!),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: () async {
                    final amt = double.tryParse(amountCtrl.text) ?? 0;
                    await ErpMobileApiService.recordPayment({
                      'party_id': invoice['party_id'],
                      'invoice_id': invoice['id'],
                      'payment_type': _selectedDocType == 'purchase_bill' ? 'payment_made' : 'payment_received',
                      'amount': amt,
                      'payment_mode': selectedGateway,
                      'gateway_transaction_id': 'AND-${selectedGateway.toUpperCase()}-${DateTime.now().millisecondsSinceEpoch}',
                    });
                    if (!ctx.mounted) return;
                    Navigator.pop(ctx);
                    _loadInvoices();
                  },
                  icon: const Icon(Icons.bolt),
                  label: const Text('Process Gateway & Record Receipt'),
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
    final currentLabel = _docTypes[_selectedDocType] ?? 'Invoice';

    return Scaffold(
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: const Color(0xFF4F46E5),
        foregroundColor: Colors.white,
        onPressed: _showCreateModal,
        icon: const Icon(Icons.add),
        label: Text('Create $currentLabel', style: const TextStyle(fontWeight: FontWeight.bold)),
      ),
      body: Column(
        children: [
          // Horizontal document type selector
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            child: Row(
              children: _docTypes.entries.map((entry) {
                final isSelected = _selectedDocType == entry.key;
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(entry.value),
                    selected: isSelected,
                    selectedColor: const Color(0xFF4F46E5).withValues(alpha: 0.15),
                    labelStyle: TextStyle(
                      color: isSelected ? const Color(0xFF4F46E5) : Colors.black87,
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                    ),
                    onSelected: (_) {
                      setState(() => _selectedDocType = entry.key);
                      _loadInvoices();
                    },
                  ),
                );
              }).toList(),
            ),
          ),

          // Quick Action Banner
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            child: Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _showCreateModal,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF4F46E5),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                    icon: const Icon(Icons.add_circle_outline, size: 18),
                    label: Text('New $currentLabel', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  ),
                ),
                if (_selectedDocType == 'purchase_bill') ...[
                  const SizedBox(width: 8),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () async {
                        await Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const PurchaseBillScanScreen()),
                        );
                        _loadInvoices();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0284C7),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        padding: const EdgeInsets.symmetric(vertical: 10),
                      ),
                      icon: const Icon(Icons.camera_alt, size: 18),
                      label: const Text('AI Camera Scan', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                    ),
                  ),
                ],
              ],
            ),
          ),

          // Multi-GSTIN Branch Filter Bar
          if (_branches.isNotEmpty)
            Container(
              margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.storefront_rounded, size: 16, color: Color(0xFF4F46E5)),
                  const SizedBox(width: 6),
                  const Text('Filter GSTIN:', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: DropdownButton<int?>(
                      value: _filterBranchId,
                      isDense: true,
                      isExpanded: true,
                      underline: const SizedBox(),
                      items: [
                        const DropdownMenuItem<int?>(value: null, child: Text('All Branches & GSTINs', style: TextStyle(fontSize: 12))),
                        ..._branches.map((b) => DropdownMenuItem<int?>(
                          value: b['id'] as int?,
                          child: Text('${b['branch_name']} • ${b['gstin'] ?? 'N/A'}', style: const TextStyle(fontSize: 12)),
                        )),
                      ],
                      onChanged: (val) {
                        setState(() => _filterBranchId = val);
                        _loadInvoices();
                      },
                    ),
                  ),
                ],
              ),
            ),

          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _loadInvoices,
                    child: _invoices.isEmpty
                        ? Center(
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(Icons.receipt_long, size: 64, color: Colors.grey),
                                const SizedBox(height: 12),
                                Text(
                                  'No $currentLabel records found.',
                                  style: const TextStyle(fontSize: 15, color: Colors.black54),
                                ),
                                const SizedBox(height: 12),
                                ElevatedButton.icon(
                                  onPressed: _showCreateModal,
                                  icon: const Icon(Icons.add),
                                  label: Text('Create First $currentLabel'),
                                ),
                              ],
                            ),
                          )
                        : ListView.builder(
                            padding: const EdgeInsets.all(12),
                            itemCount: _invoices.length,
                            itemBuilder: (ctx, i) {
                              final inv = _invoices[i];
                              final party = inv['party'] ?? {};
                              final isInterState = inv['is_inter_state'] == true;
                              final balanceDue = double.tryParse('${inv['balance_due']}') ?? 0.0;

                              return Card(
                                margin: const EdgeInsets.only(bottom: 12),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            inv['document_number'] ?? '',
                                            style: const TextStyle(
                                              fontFamily: 'monospace',
                                              fontWeight: FontWeight.bold,
                                              fontSize: 15,
                                              color: Color(0xFF4F46E5),
                                            ),
                                          ),
                                          Chip(
                                            label: Text(
                                              (inv['payment_status'] ?? '').toString().toUpperCase(),
                                              style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold),
                                            ),
                                          ),
                                        ],
                                      ),
                                      Text(
                                        '${party['name'] ?? 'Party'} (GSTIN: ${party['gstin'] ?? 'Unregistered'})',
                                        style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'POS: ${inv['place_of_supply_state_code'] ?? '27'} • ${isInterState ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)'}',
                                        style: const TextStyle(fontSize: 11, color: Colors.black54),
                                      ),
                                      const Divider(height: 16),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text('Taxable: ₹${inv['taxable_amount']}', style: const TextStyle(fontSize: 12)),
                                          Text('GST: ₹${inv['total_tax_amount']}', style: const TextStyle(fontSize: 12)),
                                          Text(
                                            'Total: ₹${inv['grand_total']}',
                                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 8),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            'Balance: ₹${inv['balance_due']}',
                                            style: TextStyle(
                                              fontSize: 12,
                                              fontWeight: FontWeight.bold,
                                              color: balanceDue > 0 ? Colors.red.shade700 : Colors.green.shade700,
                                            ),
                                          ),
                                          Row(
                                            children: [
                                              IconButton(
                                                icon: const Icon(Icons.account_balance_outlined, color: Color(0xFF0D9488), size: 20),
                                                tooltip: 'Switch Bank Account on Invoice',
                                                onPressed: () => _showSwitchBankSheet(context, inv),
                                              ),
                                              IconButton(
                                                icon: const Icon(Icons.print_rounded, color: Color(0xFF4F46E5), size: 21),
                                                tooltip: 'Direct Mobile Print / PDF',
onPressed: () => _handleDirectPdfAction(context, inv),
                                              ),
                                              IconButton(
                                                icon: const Icon(Icons.share, color: Color(0xFF15803D), size: 20),
                                                tooltip: 'Send via WhatsApp / Email',
                                                onPressed: () {
                                                  Navigator.push(
                                                    context,
                                                    MaterialPageRoute(
                                                      builder: (_) => SendInvoiceScreen(
                                                        invoiceId: inv['id'] ?? 0,
                                                        invoiceNumber: inv['document_number'] ?? '',
                                                        partyName: party['name'] ?? '',
                                                        partyPhone: party['phone'] ?? '',
                                                        partyEmail: party['email'] ?? '',
                                                        grandTotal: double.tryParse('${inv['grand_total']}') ?? 0.0,
                                                      ),
                                                    ),
                                                  );
                                                },
                                              ),
                                              if (balanceDue > 0)
                                                FilledButton.tonalIcon(
                                                  onPressed: () => _showMultiGatewayPaymentSheet(inv),
                                                  icon: const Icon(Icons.payment, size: 16),
                                                  label: const Text('Pay', style: TextStyle(fontSize: 12)),
                                                ),
                                            ],
                                          ),
                                        ],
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
}

// ---------------------------------------------------------------------------
// Bottom Sheet for Creating Any Document (Sales Bill, Quotation, Return, etc.)
// ---------------------------------------------------------------------------
class _CreateInvoiceSheet extends StatefulWidget {
  final String docType;
  final String docTitle;
  final VoidCallback onCreated;

  const _CreateInvoiceSheet({
    required this.docType,
    required this.docTitle,
    required this.onCreated,
  });

  @override
  State<_CreateInvoiceSheet> createState() => _CreateInvoiceSheetState();
}

class _CreateInvoiceSheetState extends State<_CreateInvoiceSheet> {
  final TextEditingController _partyCtrl = TextEditingController();
  final TextEditingController _phoneCtrl = TextEditingController();
  final TextEditingController _gstinCtrl = TextEditingController();
  final TextEditingController _dateCtrl = TextEditingController();
  final TextEditingController _posCtrl = TextEditingController(text: '27');
  final TextEditingController _notesCtrl = TextEditingController();

  final List<Map<String, dynamic>> _lineItems = [
    {
      'nameCtrl': TextEditingController(text: 'Standard Goods / Service'),
      'qtyCtrl': TextEditingController(text: '1'),
      'rateCtrl': TextEditingController(text: '500'),
      'gstRate': 18.0,
    }
  ];

  bool _isSaving = false;
  String? _errorMessage;
  int? _selectedBankId;
  List<dynamic> _availableBanks = [];
  int? _selectedBranchId;
  List<dynamic> _availableBranches = [];

  @override
  void initState() {
    super.initState();
    _dateCtrl.text = DateTime.now().toIso8601String().substring(0, 10);
    final isPurchase = widget.docType.contains('purchase');
    _partyCtrl.text = isPurchase ? 'General Supplier / Cash' : 'Walk-in Customer / Cash';
    _loadBanks();
    _loadBranches();
  }

  Future<void> _loadBranches() async {
    List<dynamic> brList = List.from(ErpMobileApiService.allowedBranches);
    if (brList.isEmpty) {
      final res = await ErpMobileApiService.getBranchesAndUsers();
      if (res['status'] == 'success' && res['branches'] != null) {
        brList = res['branches'] as List<dynamic>;
      }
    }
    if (mounted) {
      setState(() {
        _availableBranches = brList;
        _selectedBranchId = ErpMobileApiService.activeBranch?['id'] as int?;
      });
    }
  }

  Future<void> _loadBanks() async {
    final res = await ErpMobileApiService.getBankAccounts();
    if (res['status'] == 'success' && mounted) {
      setState(() {
        _availableBanks = res['bank_accounts'] ?? [];
        for (var b in _availableBanks) {
          if (b['is_default'] == true) {
            _selectedBankId = b['id'] as int?;
            break;
          }
        }
      });
    }
  }

  void _addItem() {
    setState(() {
      _lineItems.add({
        'nameCtrl': TextEditingController(text: 'Item ${_lineItems.length + 1}'),
        'qtyCtrl': TextEditingController(text: '1'),
        'rateCtrl': TextEditingController(text: '250'),
        'gstRate': 18.0,
      });
    });
  }

  void _removeItem(int index) {
    if (_lineItems.length > 1) {
      setState(() {
        _lineItems.removeAt(index);
      });
    }
  }

  double get _subtotal {
    double sum = 0;
    for (var item in _lineItems) {
      final qty = double.tryParse(item['qtyCtrl'].text) ?? 1;
      final rate = double.tryParse(item['rateCtrl'].text) ?? 0;
      sum += (qty * rate);
    }
    return sum;
  }

  double get _totalGst {
    double sum = 0;
    for (var item in _lineItems) {
      final qty = double.tryParse(item['qtyCtrl'].text) ?? 1;
      final rate = double.tryParse(item['rateCtrl'].text) ?? 0;
      final gst = (item['gstRate'] as double? ?? 18.0) / 100.0;
      sum += (qty * rate * gst);
    }
    return sum;
  }

  double get _grandTotal => _subtotal + _totalGst;

  Future<void> _submitInvoice() async {
    final partyName = _partyCtrl.text.trim();
    if (partyName.isEmpty) {
      setState(() => _errorMessage = 'Please enter customer / vendor name');
      return;
    }

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      final itemsPayload = _lineItems.map((item) {
        final qty = double.tryParse(item['qtyCtrl'].text) ?? 1;
        final rate = double.tryParse(item['rateCtrl'].text) ?? 0;
        final gst = item['gstRate'] as double? ?? 18.0;
        return {
          'name': item['nameCtrl'].text.trim(),
          'description': item['nameCtrl'].text.trim(),
          'quantity': qty,
          'unit_price': rate,
          'gst_rate': gst,
        };
      }).toList();

      final payload = {
        'document_type': widget.docType,
        'party_name': partyName,
        'vendor_name': partyName,
        'customer_name': partyName,
        'phone': _phoneCtrl.text.trim().isNotEmpty ? _phoneCtrl.text.trim() : '9999999999',
        'gstin': _gstinCtrl.text.trim(),
        'document_date': _dateCtrl.text.trim(),
        'place_of_supply_state_code': _posCtrl.text.trim().isNotEmpty ? _posCtrl.text.trim() : '27',
        'notes': _notesCtrl.text.trim(),
        if (_selectedBranchId != null) 'branch_id': _selectedBranchId,
        if (_selectedBankId != null) 'bank_account_id': _selectedBankId,
        'items': itemsPayload,
        'line_items': itemsPayload,
        'grand_total': _grandTotal,
      };

      final res = await ErpMobileApiService.createInvoice(payload);

      if (res['status'] == 'success' || res['invoice'] != null) {
        widget.onCreated();
        if (mounted) {
          Navigator.pop(context);
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              backgroundColor: const Color(0xFF059669),
              content: Text('${widget.docTitle} created successfully!'),
            ),
          );
        }
      } else {
        setState(() => _errorMessage = res['message'] ?? 'Failed to create document');
      }
    } catch (e) {
      setState(() => _errorMessage = 'Error: $e');
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isPurchase = widget.docType.contains('purchase');

    return Container(
      height: MediaQuery.of(context).size.height * 0.90,
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Column(
        children: [
          // Drag handle & title bar
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            decoration: const BoxDecoration(
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: [
                const Icon(Icons.receipt_long, color: Color(0xFF4F46E5)),
                const SizedBox(width: 8),
                Text(
                  'Create ${widget.docTitle}',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                const Spacer(),
                IconButton(
                  icon: const Icon(Icons.close),
                  onPressed: () => Navigator.pop(context),
                ),
              ],
            ),
          ),

          // Scrollable Form Body
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (_errorMessage != null)
                    Container(
                      padding: const EdgeInsets.all(10),
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.red.shade200),
                      ),
                      child: Text(_errorMessage!, style: TextStyle(color: Colors.red.shade800, fontSize: 13)),
                    ),

                  // Section 1: Party Details
                  Text(
                    isPurchase ? 'Supplier / Vendor' : 'Customer / Client',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: _partyCtrl,
                    decoration: InputDecoration(
                      labelText: isPurchase ? 'Vendor Name *' : 'Customer Name *',
                      prefixIcon: const Icon(Icons.person, size: 20),
                      border: const OutlineInputBorder(),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _phoneCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(
                            labelText: 'Phone Number',
                            prefixIcon: Icon(Icons.phone, size: 20),
                            border: OutlineInputBorder(),
                            contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: _gstinCtrl,
                          decoration: const InputDecoration(
                            labelText: 'GSTIN (Optional)',
                            prefixIcon: Icon(Icons.fingerprint, size: 20),
                            border: OutlineInputBorder(),
                            contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                    ],
                  ),

                  // Multi-GSTIN Branch Selector
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int?>(
                    value: _selectedBranchId,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: isPurchase ? 'Receiving Business Branch & GSTIN' : 'Issuing Business Branch & GSTIN',
                      prefixIcon: const Icon(Icons.storefront_rounded, color: Color(0xFF4F46E5), size: 20),
                      border: const OutlineInputBorder(),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                    items: [
                      DropdownMenuItem<int?>(
                        value: null,
                        child: Text(
                          'Primary HO • GSTIN: ${ErpMobileApiService.currentBusiness?['gstin'] ?? 'Unregistered'} (${ErpMobileApiService.currentBusiness?['state_name'] ?? 'HO'})',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      ..._availableBranches.map((br) => DropdownMenuItem<int?>(
                        value: br['id'] as int?,
                        child: Text(
                          '${br['branch_name']} • GSTIN: ${br['gstin'] ?? 'N/A'} (${br['state_name'] ?? br['state_code'] ?? ''})',
                          style: const TextStyle(fontSize: 12),
                          overflow: TextOverflow.ellipsis,
                        ),
                      )),
                    ],
                    onChanged: (val) {
                      setState(() {
                        _selectedBranchId = val;
                        if (val != null) {
                          final br = _availableBranches.firstWhere((b) => b['id'] == val, orElse: () => null);
                          if (br != null && br['state_code'] != null && _posCtrl.text.isEmpty) {
                            _posCtrl.text = br['state_code'].toString();
                          }
                        }
                      });
                    },
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _dateCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Invoice Date',
                            prefixIcon: Icon(Icons.calendar_today, size: 20),
                            border: OutlineInputBorder(),
                            contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: _posCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(
                            labelText: 'POS State (e.g. 27)',
                            prefixIcon: Icon(Icons.place, size: 20),
                            border: OutlineInputBorder(),
                            contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                    ],
                  ),

                  if (_availableBanks.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    DropdownButtonFormField<int?>(
                      initialValue: _selectedBankId,
                      isExpanded: true,
                      decoration: const InputDecoration(
                        labelText: 'Bank Account on Invoice',
                        prefixIcon: Icon(Icons.account_balance, color: Color(0xFF059669), size: 20),
                        border: OutlineInputBorder(),
                        contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      ),
                      items: [
                        const DropdownMenuItem<int?>(
                          value: null,
                          child: Text('Default Business Bank', style: TextStyle(fontSize: 12)),
                        ),
                        ..._availableBanks.map((b) => DropdownMenuItem<int?>(
                          value: b['id'] as int?,
                          child: Text(
                            '${b['bank_name']} - ${b['account_number']}${b['is_default'] == true ? ' [Default]' : ''}',
                            style: const TextStyle(fontSize: 12),
                            overflow: TextOverflow.ellipsis,
                          ),
                        )),
                      ],
                      onChanged: (val) => setState(() => _selectedBankId = val),
                    ),
                  ],

                  const SizedBox(height: 16),
                  // Section 2: Line Items
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Items & Supplies',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                      ),
                      TextButton.icon(
                        onPressed: _addItem,
                        icon: const Icon(Icons.add, size: 16),
                        label: const Text('Add Item', style: TextStyle(fontSize: 12)),
                      ),
                    ],
                  ),

                  // Multi-GSTIN Branch Selector
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int?>(
                    value: _selectedBranchId,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: isPurchase ? 'Receiving Business Branch & GSTIN' : 'Issuing Business Branch & GSTIN',
                      prefixIcon: const Icon(Icons.storefront_rounded, color: Color(0xFF4F46E5), size: 20),
                      border: const OutlineInputBorder(),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                    items: [
                      DropdownMenuItem<int?>(
                        value: null,
                        child: Text(
                          'Primary HO • GSTIN: ${ErpMobileApiService.currentBusiness?['gstin'] ?? 'Unregistered'} (${ErpMobileApiService.currentBusiness?['state_name'] ?? 'HO'})',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      ..._availableBranches.map((br) => DropdownMenuItem<int?>(
                        value: br['id'] as int?,
                        child: Text(
                          '${br['branch_name']} • GSTIN: ${br['gstin'] ?? 'N/A'} (${br['state_name'] ?? br['state_code'] ?? ''})',
                          style: const TextStyle(fontSize: 12),
                          overflow: TextOverflow.ellipsis,
                        ),
                      )),
                    ],
                    onChanged: (val) {
                      setState(() {
                        _selectedBranchId = val;
                        if (val != null) {
                          final br = _availableBranches.firstWhere((b) => b['id'] == val, orElse: () => null);
                          if (br != null && br['state_code'] != null && _posCtrl.text.isEmpty) {
                            _posCtrl.text = br['state_code'].toString();
                          }
                        }
                      });
                    },
                  ),

                  ..._lineItems.asMap().entries.map((entry) {
                    final idx = entry.key;
                    final item = entry.value;

                    return Container(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text('Item #${idx + 1}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                              const Spacer(),
                              if (_lineItems.length > 1)
                                IconButton(
                                  icon: const Icon(Icons.delete_outline, color: Colors.redAccent, size: 18),
                                  onPressed: () => _removeItem(idx),
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          TextField(
                            controller: item['nameCtrl'],
                            decoration: const InputDecoration(
                              labelText: 'Item Name / Description',
                              border: OutlineInputBorder(),
                              contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              Expanded(
                                flex: 2,
                                child: TextField(
                                  controller: item['qtyCtrl'],
                                  keyboardType: TextInputType.number,
                                  onChanged: (_) => setState(() {}),
                                  decoration: const InputDecoration(
                                    labelText: 'Qty',
                                    border: OutlineInputBorder(),
                                    contentPadding: EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                flex: 3,
                                child: TextField(
                                  controller: item['rateCtrl'],
                                  keyboardType: TextInputType.number,
                                  onChanged: (_) => setState(() {}),
                                  decoration: const InputDecoration(
                                    labelText: 'Rate (₹)',
                                    border: OutlineInputBorder(),
                                    contentPadding: EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                flex: 3,
                                child: DropdownButtonFormField<double>(
                                  initialValue: item['gstRate'],
                                  decoration: const InputDecoration(
                                    labelText: 'GST %',
                                    border: OutlineInputBorder(),
                                    contentPadding: EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                                  ),
                                  items: const [
                                    DropdownMenuItem(value: 0.0, child: Text('0%')),
                                    DropdownMenuItem(value: 5.0, child: Text('5%')),
                                    DropdownMenuItem(value: 12.0, child: Text('12%')),
                                    DropdownMenuItem(value: 18.0, child: Text('18%')),
                                    DropdownMenuItem(value: 28.0, child: Text('28%')),
                                  ],
                                  onChanged: (val) {
                                    setState(() {
                                      item['gstRate'] = val ?? 18.0;
                                    });
                                  },
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    );
                  }),

                  const SizedBox(height: 12),
                  // Bill Summary Card
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEEF2FF),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFC7D2FE)),
                    ),
                    child: Column(
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Taxable Amount:', style: TextStyle(fontSize: 12)),
                            Text('₹${_subtotal.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Total GST Tax:', style: TextStyle(fontSize: 12)),
                            Text('₹${_totalGst.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                          ],
                        ),
                        const Divider(height: 12),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Grand Total:', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                            Text(
                              '₹${_grandTotal.toStringAsFixed(2)}',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 20),
                ],
              ),
            ),
          ),

          // Bottom Action Button
          Padding(
            padding: EdgeInsets.only(
              left: 16,
              right: 16,
              top: 8,
              bottom: MediaQuery.of(context).viewInsets.bottom + 16,
            ),
            child: SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF4F46E5),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                onPressed: _isSaving ? null : _submitInvoice,
                icon: _isSaving
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                      )
                    : const Icon(Icons.check_circle),
                label: Text(
                  _isSaving ? 'Creating...' : 'Generate ${widget.docTitle} (₹${_grandTotal.toStringAsFixed(0)})',
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Bottom Sheet to Switch Bank Account on an Existing Invoice
// ---------------------------------------------------------------------------
class _SwitchBankBottomSheet extends StatefulWidget {
  final int invId;
  final String docNum;
  final int? currentBankId;
  final VoidCallback onSwitched;

  const _SwitchBankBottomSheet({
    required this.invId,
    required this.docNum,
    required this.currentBankId,
    required this.onSwitched,
  });

  @override
  State<_SwitchBankBottomSheet> createState() => _SwitchBankBottomSheetState();
}

class _SwitchBankBottomSheetState extends State<_SwitchBankBottomSheet> {
  bool _loading = true;
  bool _saving = false;
  List<dynamic> _banks = [];
  int? _selectedId;

  @override
  void initState() {
    super.initState();
    _selectedId = widget.currentBankId;
    _fetchBanks();
  }

  Future<void> _fetchBanks() async {
    final res = await ErpMobileApiService.getBankAccounts();
    if (mounted) {
      setState(() {
        _loading = false;
        if (res['status'] == 'success') {
          _banks = res['bank_accounts'] ?? [];
        }
      });
    }
  }

  Future<void> _doSwitch() async {
    setState(() => _saving = true);
    final res = await ErpMobileApiService.switchInvoiceBank(widget.invId, _selectedId);
    if (!mounted) return;
    setState(() => _saving = false);

    if (res['status'] == 'success') {
      widget.onSwitched();
      Navigator.pop(context);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: const Color(0xFF059669),
          content: Text('Bank account on invoice ${widget.docNum} switched successfully!'),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: Colors.red,
          content: Text(res['message'] ?? 'Failed to switch bank account'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.account_balance, color: Color(0xFF0D9488)),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Switch Bank: ${widget.docNum}',
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close),
                  onPressed: () => Navigator.pop(context),
                ),
              ],
            ),
            const SizedBox(height: 6),
            const Text(
              'Select which bank account and UPI QR code to print on this invoice PDF:',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
            const SizedBox(height: 14),
            if (_loading)
              const Center(child: Padding(padding: EdgeInsets.all(24), child: CircularProgressIndicator()))
            else ...[
              RadioListTile<int?>(
                value: null,
                groupValue: _selectedId,
                title: const Text('Default Business Primary Bank', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                subtitle: const Text('Use the default bank account set in Business Profile', style: TextStyle(fontSize: 11)),
                onChanged: (v) => setState(() => _selectedId = v),
              ),
              const Divider(height: 1),
              ..._banks.map((b) {
                final bId = b['id'] as int;
                final isDefault = b['is_default'] == true;
                return RadioListTile<int?>(
                  value: bId,
                  groupValue: _selectedId,
                  title: Row(
                    children: [
                      Text(b['bank_name'] ?? 'Bank', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                      if (isDefault) ...[
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(color: Colors.green.shade100, borderRadius: BorderRadius.circular(4)),
                          child: const Text('Default', style: TextStyle(fontSize: 10, color: Colors.green, fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ],
                  ),
                  subtitle: Text(
                    'A/C: ${b['account_number']} • IFSC: ${b['ifsc_code']}${b['upi_id'] != null && b['upi_id'] != '' ? ' • UPI: ${b['upi_id']}' : ''}',
                    style: const TextStyle(fontSize: 11),
                  ),
                  onChanged: (v) => setState(() => _selectedId = v),
                );
              }),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                height: 46,
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF0D9488),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _saving ? null : _doSwitch,
                  icon: _saving
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                      : const Icon(Icons.check),
                  label: Text(_saving ? 'Switching...' : 'Switch Bank on Invoice', style: const TextStyle(fontWeight: FontWeight.bold)),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Full-Screen PDF Overview & Interactive Document Viewer Screen
// ---------------------------------------------------------------------------
class PdfOverviewScreen extends StatelessWidget {
  final int invoiceId;
  final String documentNumber;
  final String documentType;

  const PdfOverviewScreen({
    super.key,
    required this.invoiceId,
    required this.documentNumber,
    required this.documentType,
  });

  @override
  Widget build(BuildContext context) {
    final token = ErpMobileApiService.bearerToken ?? '';
    final pdfUrl = '${ErpMobileApiService.baseUrl}/invoices/$invoiceId/pdf?preview=1${token.isNotEmpty ? '&token=$token' : ''}';
    final safeFileName = documentNumber.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_');

    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'PDF Overview • $documentNumber',
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
            ),
            Text(
              documentType.replaceAll('_', ' ').toUpperCase(),
              style: const TextStyle(fontSize: 10, color: Colors.white70),
            ),
          ],
        ),
      ),
      body: PdfPreview(
        build: (format) async {
          final res = await http.get(
            Uri.parse(pdfUrl),
            headers: {
              ...ErpMobileApiService.headers,
              'Accept': 'application/pdf',
            },
          ).timeout(const Duration(seconds: 30));
          if (res.statusCode == 200 && res.bodyBytes.isNotEmpty) {
            return res.bodyBytes;
          }
          throw Exception('Failed to load invoice PDF: HTTP ${res.statusCode}');
        },
        pdfFileName: '$safeFileName.pdf',
        canChangeOrientation: false,
        canChangePageFormat: false,
        canDebug: false,
        allowPrinting: true,
        allowSharing: true,
        loadingWidget: const Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircularProgressIndicator(color: Color(0xFF4F46E5)),
              SizedBox(height: 14),
              Text('Generating PDF preview...', style: TextStyle(color: Colors.black54, fontSize: 13)),
            ],
          ),
        ),
        onError: (context, error) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.error_outline_rounded, color: Colors.red, size: 48),
                const SizedBox(height: 12),
                Text('Could not load PDF overview:\n$error', textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
