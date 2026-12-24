import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:printing/printing.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/erp_api_service.dart';
import 'purchase_bill_scan_screen.dart';
import 'send_invoice_screen.dart';

bool _isPdfBytes(List<int> bytes) {
  return bytes.length >= 4 && bytes[0] == 0x25 && bytes[1] == 0x50 && bytes[2] == 0x44 && bytes[3] == 0x46;
}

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
  final TextEditingController _searchCtrl = TextEditingController();
  String _searchQuery = '';

  List<dynamic> get _filteredInvoices {
    final q = _searchQuery.trim().toLowerCase();
    if (q.isEmpty) return _invoices;
    return _invoices.where((inv) {
      final docNum = (inv['document_number'] ?? '').toString().toLowerCase();
      final party = inv['party'] as Map? ?? {};
      final partyName = (party['name'] ?? inv['party_name'] ?? '').toString().toLowerCase();
      final partyPhone = (party['phone'] ?? '').toString().toLowerCase();
      final partyGstin = (party['gstin'] ?? '').toString().toLowerCase();
      final items = (inv['items'] as List?) ?? [];
      final itemMatch = items.any((it) => (it['name'] ?? '').toString().toLowerCase().contains(q));
      return docNum.contains(q) || partyName.contains(q) || partyPhone.contains(q) || partyGstin.contains(q) || itemMatch;
    }).toList();
  }

  final Map<String, String> _docTypes = const {
    'sales_invoice': 'Sales Invoice',
    'pending_receipt': 'Pending Receipt',
    'proforma_invoice': 'Proforma Invoice',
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
      final apiType = (_selectedDocType == 'service_invoice' || _selectedDocType == 'pending_receipt')
          ? 'sales_invoice'
          : _selectedDocType;
      final res = await ErpMobileApiService.getInvoices(apiType, branchId: _filterBranchId);
      List<dynamic> list = List<dynamic>.from(res['invoices'] ?? []);
      if (_selectedDocType == 'pending_receipt') {
        list = list.where((inv) {
          final due = double.tryParse('${inv['balance_due']}') ?? 0.0;
          final st = (inv['payment_status'] ?? '').toString().toLowerCase();
          return due > 0 || st != 'paid';
        }).toList();
      }
      setState(() {
        _invoices = list;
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
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty && _isPdfBytes(res.bodyBytes)) {
        await Printing.layoutPdf(
          onLayout: (format) async => res.bodyBytes,
          name: '$fileName.pdf',
        );
      } else {
        if (context.mounted) {
          final msg = (res.body.startsWith('<!DOCTYPE') || res.body.startsWith('<html'))
              ? 'Session expired. Please sign in again.'
              : 'Failed to load PDF (${res.statusCode})';
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(msg), backgroundColor: Colors.red),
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
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty && _isPdfBytes(res.bodyBytes)) {
        await Printing.sharePdf(
          bytes: res.bodyBytes,
          filename: '$fileName.pdf',
        );
      } else {
        if (context.mounted) {
          final msg = (res.body.startsWith('<!DOCTYPE') || res.body.startsWith('<html'))
              ? 'Session expired. Please sign in again.'
              : 'Failed to load PDF (${res.statusCode})';
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(msg), backgroundColor: Colors.red),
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
      builder: (ctx) => CreateInvoiceSheet(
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
    final utrCtrl = TextEditingController();
    String selectedGateway = 'payu';
    bool processing = false;

    final gateways = {
      'payu': 'PayU India PG (Cards, UPI, NetBanking)',
      'cashfree': 'Cashfree PG (UPI, Cards, NetBanking)',
      'razorpay': 'Razorpay PG (Cards, UPI, NetBanking)',
      'phonepe': 'PhonePe PG (UPI, Cards, NetBanking)',
      'upi_qr': 'UPI ID (Open UPI App / Scan & Pay)',
      'bank_transfer': 'NEFT / RTGS / IMPS Bank Transfer',
      'cash': 'Cash Counter',
    };

    const onlineGateways = {'payu', 'cashfree', 'razorpay', 'phonepe', 'upi_qr'};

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
                  labelText: 'Select Payment Gateway / Mode',
                  border: OutlineInputBorder(),
                ),
                items: gateways.entries
                    .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value, style: const TextStyle(fontSize: 13))))
                    .toList(),
                onChanged: (v) => setModalState(() => selectedGateway = v!),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: utrCtrl,
                decoration: const InputDecoration(
                  labelText: 'UTR / Gateway Txn ID (Optional for manual receipt)',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 16),
              if (onlineGateways.contains(selectedGateway)) ...[
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
                    onPressed: processing
                        ? null
                        : () async {
                            final amt = double.tryParse(amountCtrl.text) ?? 0;
                            if (amt <= 0) return;
                            setModalState(() => processing = true);
                            try {
                              final invId = int.tryParse('${invoice['id']}') ?? 0;
                              final res = await ErpMobileApiService.initiateGatewayCheckout(invId, selectedGateway, amt);
                              final session = (res['gateway_session'] is Map) ? Map<String, dynamic>.from(res['gateway_session']) : <String, dynamic>{};
                              final upiUrl = (session['upi_intent_url'] ?? '').toString();
                              final publicPayUrl = (res['public_pay_url'] ?? '').toString();

                              Uri? targetUri;
                              if (selectedGateway == 'upi_qr' && upiUrl.isNotEmpty) {
                                targetUri = Uri.tryParse(upiUrl);
                              } else if (publicPayUrl.isNotEmpty) {
                                targetUri = Uri.tryParse(publicPayUrl);
                              }

                              if (targetUri != null) {
                                await launchUrl(targetUri, mode: LaunchMode.externalApplication);
                                if (!ctx.mounted) return;
                                Navigator.pop(ctx);
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text('Opened ${selectedGateway.toUpperCase()} checkout in browser/app.')),
                                );
                              } else {
                                if (!ctx.mounted) return;
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(res['message']?.toString() ?? 'Could not initialize gateway checkout.'),
                                    backgroundColor: Colors.red,
                                  ),
                                );
                              }
                            } catch (e) {
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text('Gateway error: $e'), backgroundColor: Colors.red),
                                );
                              }
                            } finally {
                              if (ctx.mounted) setModalState(() => processing = false);
                            }
                          },
                    icon: const Icon(Icons.open_in_new),
                    label: Text(processing ? 'Opening Gateway...' : 'Pay Online via ${selectedGateway.toUpperCase()}'),
                  ),
                ),
                const SizedBox(height: 8),
              ],
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: processing
                      ? null
                      : () async {
                          final amt = double.tryParse(amountCtrl.text) ?? 0;
                          if (amt <= 0) return;
                          setModalState(() => processing = true);
                          try {
                            final utr = utrCtrl.text.trim();
                            await ErpMobileApiService.recordPayment({
                              'party_id': invoice['party_id'],
                              'invoice_id': invoice['id'],
                              'payment_type': _selectedDocType == 'purchase_bill' ? 'payment_made' : 'payment_received',
                              'amount': amt,
                              'payment_mode': selectedGateway,
                              'gateway_transaction_id': utr.isNotEmpty
                                  ? utr
                                  : 'AND-${selectedGateway.toUpperCase()}-${DateTime.now().millisecondsSinceEpoch}',
                            });
                            if (!ctx.mounted) return;
                            Navigator.pop(ctx);
                            _loadInvoices();
                          } finally {
                            if (ctx.mounted) setModalState(() => processing = false);
                          }
                        },
                  icon: const Icon(Icons.receipt_long),
                  label: const Text('Record Manual Receipt (Already Paid)'),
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

          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
            child: TextField(
              controller: _searchCtrl,
              onChanged: (val) => setState(() => _searchQuery = val),
              decoration: InputDecoration(
                hintText: 'Search client name, invoice no, or product...',
                hintStyle: const TextStyle(fontSize: 13),
                prefixIcon: const Icon(Icons.search_rounded, size: 20, color: Color(0xFF4F46E5)),
                suffixIcon: _searchQuery.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear_rounded, size: 18),
                        onPressed: () {
                          _searchCtrl.clear();
                          setState(() => _searchQuery = '');
                        },
                      )
                    : null,
                filled: true,
                fillColor: Colors.white,
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
              ),
            ),
          ),

          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _loadInvoices,
                    child: _filteredInvoices.isEmpty
                        ? Center(
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(Icons.receipt_long, size: 64, color: Colors.grey),
                                const SizedBox(height: 12),
                                Text(
                                  _searchQuery.isNotEmpty
                                      ? 'No matching $currentLabel records for "$_searchQuery".'
                                      : 'No $currentLabel records found.',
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
                            itemCount: _filteredInvoices.length,
                            itemBuilder: (ctx, i) {
                              final inv = _filteredInvoices[i];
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
                                                icon: const Icon(Icons.edit_rounded, color: Color(0xFF0284C7), size: 20),
                                                tooltip: 'Edit Invoice',
                                                onPressed: () => _openEditInvoiceSheet(inv),
                                              ),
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
                                                  label: const Text('Pay / Receipt', style: TextStyle(fontSize: 12)),
                                                ),
                                              if ((inv['document_status'] ?? '').toString().toLowerCase() != 'cancelled')
                                                IconButton(
                                                  icon: const Icon(Icons.cancel_outlined, color: Color(0xFFD97706), size: 20),
                                                  tooltip: 'Cancel Invoice',
                                                  onPressed: () => _confirmCancelInvoice(inv),
                                                ),
                                              IconButton(
                                                icon: const Icon(Icons.delete_outline_rounded, color: Color(0xFFDC2626), size: 20),
                                                tooltip: 'Delete Invoice',
                                                onPressed: () => _confirmDeleteInvoice(inv),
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

  Future<void> _confirmCancelInvoice(Map<String, dynamic> inv) async {
    final invId = inv['id'];
    if (invId == null) return;
    final docNum = inv['document_number'] ?? '#$invId';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Cancel $docNum?'),
        content: const Text('This will mark the invoice as CANCELLED and set its balance due to 0.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep Active')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFD97706)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Cancel Invoice'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    final res = await ErpMobileApiService.cancelInvoice(invId);
    if (!mounted) return;
    if (res['status'] == 'success') {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Document cancelled successfully.')),
      );
      _loadInvoices();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Failed to cancel document.'), backgroundColor: Colors.red),
      );
    }
  }

  Future<void> _confirmDeleteInvoice(Map<String, dynamic> inv) async {
    final int? invId = int.tryParse(inv['id']?.toString() ?? '');
    if (invId == null) return;
    final docNum = inv['document_number'] ?? '#$invId';

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Delete $docNum?'),
        content: const Text('This will permanently delete the document and revert stock and party ledger balances.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFDC2626)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );

    if (confirmed != true) return;
    final res = await ErpMobileApiService.deleteInvoice(invId);
    if (!mounted) return;
    if (res['status'] == 'success') {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Document deleted successfully.')),
      );
      _loadInvoices();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Failed to delete document.'), backgroundColor: Colors.red),
      );
    }
  }

  Future<void> _openEditInvoiceSheet(Map<String, dynamic> inv) async {
    final int? invId = int.tryParse(inv['id']?.toString() ?? '');
    if (invId == null) return;

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );

    Map<String, dynamic> detailRes;
    List<dynamic> availableProducts = [];
    List<dynamic> availableUnits = [];
    try {
      final results = await Future.wait([
        ErpMobileApiService.getInvoice(invId),
        ErpMobileApiService.getInventory().catchError((_) => <String, dynamic>{}),
      ]);
      detailRes = results[0];
      availableProducts = (results[1]['products'] as List?) ?? [];
      availableUnits = (results[1]['units'] as List?) ?? [];
    } catch (e) {
      if (mounted) Navigator.pop(context);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load invoice details: $e'), backgroundColor: Colors.red),
        );
      }
      return;
    }

    if (!mounted) return;
    Navigator.pop(context);

    if (detailRes['status'] != 'success' || detailRes['invoice'] == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(detailRes['message']?.toString() ?? 'Could not load invoice details'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    final Map<String, dynamic> fullInv = Map<String, dynamic>.from(detailRes['invoice'] as Map);
    final List<dynamic> rawItems = (fullInv['items'] as List?) ?? [];
    if (rawItems.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Cannot edit invoice with no line items'), backgroundColor: Colors.red),
      );
      return;
    }

    String _cleanDate(dynamic val) {
      final s = val?.toString() ?? '';
      if (s.isEmpty) return '';
      return s.split('T').first.split(' ').first;
    }

    final docDateCtrl = TextEditingController(text: _cleanDate(fullInv['document_date']));
    final dueDateCtrl = TextEditingController(text: _cleanDate(fullInv['due_date']));
    final posCtrl = TextEditingController(text: fullInv['place_of_supply_state_code']?.toString() ?? '27');
    final notesCtrl = TextEditingController(text: fullInv['notes']?.toString() ?? '');
    final termsCtrl = TextEditingController(text: fullInv['terms_and_conditions']?.toString() ?? '');

    final invCurrCode = (fullInv['currency_code'] ?? 'INR').toString().toUpperCase();
    final invExRate = double.tryParse('${fullInv['exchange_rate'] ?? 1}') ?? 1.0;
    final bool hasServiceItems = rawItems.any((r) => (r['item_type'] ?? '').toString().toLowerCase() == 'service');

    final List<Map<String, dynamic>> editableItems = rawItems.map((raw) {
      final m = Map<String, dynamic>.from(raw as Map);
      final resolvedName = (m['item_name'] ?? m['name'] ?? m['product']?['name'] ?? m['description'] ?? '').toString();
      return {
        'product_id': m['product_id'],
        'unit_id': m['unit_id'] ?? (availableUnits.isNotEmpty ? availableUnits.first['id'] : 1),
        'item_type': m['item_type'] ?? m['product']?['item_type'] ?? 'product',
        'hsn_sac_code': m['hsn_sac_code']?.toString() ?? '',
        'nameCtrl': TextEditingController(text: resolvedName),
        'qtyCtrl': TextEditingController(text: m['quantity']?.toString() ?? '1'),
        'priceCtrl': TextEditingController(text: m['unit_price']?.toString() ?? '0'),
        'gstCtrl': TextEditingController(text: m['gst_rate']?.toString() ?? '18'),
      };
    }).toList();

    int? activeSuggestIdx;
    bool filterSuggestByText = false;
    bool isSaving = false;

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(
            left: 16,
            right: 16,
            top: 16,
            bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        'Edit ${fullInv['document_number'] ?? 'Invoice'}',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close),
                      onPressed: isSaving ? null : () => Navigator.pop(ctx),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: docDateCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Document Date (YYYY-MM-DD) *',
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: dueDateCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Due Date (YYYY-MM-DD)',
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: posCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Place of Supply State Code *',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Line Items', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                    Wrap(
                      spacing: 6,
                      children: [
                        if (!hasServiceItems)
                          OutlinedButton.icon(
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              visualDensity: VisualDensity.compact,
                            ),
                            onPressed: () {
                              setModalState(() {
                                editableItems.add({
                                  'product_id': null,
                                  'unit_id': availableUnits.isNotEmpty ? availableUnits.first['id'] : 1,
                                  'item_type': 'product',
                                  'hsn_sac_code': '',
                                  'nameCtrl': TextEditingController(),
                                  'qtyCtrl': TextEditingController(text: '1'),
                                  'priceCtrl': TextEditingController(text: '0'),
                                  'gstCtrl': TextEditingController(text: '18'),
                                });
                                activeSuggestIdx = editableItems.length - 1;
                              });
                            },
                            icon: const Icon(Icons.add_box_outlined, size: 16),
                            label: const Text('+ Add Product', style: TextStyle(fontSize: 12)),
                          ),
                        if (hasServiceItems)
                          OutlinedButton.icon(
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              visualDensity: VisualDensity.compact,
                            ),
                            onPressed: () {
                              setModalState(() {
                                editableItems.add({
                                  'product_id': null,
                                  'unit_id': availableUnits.isNotEmpty ? availableUnits.first['id'] : 1,
                                  'item_type': 'service',
                                  'hsn_sac_code': '998519',
                                  'nameCtrl': TextEditingController(),
                                  'qtyCtrl': TextEditingController(text: '1'),
                                  'priceCtrl': TextEditingController(text: '0'),
                                  'gstCtrl': TextEditingController(text: '18'),
                                });
                                activeSuggestIdx = editableItems.length - 1;
                              });
                            },
                            icon: const Icon(Icons.engineering_outlined, size: 16),
                            label: const Text('+ Add Service', style: TextStyle(fontSize: 12)),
                          ),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                ...List.generate(editableItems.length, (idx) {
                  final item = editableItems[idx];
                  final rowType = (item['item_type'] ?? 'product').toString().toLowerCase();
                  final query = (item['nameCtrl'] as TextEditingController).text.trim().toLowerCase();
                  final matchingProds = availableProducts.where((p) {
                    final pType = (p['item_type'] ?? 'product').toString().toLowerCase();
                    if (rowType == 'service' && pType != 'service') return false;
                    if (rowType != 'service' && pType == 'service') return false;
                    if (!filterSuggestByText || query.isEmpty) return true;
                    final pName = (p['name'] ?? '').toString().toLowerCase();
                    final pHsn = (p['hsn_sac_code'] ?? '').toString().toLowerCase();
                    return pName.contains(query) || pHsn.contains(query);
                  }).take(8).toList();

                  const svcUnits = {'DAY', 'DAYS', 'MAN-DAY', 'HRS', 'HR', 'MON', 'MONTH', 'PAGE', 'BOOK'};
                  final rowUnits = rowType == 'service'
                      ? availableUnits
                      : availableUnits.where((u) => !svcUnits.contains((u['short_name'] ?? '').toString().toUpperCase().trim())).toList();

                  return Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(10),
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
                            Text(
                              '${rowType == 'service' ? 'Service' : 'Product'} #${idx + 1}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                            ),
                            const Spacer(),
                            if (editableItems.length > 1)
                              IconButton(
                                icon: const Icon(Icons.delete_outline, color: Colors.redAccent, size: 18),
                                padding: EdgeInsets.zero,
                                constraints: const BoxConstraints(),
                                onPressed: () => setModalState(() {
                                  editableItems.removeAt(idx);
                                  activeSuggestIdx = null;
                                }),
                              ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        TextField(
                          controller: item['nameCtrl'] as TextEditingController,
                          onTap: () => setModalState(() {
                            activeSuggestIdx = idx;
                            filterSuggestByText = false;
                          }),
                          onChanged: (_) => setModalState(() {
                            item['product_id'] = null;
                            activeSuggestIdx = idx;
                            filterSuggestByText = true;
                          }),
                          decoration: InputDecoration(
                            labelText: rowType == 'service' ? 'Service (SAC) Name *' : 'Product Name *',
                            border: const OutlineInputBorder(),
                            isDense: true,
                            suffixIcon: IconButton(
                              icon: Icon(activeSuggestIdx == idx ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down, size: 18),
                              onPressed: () => setModalState(() {
                                filterSuggestByText = false;
                                activeSuggestIdx = activeSuggestIdx == idx ? null : idx;
                              }),
                            ),
                          ),
                        ),
                        if (activeSuggestIdx == idx && matchingProds.isNotEmpty)
                          Container(
                            margin: const EdgeInsets.only(top: 4),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: const Color(0xFFCBD5E1)),
                            ),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: matchingProds.map((prod) {
                                final rawInr = double.tryParse('${prod['sales_price'] ?? prod['selling_price'] ?? 0}') ?? 0.0;
                                final convPrice = (invCurrCode != 'INR' && invExRate > 0)
                                    ? double.parse((rawInr / invExRate).toStringAsFixed(2))
                                    : rawInr;
                                return ListTile(
                                  dense: true,
                                  visualDensity: VisualDensity.compact,
                                  title: Text('${prod['name'] ?? ''}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                                  subtitle: Text('$invCurrCode ${convPrice.toStringAsFixed(2)} • GST ${prod['gst_rate'] ?? 18}%', style: const TextStyle(fontSize: 11)),
                                  onTap: () {
                                    setModalState(() {
                                      item['product_id'] = prod['id'];
                                      item['unit_id'] = prod['primary_unit_id'] ?? prod['unit_id'] ?? item['unit_id'];
                                      item['hsn_sac_code'] = prod['hsn_sac_code']?.toString() ?? '';
                                      item['item_type'] = prod['item_type'] ?? rowType;
                                      (item['nameCtrl'] as TextEditingController).text = '${prod['name'] ?? ''}';
                                      (item['priceCtrl'] as TextEditingController).text = convPrice.toStringAsFixed(2);
                                      (item['gstCtrl'] as TextEditingController).text = '${prod['gst_rate'] ?? 18}';
                                      activeSuggestIdx = null;
                                    });
                                  },
                                );
                              }).toList(),
                            ),
                          ),
                        if (rowUnits.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          DropdownButtonFormField<int?>(
                            value: rowUnits.any((u) => u['id'] == item['unit_id']) ? item['unit_id'] as int? : null,
                            isExpanded: true,
                            decoration: const InputDecoration(
                              labelText: 'Unit',
                              border: OutlineInputBorder(),
                              isDense: true,
                            ),
                            items: rowUnits.map((u) => DropdownMenuItem<int?>(
                              value: u['id'] as int?,
                              child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)),
                            )).toList(),
                            onChanged: (val) => setModalState(() => item['unit_id'] = val),
                          ),
                        ],
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: item['qtyCtrl'] as TextEditingController,
                                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                decoration: const InputDecoration(
                                  labelText: 'Qty *',
                                  border: OutlineInputBorder(),
                                  isDense: true,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: TextField(
                                controller: item['priceCtrl'] as TextEditingController,
                                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                decoration: InputDecoration(
                                  labelText: 'Rate ($invCurrCode) *',
                                  border: const OutlineInputBorder(),
                                  isDense: true,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: TextField(
                                controller: item['gstCtrl'] as TextEditingController,
                                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                decoration: const InputDecoration(
                                  labelText: 'GST % *',
                                  border: OutlineInputBorder(),
                                  isDense: true,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  );
                }),
                const SizedBox(height: 6),
                TextField(
                  controller: notesCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Notes',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: termsCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Terms & Conditions',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  height: 46,
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0284C7),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    onPressed: isSaving
                        ? null
                        : () async {
                            final docDate = docDateCtrl.text.trim();
                            final posCode = posCtrl.text.trim();
                            if (docDate.isEmpty || posCode.isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(
                                  content: Text('Document Date and Place of Supply State Code are required.'),
                                  backgroundColor: Colors.red,
                                ),
                              );
                              return;
                            }

                            final List<Map<String, dynamic>> itemsPayload = [];
                            for (final item in editableItems) {
                              final name = (item['nameCtrl'] as TextEditingController).text.trim();
                              final qty = double.tryParse((item['qtyCtrl'] as TextEditingController).text.trim());
                              final price = double.tryParse((item['priceCtrl'] as TextEditingController).text.trim());
                              final gst = double.tryParse((item['gstCtrl'] as TextEditingController).text.trim());
                              if (name.isEmpty || qty == null || qty <= 0 || price == null || price < 0 || gst == null || gst < 0) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                    content: Text('Please enter valid Name, Qty (> 0), Rate, and GST % for all items.'),
                                    backgroundColor: Colors.red,
                                  ),
                                );
                                return;
                              }
                              itemsPayload.add({
                                'product_id': item['product_id'],
                                'unit_id': item['unit_id'] ?? 1,
                                'item_type': item['item_type'] ?? 'product',
                                'hsn_sac_code': item['hsn_sac_code'] ?? '',
                                'name': name,
                                'item_name': name,
                                'quantity': qty,
                                'unit_price': price,
                                'gst_rate': gst,
                              });
                            }

                            setModalState(() => isSaving = true);
                            final payload = <String, dynamic>{
                              'party_id': fullInv['party_id'] ?? inv['party_id'],
                              'document_date': docDate,
                              'due_date': dueDateCtrl.text.trim().isEmpty ? null : dueDateCtrl.text.trim(),
                              'place_of_supply_state_code': posCode,
                              'notes': notesCtrl.text.trim(),
                              'terms_and_conditions': termsCtrl.text.trim(),
                              'items': itemsPayload,
                            };

                            final res = await ErpMobileApiService.updateInvoice(invId, payload);
                            if (!mounted) return;
                            setModalState(() => isSaving = false);

                            if (res['status'] == 'success') {
                              Navigator.pop(ctx);
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(
                                  content: Text('Invoice updated successfully'),
                                  backgroundColor: Colors.green,
                                ),
                              );
                              _loadInvoices();
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(res['message']?.toString() ?? 'Failed to update invoice'),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          },
                    icon: isSaving
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.save_rounded),
                    label: Text(isSaving ? 'Saving...' : 'Save Changes'),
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

// ---------------------------------------------------------------------------
// Bottom Sheet for Creating Any Document (Sales Bill, Quotation, Return, etc.)
// ---------------------------------------------------------------------------
class CreateInvoiceSheet extends StatefulWidget {
  final String docType;
  final String docTitle;
  final VoidCallback onCreated;

  const CreateInvoiceSheet({
    super.key,
    required this.docType,
    required this.docTitle,
    required this.onCreated,
  });

  @override
  State<CreateInvoiceSheet> createState() => CreateInvoiceSheetState();
}

class CreateInvoiceSheetState extends State<CreateInvoiceSheet> {
  final TextEditingController _partyCtrl = TextEditingController();
  final TextEditingController _phoneCtrl = TextEditingController();
  final TextEditingController _gstinCtrl = TextEditingController();
  final TextEditingController _billingAddressCtrl = TextEditingController();
  final TextEditingController _shippingAddressCtrl = TextEditingController();
  final TextEditingController _dateCtrl = TextEditingController();
  final TextEditingController _posCtrl = TextEditingController(text: '27');
  final TextEditingController _notesCtrl = TextEditingController();
  final TextEditingController _exchangeRateCtrl = TextEditingController(text: '1.0');

  static const Map<String, Map<String, dynamic>> _supportedCurrencies = {
    'INR': {'symbol': '₹', 'name': 'INR (₹)', 'rate': 1.0},
    'USD': {'symbol': '\$', 'name': 'USD (\$)', 'rate': 84.5},
    'EUR': {'symbol': '€', 'name': 'EUR (€)', 'rate': 91.0},
    'GBP': {'symbol': '£', 'name': 'GBP (£)', 'rate': 107.0},
    'AED': {'symbol': 'AED ', 'name': 'AED', 'rate': 23.0},
    'SGD': {'symbol': 'S\$', 'name': 'SGD (S\$)', 'rate': 63.0},
    'AUD': {'symbol': 'A\$', 'name': 'AUD (A\$)', 'rate': 55.0},
    'CAD': {'symbol': 'C\$', 'name': 'CAD (C\$)', 'rate': 60.0},
    'JPY': {'symbol': '¥', 'name': 'JPY (¥)', 'rate': 0.56},
    'SAR': {'symbol': 'SAR ', 'name': 'SAR', 'rate': 22.5},
  };

  String _currencyCode = 'INR';
  double _prevExchangeRate = 1.0;

  bool get _isServiceMode => widget.docType == 'service_invoice' || widget.docType == 'service_proforma' || widget.docType == 'service_quotation';
  String get _currSymbol => (_supportedCurrencies[_currencyCode]?['symbol'] as String?) ?? '$_currencyCode ';

  static const Map<String, String> _gstStates = {
    '01': 'Jammu & Kashmir', '02': 'Himachal Pradesh', '03': 'Punjab', '04': 'Chandigarh',
    '05': 'Uttarakhand', '06': 'Haryana', '07': 'Delhi', '08': 'Rajasthan',
    '09': 'Uttar Pradesh', '10': 'Bihar', '11': 'Sikkim', '12': 'Arunachal Pradesh',
    '13': 'Nagaland', '14': 'Manipur', '15': 'Mizoram', '16': 'Tripura',
    '17': 'Meghalaya', '18': 'Assam', '19': 'West Bengal', '20': 'Jharkhand',
    '21': 'Odisha', '22': 'Chhattisgarh', '23': 'Madhya Pradesh', '24': 'Gujarat',
    '26': 'Dadra & Nagar Haveli and Daman & Diu', '27': 'Maharashtra', '29': 'Karnataka',
    '30': 'Goa', '31': 'Lakshadweep', '32': 'Kerala', '33': 'Tamil Nadu',
    '34': 'Puducherry', '35': 'Andaman & Nicobar Islands', '36': 'Telangana',
    '37': 'Andhra Pradesh', '38': 'Ladakh', '97': 'Other Territory',
  };

  String _gstStateLabel(String code) {
    final c = code.trim().padLeft(2, '0');
    return _gstStates[c] ?? '';
  }

  String _composePartyAddress(Map<dynamic, dynamic> p, String prefix) {
    final fullKey = prefix == 'billing' ? 'full_billing_address' : 'full_shipping_address';
    final fullVal = (p[fullKey] ?? '').toString().trim();
    if (fullVal.isNotEmpty) return fullVal;
    final parts = [
      p['${prefix}_address'],
      p['${prefix}_city'],
      p['${prefix}_state'],
      p['${prefix}_pincode'],
    ].map((e) => (e ?? '').toString().trim()).where((e) => e.isNotEmpty).toList();
    return parts.join(', ');
  }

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
  int? _selectedPartyId;
  List<dynamic> _availableParties = [];
  List<dynamic> _availableProducts = [];
  List<dynamic> _availableUnits = [];
  bool _showPartySuggestions = false;
  int? _activeProductSuggestIdx;

  @override
  void initState() {
    super.initState();
    _dateCtrl.text = DateTime.now().toIso8601String().substring(0, 10);
    final isPurchase = widget.docType.contains('purchase');
    _partyCtrl.text = isPurchase ? 'General Supplier / Cash' : 'Walk-in Customer / Cash';
    final bizCurr = (ErpMobileApiService.currentBusiness?['currency_code'] ?? 'INR').toString().toUpperCase();
    if (_supportedCurrencies.containsKey(bizCurr)) {
      _currencyCode = bizCurr;
      final r = (_supportedCurrencies[bizCurr]?['rate'] as num?)?.toDouble() ?? 1.0;
      _prevExchangeRate = r;
      _exchangeRateCtrl.text = r.toString();
    }
    if (_isServiceMode && _lineItems.isNotEmpty) {
      (_lineItems[0]['nameCtrl'] as TextEditingController).text = 'Manpower / Service (SAC)';
      _lineItems[0]['item_type'] = 'service';
      _lineItems[0]['hsn_sac_code'] = '998519';
    }
    _loadBanks();
    _loadBranches();
    _loadPartiesAndProducts();
  }

  Future<void> _loadPartiesAndProducts() async {
    try {
      final results = await Future.wait([
        ErpMobileApiService.getParties(),
        ErpMobileApiService.getInventory(),
      ]);
      if (!mounted) return;
      setState(() {
        _availableParties = (results[0]['parties'] as List?) ?? [];
        _availableProducts = (results[1]['products'] as List?) ?? [];
        _availableUnits = (results[1]['units'] as List?) ?? [];
      });
    } catch (_) {}
  }

  List<dynamic> get _filteredUnits {
    if (_isServiceMode) return _availableUnits;
    const svcUnits = {'DAY', 'DAYS', 'MAN-DAY', 'HRS', 'HR', 'MON', 'MONTH', 'PAGE', 'BOOK'};
    return _availableUnits.where((u) {
      final shortName = (u['short_name'] ?? '').toString().toUpperCase().trim();
      return !svcUnits.contains(shortName);
    }).toList();
  }

  double _convertInrPrice(double inrPrice) {
    final rate = double.tryParse(_exchangeRateCtrl.text.trim()) ?? 1.0;
    if (_currencyCode == 'INR' || rate <= 0) {
      return double.parse(inrPrice.toStringAsFixed(2));
    }
    return double.parse((inrPrice / rate).toStringAsFixed(2));
  }

  void _applyCurrencyRates(double oldRate) {
    final newRate = _currencyCode == 'INR' ? 1.0 : (double.tryParse(_exchangeRateCtrl.text.trim()) ?? 1.0);
    final prev = oldRate > 0 ? oldRate : 1.0;
    for (final item in _lineItems) {
      final baseInr = item['base_price_inr'];
      if (baseInr is num) {
        (item['rateCtrl'] as TextEditingController).text = _convertInrPrice(baseInr.toDouble()).toStringAsFixed(2);
      } else {
        final currVal = double.tryParse((item['rateCtrl'] as TextEditingController).text) ?? 0.0;
        if (currVal > 0) {
          final approxInr = currVal * prev;
          (item['rateCtrl'] as TextEditingController).text = _convertInrPrice(approxInr).toStringAsFixed(2);
        }
      }
    }
    _prevExchangeRate = newRate > 0 ? newRate : 1.0;
  }

  void _onCurrencyChanged(String newCode) {
    final oldRate = _prevExchangeRate;
    setState(() {
      _currencyCode = newCode;
      final defaultRate = (_supportedCurrencies[newCode]?['rate'] as num?)?.toDouble() ?? 1.0;
      _exchangeRateCtrl.text = defaultRate.toString();
      _applyCurrencyRates(oldRate);
    });
  }

  void _onExchangeRateChanged() {
    final oldRate = _prevExchangeRate;
    setState(() {
      _applyCurrencyRates(oldRate);
    });
  }

  List<dynamic> _matchingParties(String query) {
    final q = query.trim().toLowerCase();
    final isPlaceholder = q == 'walk-in customer / cash' || q == 'general supplier / cash';
    if (q.isEmpty || isPlaceholder) {
      return _availableParties.take(6).toList();
    }
    return _availableParties.where((p) {
      final name = (p['name'] ?? '').toString().toLowerCase();
      final phone = (p['phone'] ?? '').toString().toLowerCase();
      final gstin = (p['gstin'] ?? '').toString().toLowerCase();
      return name.contains(q) || phone.contains(q) || gstin.contains(q);
    }).take(6).toList();
  }

  List<dynamic> _matchingProducts(String query) {
    final scoped = _availableProducts.where((p) {
      final iType = (p['item_type'] ?? 'product').toString().toLowerCase();
      return _isServiceMode ? iType == 'service' : iType != 'service';
    }).toList();

    final q = query.trim().toLowerCase();
    if (q.isEmpty || q == 'standard goods / service' || q == 'manpower / service (sac)' || q.startsWith('item ')) {
      return scoped.take(6).toList();
    }
    return scoped.where((p) {
      final name = (p['name'] ?? '').toString().toLowerCase();
      final sku = (p['sku'] ?? '').toString().toLowerCase();
      final hsn = (p['hsn_sac_code'] ?? '').toString().toLowerCase();
      return name.contains(q) || sku.contains(q) || hsn.contains(q);
    }).take(6).toList();
  }

  double _closestGstRate(dynamic raw) {
    final v = double.tryParse('${raw ?? 18}') ?? 18.0;
    const allowed = [0.0, 5.0, 12.0, 18.0, 28.0];
    double best = 18.0;
    double bestDiff = 999.0;
    for (final r in allowed) {
      final d = (r - v).abs();
      if (d < bestDiff) {
        bestDiff = d;
        best = r;
      }
    }
    return best;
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
          if (item['product_id'] != null) 'product_id': item['product_id'],
          if (item['unit_id'] != null) 'unit_id': item['unit_id'],
          if (item['hsn_sac_code'] != null) 'hsn_sac_code': item['hsn_sac_code'],
          'item_type': _isServiceMode ? 'service' : (item['item_type'] ?? 'product'),
          'name': item['nameCtrl'].text.trim(),
          'description': item['nameCtrl'].text.trim(),
          'quantity': qty,
          'unit_price': rate,
          'gst_rate': gst,
        };
      }).toList();

      final payload = {
        'document_type': widget.docType == 'service_invoice'
            ? 'sales_invoice'
            : (widget.docType == 'service_proforma'
                ? 'proforma_invoice'
                : (widget.docType == 'service_quotation' ? 'quotation' : widget.docType)),
        'currency_code': _currencyCode,
        'exchange_rate': double.tryParse(_exchangeRateCtrl.text.trim()) ?? 1.0,
        if (_selectedPartyId != null) 'party_id': _selectedPartyId,
        'party_name': partyName,
        'vendor_name': partyName,
        'customer_name': partyName,
        'phone': _phoneCtrl.text.trim().isNotEmpty ? _phoneCtrl.text.trim() : '9999999999',
        'gstin': _gstinCtrl.text.trim(),
        if (_billingAddressCtrl.text.trim().isNotEmpty) 'billing_address': _billingAddressCtrl.text.trim(),
        if (_shippingAddressCtrl.text.trim().isNotEmpty) 'shipping_address': _shippingAddressCtrl.text.trim(),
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
                    onTap: () => setState(() {
                      _showPartySuggestions = true;
                      _activeProductSuggestIdx = null;
                    }),
                    onChanged: (_) => setState(() {
                      _selectedPartyId = null;
                      _showPartySuggestions = true;
                    }),
                    decoration: InputDecoration(
                      labelText: isPurchase ? 'Vendor Name * (Type to search)' : 'Customer Name * (Type to search)',
                      prefixIcon: const Icon(Icons.person_search_rounded, size: 20, color: Color(0xFF4F46E5)),
                      suffixIcon: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (_partyCtrl.text.isNotEmpty)
                            IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 18),
                              onPressed: () => setState(() {
                                _partyCtrl.clear();
                                _selectedPartyId = null;
                                _showPartySuggestions = true;
                              }),
                            ),
                          IconButton(
                            icon: Icon(
                              _showPartySuggestions ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down,
                              size: 20,
                            ),
                            onPressed: () => setState(() => _showPartySuggestions = !_showPartySuggestions),
                          ),
                        ],
                      ),
                      border: const OutlineInputBorder(),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                  ),
                  if (_showPartySuggestions && _matchingParties(_partyCtrl.text).isNotEmpty)
                    Container(
                      margin: const EdgeInsets.only(top: 4),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0xFFCBD5E1)),
                        boxShadow: const [BoxShadow(color: Colors.black12, blurRadius: 6, offset: Offset(0, 2))],
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: _matchingParties(_partyCtrl.text).map((p) {
                          final pName = (p['name'] ?? '').toString();
                          final pPhone = (p['phone'] ?? '').toString();
                          final pGstin = (p['gstin'] ?? '').toString();
                          return ListTile(
                            dense: true,
                            visualDensity: VisualDensity.compact,
                            leading: const Icon(Icons.person_outline, size: 18, color: Color(0xFF4F46E5)),
                            title: Text(pName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              [if (pPhone.isNotEmpty) pPhone, if (pGstin.isNotEmpty) 'GSTIN: $pGstin'].join(' • '),
                              style: const TextStyle(fontSize: 11, color: Colors.black54),
                              overflow: TextOverflow.ellipsis,
                            ),
                            onTap: () {
                              setState(() {
                                _selectedPartyId = int.tryParse('${p['id']}');
                                _partyCtrl.text = pName;
                                if (pPhone.isNotEmpty) _phoneCtrl.text = pPhone;
                                if (pGstin.isNotEmpty) {
                                  _gstinCtrl.text = pGstin;
                                } else {
                                  _gstinCtrl.clear();
                                }

                                final billingAddr = _composePartyAddress(p as Map, 'billing');
                                final shippingAddr = _composePartyAddress(p, 'shipping');
                                _billingAddressCtrl.text = billingAddr;
                                _shippingAddressCtrl.text = shippingAddr.isNotEmpty ? shippingAddr : billingAddr;

                                final rawState = (p['billing_state_code'] ?? p['state_code'] ?? '').toString().trim();
                                if (RegExp(r'^\d{2}').hasMatch(pGstin)) {
                                  _posCtrl.text = pGstin.substring(0, 2);
                                } else if (rawState.isNotEmpty) {
                                  _posCtrl.text = rawState.padLeft(2, '0');
                                }
                                _showPartySuggestions = false;
                              });
                            },
                          );
                        }).toList(),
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
                          textCapitalization: TextCapitalization.characters,
                          onChanged: (val) {
                            final g = val.trim();
                            if (g.length >= 2 && RegExp(r'^\d{2}').hasMatch(g)) {
                              final code = g.substring(0, 2);
                              if (_gstStates.containsKey(code)) {
                                setState(() => _posCtrl.text = code);
                              }
                            }
                          },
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
                  const SizedBox(height: 8),
                  TextField(
                    controller: _billingAddressCtrl,
                    maxLines: 2,
                    minLines: 1,
                    decoration: const InputDecoration(
                      labelText: 'Billing Address (Auto-filled on party select)',
                      prefixIcon: Icon(Icons.location_on_outlined, size: 20),
                      border: OutlineInputBorder(),
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                  ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _shippingAddressCtrl,
                    maxLines: 2,
                    minLines: 1,
                    decoration: const InputDecoration(
                      labelText: 'Shipping Address (Auto-filled on party select)',
                      prefixIcon: Icon(Icons.local_shipping_outlined, size: 20),
                      border: OutlineInputBorder(),
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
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
                          onChanged: (_) => setState(() {}),
                          decoration: InputDecoration(
                            labelText: 'POS State (e.g. 27)',
                            helperText: _gstStateLabel(_posCtrl.text).isNotEmpty
                                ? 'GST State: ${_gstStateLabel(_posCtrl.text)}'
                                : null,
                            prefixIcon: const Icon(Icons.place, size: 20),
                            border: const OutlineInputBorder(),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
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

                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        flex: 3,
                        child: DropdownButtonFormField<String>(
                          value: _currencyCode,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Currency',
                            prefixIcon: Icon(Icons.currency_exchange_rounded, color: Color(0xFF4F46E5), size: 18),
                            border: OutlineInputBorder(),
                            contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 10),
                          ),
                          items: _supportedCurrencies.entries.map((e) {
                            return DropdownMenuItem<String>(
                              value: e.key,
                              child: Text('${e.value['name']}', style: const TextStyle(fontSize: 12)),
                            );
                          }).toList(),
                          onChanged: (val) {
                            if (val != null) _onCurrencyChanged(val);
                          },
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        flex: 2,
                        child: TextField(
                          controller: _exchangeRateCtrl,
                          readOnly: _currencyCode == 'INR',
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          onChanged: (_) => _onExchangeRateChanged(),
                          decoration: InputDecoration(
                            labelText: '1 $_currencyCode = ? INR',
                            border: const OutlineInputBorder(),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
                          ),
                        ),
                      ),
                    ],
                  ),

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
                            onTap: () => setState(() {
                              _activeProductSuggestIdx = idx;
                              _showPartySuggestions = false;
                            }),
                            onChanged: (_) => setState(() {
                              item.remove('product_id');
                              _activeProductSuggestIdx = idx;
                            }),
                            decoration: InputDecoration(
                              labelText: _isServiceMode ? 'Service (SAC) Name (Type to search)' : 'Product Name (Type to search)',
                              prefixIcon: const Icon(Icons.inventory_2_outlined, size: 18, color: Color(0xFF4F46E5)),
                              suffixIcon: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  if ((item['nameCtrl'] as TextEditingController).text.isNotEmpty)
                                    IconButton(
                                      icon: const Icon(Icons.clear_rounded, size: 17),
                                      onPressed: () => setState(() {
                                        (item['nameCtrl'] as TextEditingController).clear();
                                        item.remove('product_id');
                                        _activeProductSuggestIdx = idx;
                                      }),
                                    ),
                                  IconButton(
                                    icon: Icon(
                                      _activeProductSuggestIdx == idx ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down,
                                      size: 19,
                                    ),
                                    onPressed: () => setState(() {
                                      _activeProductSuggestIdx = _activeProductSuggestIdx == idx ? null : idx;
                                    }),
                                  ),
                                ],
                              ),
                              border: const OutlineInputBorder(),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                            ),
                          ),
                          if (_activeProductSuggestIdx == idx && _matchingProducts((item['nameCtrl'] as TextEditingController).text).isNotEmpty)
                            Container(
                              margin: const EdgeInsets.only(top: 4),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: const Color(0xFFCBD5E1)),
                                boxShadow: const [BoxShadow(color: Colors.black12, blurRadius: 6, offset: Offset(0, 2))],
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: _matchingProducts((item['nameCtrl'] as TextEditingController).text).map((prod) {
                                  final prodName = (prod['name'] ?? '').toString();
                                  final rawPrice = isPurchase
                                      ? (prod['purchase_price'] ?? prod['selling_price'] ?? prod['sales_price'] ?? 0)
                                      : (prod['selling_price'] ?? prod['sales_price'] ?? prod['purchase_price'] ?? 0);
                                  final rawPriceNum = double.tryParse('$rawPrice') ?? 0.0;
                                  final convertedPrice = _convertInrPrice(rawPriceNum);
                                  final gstVal = _closestGstRate(prod['gst_rate']);
                                  final stockVal = prod['current_stock'] ?? '';
                                  return ListTile(
                                    dense: true,
                                    visualDensity: VisualDensity.compact,
                                    leading: const Icon(Icons.shopping_bag_outlined, size: 17, color: Color(0xFF059669)),
                                    title: Text(prodName, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                                    subtitle: Text(
                                      '$_currSymbol${convertedPrice.toStringAsFixed(2)}${_currencyCode != 'INR' ? ' (₹$rawPriceNum)' : ''} • GST ${gstVal.toStringAsFixed(0)}%${stockVal.toString().isNotEmpty ? ' • Stock: $stockVal' : ''}',
                                      style: const TextStyle(fontSize: 11, color: Colors.black54),
                                    ),
                                    onTap: () {
                                      setState(() {
                                        item['product_id'] = prod['id'];
                                        item['unit_id'] = prod['unit_id'] ?? prod['primary_unit_id'];
                                        item['hsn_sac_code'] = prod['hsn_sac_code'];
                                        item['item_type'] = prod['item_type'] ?? (_isServiceMode ? 'service' : 'product');
                                        item['base_price_inr'] = rawPriceNum;
                                        (item['nameCtrl'] as TextEditingController).text = prodName;
                                        (item['rateCtrl'] as TextEditingController).text = convertedPrice.toStringAsFixed(2);
                                        item['gstRate'] = gstVal;
                                        _activeProductSuggestIdx = null;
                                      });
                                    },
                                  );
                                }).toList(),
                              ),
                            ),
                          if (_filteredUnits.isNotEmpty) ...[
                            const SizedBox(height: 6),
                            DropdownButtonFormField<int?>(
                              value: _filteredUnits.any((u) => u['id'] == item['unit_id']) ? item['unit_id'] as int? : null,
                              isExpanded: true,
                              decoration: const InputDecoration(
                                labelText: 'Unit',
                                border: OutlineInputBorder(),
                                contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                              ),
                              items: _filteredUnits.map((u) {
                                return DropdownMenuItem<int?>(
                                  value: u['id'] as int?,
                                  child: Text('${u['short_name']} (${u['name']})', style: const TextStyle(fontSize: 12)),
                                );
                              }).toList(),
                              onChanged: (val) => setState(() => item['unit_id'] = val),
                            ),
                          ],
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
                                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                  onChanged: (_) => setState(() {
                                    item.remove('base_price_inr');
                                  }),
                                  decoration: InputDecoration(
                                    labelText: 'Rate ($_currSymbol)',
                                    border: const OutlineInputBorder(),
                                    contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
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
                            Text('$_currSymbol${_subtotal.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Total GST Tax:', style: TextStyle(fontSize: 12)),
                            Text('$_currSymbol${_totalGst.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                          ],
                        ),
                        const Divider(height: 12),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Grand Total:', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                            Text(
                              '$_currSymbol${_grandTotal.toStringAsFixed(2)}',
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
          if (res.statusCode == 200 && res.bodyBytes.isNotEmpty && _isPdfBytes(res.bodyBytes)) {
            return res.bodyBytes;
          }
          if (res.body.startsWith('<!DOCTYPE') || res.body.startsWith('<html')) {
            throw Exception('Session expired or server returned HTML login page. Please sign in again.');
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
