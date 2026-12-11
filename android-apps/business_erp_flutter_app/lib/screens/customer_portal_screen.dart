import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/erp_api_service.dart';

class CustomerPortalLoginScreen extends StatefulWidget {
  const CustomerPortalLoginScreen({super.key});

  @override
  State<CustomerPortalLoginScreen> createState() => _CustomerPortalLoginScreenState();
}

class _CustomerPortalLoginScreenState extends State<CustomerPortalLoginScreen> {
  final _identCtrl = TextEditingController();
  final _codeCtrl = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _checkExistingSession();
  }

  Future<void> _checkExistingSession() async {
    final prefs = await SharedPreferences.getInstance();
    final savedToken = prefs.getString('customer_portal_token') ?? '';
    if (savedToken.isNotEmpty && mounted) {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => CustomerPortalDashboardScreen(customerToken: savedToken)),
      );
    }
  }

  Future<void> _login() async {
    final ident = _identCtrl.text.trim();
    final code = _codeCtrl.text.trim();
    if (ident.isEmpty || code.isEmpty) {
      setState(() => _error = 'Please enter your Email/Mobile and Invoice No or Party Code.');
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ErpMobileApiService.customerLogin(ident, code);
      if (res['status'] == 'success' && (res['token'] ?? '').toString().isNotEmpty) {
        final token = res['token'].toString();
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('customer_portal_token', token);
        if (!mounted) return;
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => CustomerPortalDashboardScreen(customerToken: token)),
        );
      } else {
        setState(() => _error = res['message']?.toString() ?? 'Invalid customer credentials.');
      }
    } catch (e) {
      setState(() => _error = 'Login error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void dispose() {
    _identCtrl.dispose();
    _codeCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Customer Portal Login'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Self-Service Customer Panel',
                  style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Color(0xFF1E293B)),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Sign in to view your invoices, download GST PDFs, pay online, and check payment receipts.',
                  style: TextStyle(fontSize: 13, color: Colors.black54),
                ),
                const SizedBox(height: 20),
                if (_error != null)
                  Container(
                    width: double.infinity,
                    margin: const EdgeInsets.only(bottom: 14),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEF2F2),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFFECACA)),
                    ),
                    child: Text(_error!, style: const TextStyle(color: Color(0xFFB91C1C), fontSize: 12, fontWeight: FontWeight.w600)),
                  ),
                TextField(
                  controller: _identCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Registered Email or Mobile *',
                    hintText: 'client@company.in or 98XXXXXXXX',
                    border: OutlineInputBorder(),
                    prefixIcon: Icon(Icons.person_outline),
                  ),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: _codeCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Invoice Number or Party Code *',
                    hintText: 'e.g. INV-2026-0001 or CLT-0001',
                    border: OutlineInputBorder(),
                    prefixIcon: Icon(Icons.receipt_long_outlined),
                  ),
                ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
                    onPressed: _loading ? null : _login,
                    icon: const Icon(Icons.login),
                    label: Text(_loading ? 'Signing In...' : 'Open Customer Dashboard'),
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

class CustomerPortalDashboardScreen extends StatefulWidget {
  final String customerToken;
  const CustomerPortalDashboardScreen({super.key, required this.customerToken});

  @override
  State<CustomerPortalDashboardScreen> createState() => _CustomerPortalDashboardScreenState();
}

class _CustomerPortalDashboardScreenState extends State<CustomerPortalDashboardScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabController;
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _customer = {};
  Map<String, dynamic> _business = {};
  Map<String, dynamic> _summary = {};
  List<dynamic> _invoices = [];
  List<dynamic> _payments = [];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _loadDashboard();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadDashboard() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ErpMobileApiService.getCustomerDashboard(widget.customerToken);
      if (res['status'] == 'success') {
        setState(() {
          _customer = Map<String, dynamic>.from(res['customer'] ?? {});
          _business = Map<String, dynamic>.from(res['business'] ?? {});
          _summary = Map<String, dynamic>.from(res['summary'] ?? {});
          _invoices = List<dynamic>.from(res['invoices'] ?? []);
          _payments = List<dynamic>.from(res['payments'] ?? []);
        });
      } else {
        setState(() => _error = res['message']?.toString() ?? 'Unable to load customer portal.');
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('customer_portal_token');
    if (!mounted) return;
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (_) => const CustomerPortalLoginScreen()),
    );
  }

  Future<void> _openExternalUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_customer['name']?.toString() ?? 'Customer Portal'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _loadDashboard),
          IconButton(icon: const Icon(Icons.logout), onPressed: _logout),
        ],
        bottom: TabBar(
          controller: _tabController,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white60,
          indicatorColor: const Color(0xFF10B981),
          tabs: [
            Tab(text: 'Invoices (${_invoices.length})'),
            Tab(text: 'Receipts (${_payments.length})'),
          ],
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _logout, child: const Text('Back to Login')),
                      ],
                    ),
                  ),
                )
              : Column(
                  children: [
                    Container(
                      width: double.infinity,
                      color: const Color(0xFFF8FAFC),
                      padding: const EdgeInsets.all(12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Seller: ${_business['business_name'] ?? 'Business'}',
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              _kpiBox('Billed', '₹${_summary['total_billed'] ?? 0}', const Color(0xFF1E293B)),
                              const SizedBox(width: 8),
                              _kpiBox('Paid', '₹${_summary['total_paid'] ?? 0}', const Color(0xFF059669)),
                              const SizedBox(width: 8),
                              _kpiBox('Due', '₹${_summary['balance_due'] ?? 0}', const Color(0xFFDC2626)),
                            ],
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: TabBarView(
                        controller: _tabController,
                        children: [
                          _buildInvoicesTab(),
                          _buildPaymentsTab(),
                        ],
                      ),
                    ),
                  ],
                ),
    );
  }

  Widget _kpiBox(String label, String val, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: const TextStyle(fontSize: 10, color: Colors.black54, fontWeight: FontWeight.bold)),
            const SizedBox(height: 2),
            Text(val, style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: color)),
          ],
        ),
      ),
    );
  }

  Widget _buildInvoicesTab() {
    if (_invoices.isEmpty) {
      return const Center(child: Text('No invoices found.'));
    }
    return RefreshIndicator(
      onRefresh: _loadDashboard,
      child: ListView.builder(
        padding: const EdgeInsets.all(12),
        itemCount: _invoices.length,
        itemBuilder: (ctx, i) {
          final inv = _invoices[i] as Map<String, dynamic>;
          final due = double.tryParse('${inv['balance_due']}') ?? 0.0;
          final payUrl = (inv['public_pay_url'] ?? '').toString();
          final pdfUrl = (inv['public_pdf_url'] ?? '').toString();
          return Card(
            margin: const EdgeInsets.only(bottom: 10),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(inv['document_number']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF4F46E5))),
                      Chip(label: Text((inv['payment_status'] ?? '').toString().toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold))),
                    ],
                  ),
                  Text('Total: ₹${inv['grand_total']}  •  Balance Due: ₹${inv['balance_due']}', style: const TextStyle(fontSize: 12)),
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      if (pdfUrl.isNotEmpty)
                        OutlinedButton.icon(
                          onPressed: () => _openExternalUrl(pdfUrl),
                          icon: const Icon(Icons.picture_as_pdf, size: 16),
                          label: const Text('PDF', style: TextStyle(fontSize: 12)),
                        ),
                      if (due > 0 && payUrl.isNotEmpty) ...[
                        const SizedBox(width: 8),
                        FilledButton.icon(
                          style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
                          onPressed: () => _openExternalUrl(payUrl),
                          icon: const Icon(Icons.bolt, size: 16),
                          label: const Text('Pay Online', style: TextStyle(fontSize: 12)),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildPaymentsTab() {
    if (_payments.isEmpty) {
      return const Center(child: Text('No payment receipts found.'));
    }
    return RefreshIndicator(
      onRefresh: _loadDashboard,
      child: ListView.builder(
        padding: const EdgeInsets.all(12),
        itemCount: _payments.length,
        itemBuilder: (ctx, i) {
          final p = _payments[i] as Map<String, dynamic>;
          final receiptUrl = (p['public_receipt_url'] ?? '').toString();
          return Card(
            margin: const EdgeInsets.only(bottom: 10),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            child: ListTile(
              title: Text('${p['payment_number'] ?? '#TXN'} • ₹${p['amount']}', style: const TextStyle(fontWeight: FontWeight.bold)),
              subtitle: Text(
                '${(p['payment_mode'] ?? '').toString().toUpperCase()} • ${p['gateway_transaction_id'] ?? p['gateway_order_id'] ?? 'Manual'}\nInvoice: ${p['invoice_number'] ?? 'On Account'} • Status: ${p['status'] ?? 'Success'}',
                style: const TextStyle(fontSize: 12),
              ),
              trailing: (p['status'] == 'Success' && receiptUrl.isNotEmpty)
                  ? IconButton(
                      icon: const Icon(Icons.receipt_long, color: Color(0xFF059669)),
                      onPressed: () => _openExternalUrl(receiptUrl),
                    )
                  : null,
            ),
          );
        },
      ),
    );
  }
}
