import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';
import '../services/theme_service.dart';
import 'invoices_and_payments_screen.dart';

class ServicesAndCrmScreen extends StatefulWidget {
  const ServicesAndCrmScreen({super.key});

  @override
  State<ServicesAndCrmScreen> createState() => _ServicesAndCrmScreenState();
}

class _ServicesAndCrmScreenState extends State<ServicesAndCrmScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;
  bool _loading = false;
  String? _error;

  // Services & AMC Data
  List<dynamic> _services = [];
  List<dynamic> _serviceInvoices = [];
  List<dynamic> _amcContracts = [];
  List<dynamic> _visits = [];
  List<dynamic> _parties = [];
  Map<String, dynamic> _amcMetrics = {};

  // CRM Data
  List<dynamic> _leads = [];
  List<dynamic> _activities = [];
  Map<String, dynamic> _crmMetrics = {};

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 5, vsync: this);
    _loadAllData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadAllData() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait([
        ErpMobileApiService.getServicesAndAmc(),
        ErpMobileApiService.getCrmData(),
        ErpMobileApiService.getInvoices('sales_invoice'),
        ErpMobileApiService.getInvoices('proforma_invoice'),
        ErpMobileApiService.getInvoices('quotation'),
      ]);
      final srvRes = results[0];
      final crmRes = results[1];

      if (mounted) {
        setState(() {
          if (srvRes['status'] == 'success') {
            _services = srvRes['services'] ?? [];
            _amcContracts = srvRes['amc_contracts'] ?? [];
            _visits = srvRes['visits'] ?? [];
            _parties = srvRes['parties'] ?? [];
            _amcMetrics = srvRes['metrics'] ?? {};
          }
          final combined = [
            ...List<dynamic>.from(results[2]['invoices'] ?? []),
            ...List<dynamic>.from(results[3]['invoices'] ?? []),
            ...List<dynamic>.from(results[4]['invoices'] ?? []),
          ];
          _serviceInvoices = combined.where((inv) {
            final items = (inv['items'] as List?) ?? [];
            return items.any((it) => (it['item_type'] ?? '').toString().toLowerCase() == 'service');
          }).toList();
          if (crmRes['status'] == 'success') {
            _leads = crmRes['leads'] ?? [];
            _activities = crmRes['activities'] ?? [];
            _crmMetrics = crmRes['metrics'] ?? {};
          }
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = 'Failed to load services & CRM data: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final primaryColor = ThemeService.currentTheme.primaryColor;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Services, AMC & CRM', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Refresh',
            onPressed: _loading ? null : _loadAllData,
          ),
        ],
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          labelColor: primaryColor,
          indicatorColor: primaryColor,
          tabAlignment: TabAlignment.start,
          tabs: const [
            Tab(icon: Icon(Icons.design_services_rounded, size: 20), text: 'Services Catalog'),
            Tab(icon: Icon(Icons.receipt_long_rounded, size: 20), text: 'Service Invoice (SAC)'),
            Tab(icon: Icon(Icons.handshake_rounded, size: 20), text: 'AMC Contracts'),
            Tab(icon: Icon(Icons.build_circle_rounded, size: 20), text: 'Service Visits'),
            Tab(icon: Icon(Icons.leaderboard_rounded, size: 20), text: 'CRM Pipeline'),
          ],
        ),
      ),
      body: _loading
          ? Center(child: CircularProgressIndicator(color: primaryColor))
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.error_outline_rounded, size: 48, color: Colors.red),
                        const SizedBox(height: 12),
                        Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
                        const SizedBox(height: 16),
                        FilledButton(onPressed: _loadAllData, child: const Text('Try Again')),
                      ],
                    ),
                  ),
                )
              : TabBarView(
                  controller: _tabController,
                  children: [
                    _buildServicesTab(primaryColor),
                    _buildServiceInvoicesTab(primaryColor),
                    _buildAmcTab(primaryColor),
                    _buildVisitsTab(primaryColor),
                    _buildCrmTab(primaryColor),
                  ],
                ),
      floatingActionButton: FloatingActionButton(
        backgroundColor: primaryColor,
        onPressed: _showQuickAddModal,
        child: const Icon(Icons.add, color: Colors.white),
      ),
    );
  }

  void _openCreateServiceInvoice([String docType = 'service_invoice', String docTitle = 'Service Invoice (SAC)']) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => CreateInvoiceSheet(
        docType: docType,
        docTitle: docTitle,
        onCreated: _loadAllData,
      ),
    );
  }

  Widget _buildServiceInvoicesTab(Color primaryColor) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 12, 6),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFFD97706)),
                onPressed: () => _openCreateServiceInvoice('service_invoice', 'Service Invoice (SAC)'),
                icon: const Icon(Icons.add_circle_outline, size: 17),
                label: const Text('Service Invoice', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
              ),
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF7C3AED)),
                onPressed: () => _openCreateServiceInvoice('service_proforma', 'Service Proforma (SAC)'),
                icon: const Icon(Icons.description_outlined, size: 17),
                label: const Text('Proforma', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
              ),
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0284C7)),
                onPressed: () => _openCreateServiceInvoice('service_quotation', 'Service Quotation (SAC)'),
                icon: const Icon(Icons.request_quote_outlined, size: 17),
                label: const Text('Quotation', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
        ),
        Expanded(
          child: _serviceInvoices.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.receipt_long_rounded, size: 54, color: Colors.grey.shade400),
                      const SizedBox(height: 12),
                      const Text('No Service Invoices (SAC) yet', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                      const SizedBox(height: 4),
                      const Text('Tap Create Service Invoice (SAC) above', style: TextStyle(color: Colors.black54, fontSize: 12)),
                    ],
                  ),
                )
              : ListView.builder(
                  padding: const EdgeInsets.all(12),
                  itemCount: _serviceInvoices.length,
                  itemBuilder: (ctx, i) {
                    final inv = _serviceInvoices[i];
                    final docNum = inv['document_number'] ?? 'SVC-${inv['id']}';
                    final party = inv['party']?['name'] ?? inv['party_name'] ?? 'Customer';
                    final total = inv['grand_total'] ?? 0;
                    final curr = (inv['currency_code'] ?? 'INR').toString().toUpperCase();
                    final status = (inv['payment_status'] ?? 'unpaid').toString().toUpperCase();
                    final isPaid = status == 'PAID';
                    return Card(
                      elevation: 0,
                      margin: const EdgeInsets.only(bottom: 10),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                        side: BorderSide(color: Colors.grey.shade200),
                      ),
                      child: ListTile(
                        leading: CircleAvatar(
                          backgroundColor: const Color(0xFFFEF3C7),
                          child: const Icon(Icons.engineering_rounded, color: Color(0xFFD97706)),
                        ),
                        title: Text('$docNum • $party', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                        subtitle: Text('${inv['document_date'] ?? ''} • $curr $total', style: const TextStyle(fontSize: 12)),
                        trailing: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: isPaid ? Colors.green.shade50 : Colors.amber.shade50,
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: isPaid ? Colors.green.shade300 : Colors.amber.shade300),
                          ),
                          child: Text(
                            status,
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: isPaid ? Colors.green.shade800 : Colors.amber.shade900,
                            ),
                          ),
                        ),
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // 1. Services Catalog Tab
  // ---------------------------------------------------------------------------
  Widget _buildServicesTab(Color primaryColor) {
    if (_services.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.miscellaneous_services_rounded, size: 54, color: Colors.grey.shade400),
            const SizedBox(height: 12),
            const Text('No services in catalog yet', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            const SizedBox(height: 6),
            const Text('Tap the + button to add your first service', style: TextStyle(color: Colors.black54, fontSize: 12)),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(12),
      itemCount: _services.length,
      itemBuilder: (ctx, i) {
        final s = _services[i];
        final price = s['price'] != null ? '₹${double.tryParse(s['price'].toString())?.toStringAsFixed(2) ?? s['price']}' : '₹0.00';
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: primaryColor.withOpacity(0.12),
              child: Icon(Icons.construction_rounded, color: primaryColor),
            ),
            title: Text(s['service_name'] ?? 'Service', style: const TextStyle(fontWeight: FontWeight.bold)),
            subtitle: Text(
              'SAC: ${s['sac_code'] ?? '9987'} • ${s['category'] ?? 'General'} • ${s['billing_type'] ?? 'one_time'}',
              style: const TextStyle(fontSize: 11),
            ),
            trailing: Text(price, style: TextStyle(fontWeight: FontWeight.bold, color: primaryColor, fontSize: 14)),
          ),
        );
      },
    );
  }

  // ---------------------------------------------------------------------------
  // 2. AMC Contracts Tab
  // ---------------------------------------------------------------------------
  Widget _buildAmcTab(Color primaryColor) {
    return Column(
      children: [
        // KPI Strip
        Container(
          margin: const EdgeInsets.all(12),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: primaryColor.withOpacity(0.08),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: primaryColor.withOpacity(0.2)),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _metricTile('Active AMCs', '${_amcMetrics['active_amcs'] ?? _amcContracts.length}', Icons.check_circle_rounded, Colors.green),
              _metricTile('AMC Value', '₹${(_amcMetrics['total_amc_value'] ?? 0)}', Icons.currency_rupee_rounded, primaryColor),
              _metricTile('Expiring Soon', '${_amcMetrics['expiring_soon'] ?? 0}', Icons.alarm_rounded, Colors.amber.shade800),
            ],
          ),
        ),
        Expanded(
          child: _amcContracts.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.handshake_outlined, size: 54, color: Colors.grey.shade400),
                      const SizedBox(height: 12),
                      const Text('No AMC contracts recorded', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                      const SizedBox(height: 6),
                      const Text('Tap + to create your first Annual Maintenance Contract', style: TextStyle(color: Colors.black54, fontSize: 12)),
                    ],
                  ),
                )
              : ListView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  itemCount: _amcContracts.length,
                  itemBuilder: (ctx, i) {
                    final c = _amcContracts[i];
                    final party = c['party']?['name'] ?? 'Client';
                    final contractNo = c['contract_number'] ?? 'AMC';
                    final total = c['total_amount'] != null ? '₹${c['total_amount']}' : '₹0';
                    final visits = '${c['visits_completed'] ?? 0}/${c['visits_per_year'] ?? 1} visits';
                    final status = (c['status'] ?? 'active').toString().toUpperCase();
                    final isActive = status == 'ACTIVE';

                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(contractNo, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: Color(0xFF4F46E5))),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: isActive ? Colors.green.shade50 : Colors.red.shade50,
                                    borderRadius: BorderRadius.circular(6),
                                    border: Border.all(color: isActive ? Colors.green.shade200 : Colors.red.shade200),
                                  ),
                                  child: Text(status, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: isActive ? Colors.green.shade800 : Colors.red.shade800)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(c['title'] ?? 'AMC Agreement', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                            Text('Client: $party', style: const TextStyle(fontSize: 12, color: Colors.black87)),
                            const SizedBox(height: 8),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text('Period: ${c['start_date'] ?? ''} to ${c['end_date'] ?? ''}', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                                Text(total, style: TextStyle(fontWeight: FontWeight.bold, color: primaryColor, fontSize: 14)),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text('Progress: $visits completed', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                          ],
                        ),
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // 3. Service Visits & Tickets Tab
  // ---------------------------------------------------------------------------
  Widget _buildVisitsTab(Color primaryColor) {
    if (_visits.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.build_circle_outlined, size: 54, color: Colors.grey.shade400),
            const SizedBox(height: 12),
            const Text('No service tickets logged', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            const SizedBox(height: 6),
            const Text('Log engineer visits and customer tickets here', style: TextStyle(color: Colors.black54, fontSize: 12)),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(12),
      itemCount: _visits.length,
      itemBuilder: (ctx, i) {
        final v = _visits[i];
        final ticket = v['ticket_number'] ?? 'TKT';
        final status = (v['status'] ?? 'scheduled').toString().toUpperCase();
        final party = v['party']?['name'] ?? 'Client';
        final tech = v['assigned_technician'] ?? 'Unassigned';

        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: status == 'COMPLETED' ? Colors.green.shade50 : Colors.blue.shade50,
              child: Icon(status == 'COMPLETED' ? Icons.check_rounded : Icons.pending_actions_rounded, color: status == 'COMPLETED' ? Colors.green : Colors.blue),
            ),
            title: Text(ticket, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
            subtitle: Text('$party • Tech: $tech\n${v['issue_description'] ?? ''}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11)),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(status, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: status == 'COMPLETED' ? Colors.green : Colors.orange.shade800)),
                Text(v['service_date'] ?? '', style: const TextStyle(fontSize: 10, color: Colors.black45)),
              ],
            ),
          ),
        );
      },
    );
  }

  // ---------------------------------------------------------------------------
  // 4. CRM Pipeline & Leads Tab
  // ---------------------------------------------------------------------------
  Widget _buildCrmTab(Color primaryColor) {
    return Column(
      children: [
        // CRM KPI Strip
        Container(
          margin: const EdgeInsets.all(12),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.amber.shade50,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.amber.shade200),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _metricTile('Active Leads', '${_crmMetrics['active_leads'] ?? _leads.length}', Icons.groups_rounded, Colors.indigo),
              _metricTile('Pipeline', '₹${_crmMetrics['pipeline_value'] ?? 0}', Icons.trending_up_rounded, Colors.amber.shade900),
              _metricTile('Won Deals', '₹${_crmMetrics['won_value'] ?? 0}', Icons.verified_rounded, Colors.green),
            ],
          ),
        ),
        Expanded(
          child: _leads.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.leaderboard_outlined, size: 54, color: Colors.grey.shade400),
                      const SizedBox(height: 12),
                      const Text('No CRM leads found', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                      const SizedBox(height: 6),
                      const Text('Add potential clients, inquiries and follow-ups', style: TextStyle(color: Colors.black54, fontSize: 12)),
                    ],
                  ),
                )
              : ListView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  itemCount: _leads.length,
                  itemBuilder: (ctx, i) {
                    final lead = _leads[i];
                    final name = lead['lead_name'] ?? 'Lead';
                    final company = lead['company_name'] ?? '';
                    final stage = (lead['stage'] ?? 'new').toString();
                    final val = lead['estimated_value'] != null ? '₹${lead['estimated_value']}' : '₹0';
                    final phone = lead['phone'] ?? '';

                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(name, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                                _stageBadge(stage),
                              ],
                            ),
                            if (company.isNotEmpty) Text(company, style: const TextStyle(fontSize: 12, color: Colors.black87)),
                            const SizedBox(height: 6),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(phone.isNotEmpty ? '📞 $phone' : 'No phone', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                                Text(val, style: TextStyle(fontWeight: FontWeight.bold, color: primaryColor, fontSize: 14)),
                              ],
                            ),
                            const Divider(height: 16),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.end,
                              children: [
                                const Text('Move to: ', style: TextStyle(fontSize: 11, color: Colors.black45)),
                                const SizedBox(width: 4),
                                _quickStageButton(lead['id'], 'proposal', 'Proposal'),
                                const SizedBox(width: 4),
                                _quickStageButton(lead['id'], 'negotiation', 'Negotiation'),
                                const SizedBox(width: 4),
                                _quickStageButton(lead['id'], 'won', 'Won', isWon: true),
                              ],
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _quickStageButton(int leadId, String stage, String label, {bool isWon = false}) {
    return InkWell(
      onTap: () async {
        await ErpMobileApiService.updateLeadStage(leadId, stage);
        _loadAllData();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: isWon ? Colors.green.shade50 : Colors.grey.shade100,
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: isWon ? Colors.green.shade300 : Colors.grey.shade300),
        ),
        child: Text(label, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: isWon ? Colors.green.shade900 : Colors.black87)),
      ),
    );
  }

  Widget _stageBadge(String stage) {
    Color bg = Colors.grey.shade100;
    Color text = Colors.grey.shade800;

    switch (stage.toLowerCase()) {
      case 'new':
        bg = Colors.blue.shade50;
        text = Colors.blue.shade800;
        break;
      case 'contacted':
        bg = Colors.cyan.shade50;
        text = Colors.cyan.shade800;
        break;
      case 'proposal':
        bg = Colors.amber.shade50;
        text = Colors.amber.shade900;
        break;
      case 'negotiation':
        bg = Colors.orange.shade50;
        text = Colors.orange.shade900;
        break;
      case 'won':
        bg = Colors.green.shade50;
        text = Colors.green.shade800;
        break;
      case 'lost':
        bg = Colors.red.shade50;
        text = Colors.red.shade800;
        break;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(stage.toUpperCase(), style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: text)),
    );
  }

  Widget _metricTile(String label, String value, IconData icon, Color color) {
    return Column(
      children: [
        Icon(icon, color: color, size: 22),
        const SizedBox(height: 4),
        Text(value, style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: color)),
        Text(label, style: const TextStyle(fontSize: 10, color: Colors.black54)),
      ],
    );
  }

  void _showQuickAddModal() {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Add New Entry', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
              const SizedBox(height: 14),
              ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFFEF3C7), child: Icon(Icons.engineering_rounded, color: Color(0xFFD97706))),
                title: const Text('Create Service Invoice (SAC)', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Generate GST service bill with SAC & service units', style: TextStyle(fontSize: 11)),
                onTap: () {
                  Navigator.pop(ctx);
                  _openCreateServiceInvoice();
                },
              ),
              ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFEEF2FF), child: Icon(Icons.design_services, color: Color(0xFF4F46E5))),
                title: const Text('New Service in Catalog', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Add repair, labor, consulting or recurring service', style: TextStyle(fontSize: 11)),
                onTap: () {
                  Navigator.pop(ctx);
                  _showCreateServiceDialog();
                },
              ),
              ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFECFDF5), child: Icon(Icons.handshake, color: Color(0xFF059669))),
                title: const Text('New AMC Contract', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Create annual maintenance agreement for client', style: TextStyle(fontSize: 11)),
                onTap: () {
                  Navigator.pop(ctx);
                  _showCreateAmcDialog();
                },
              ),
              ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFFFFBEB), child: Icon(Icons.leaderboard, color: Color(0xFFD97706))),
                title: const Text('New CRM Lead / Inquiry', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Capture new prospect and deal value', style: TextStyle(fontSize: 11)),
                onTap: () {
                  Navigator.pop(ctx);
                  _showCreateLeadDialog();
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showCreateServiceDialog() {
    final nameCtrl = TextEditingController();
    final priceCtrl = TextEditingController();
    final sacCtrl = TextEditingController(text: '9987');
    String billing = 'one_time';

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text('Add Service to Catalog'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Service Name (e.g. AC Servicing)', border: OutlineInputBorder())),
              const SizedBox(height: 10),
              TextField(controller: priceCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Base Price (₹)', border: OutlineInputBorder())),
              const SizedBox(height: 10),
              TextField(controller: sacCtrl, decoration: const InputDecoration(labelText: 'SAC Code', border: OutlineInputBorder())),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              onPressed: () async {
                if (nameCtrl.text.trim().isEmpty) return;
                await ErpMobileApiService.createService({
                  'service_name': nameCtrl.text.trim(),
                  'sac_code': sacCtrl.text.trim(),
                  'category': 'Maintenance',
                  'billing_type': billing,
                  'price': double.tryParse(priceCtrl.text) ?? 0,
                  'gst_rate': 18,
                });
                if (ctx.mounted) Navigator.pop(ctx);
                _loadAllData();
              },
              child: const Text('Save Service'),
            ),
          ],
        ),
      ),
    );
  }

  void _showCreateAmcDialog() {
    final titleCtrl = TextEditingController();
    final valCtrl = TextEditingController();
    final visitsCtrl = TextEditingController(text: '4');
    int? selectedPartyId = _parties.isNotEmpty ? _parties.first['id'] : null;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text('Create AMC Contract'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (_parties.isNotEmpty)
                  DropdownButtonFormField<int>(
                    value: selectedPartyId,
                    decoration: const InputDecoration(labelText: 'Client', border: OutlineInputBorder()),
                    items: _parties.map<DropdownMenuItem<int>>((p) => DropdownMenuItem<int>(value: p['id'], child: Text(p['name'] ?? 'Client'))).toList(),
                    onChanged: (val) => setDialogState(() => selectedPartyId = val),
                  ),
                const SizedBox(height: 10),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Contract Title', border: OutlineInputBorder())),
                const SizedBox(height: 10),
                TextField(controller: valCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Contract Value (₹)', border: OutlineInputBorder())),
                const SizedBox(height: 10),
                TextField(controller: visitsCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Visits Per Year', border: OutlineInputBorder())),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              onPressed: () async {
                if (titleCtrl.text.trim().isEmpty || selectedPartyId == null) return;
                final now = DateTime.now();
                final end = now.add(const Duration(days: 365));
                await ErpMobileApiService.createAmcContract({
                  'party_id': selectedPartyId,
                  'title': titleCtrl.text.trim(),
                  'contract_type': 'Comprehensive',
                  'start_date': now.toIso8601String().substring(0, 10),
                  'end_date': end.toIso8601String().substring(0, 10),
                  'contract_value': double.tryParse(valCtrl.text) ?? 0,
                  'billing_frequency': 'annually',
                  'visits_per_year': int.tryParse(visitsCtrl.text) ?? 4,
                });
                if (ctx.mounted) Navigator.pop(ctx);
                _loadAllData();
              },
              child: const Text('Save AMC'),
            ),
          ],
        ),
      ),
    );
  }

  void _showCreateLeadDialog() {
    final nameCtrl = TextEditingController();
    final companyCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final valCtrl = TextEditingController();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Add CRM Lead'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Contact Person', border: OutlineInputBorder())),
              const SizedBox(height: 10),
              TextField(controller: companyCtrl, decoration: const InputDecoration(labelText: 'Company Name', border: OutlineInputBorder())),
              const SizedBox(height: 10),
              TextField(controller: phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Phone Number', border: OutlineInputBorder())),
              const SizedBox(height: 10),
              TextField(controller: valCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Deal Value (₹)', border: OutlineInputBorder())),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          FilledButton(
            onPressed: () async {
              if (nameCtrl.text.trim().isEmpty) return;
              await ErpMobileApiService.createCrmLead({
                'lead_name': nameCtrl.text.trim(),
                'company_name': companyCtrl.text.trim(),
                'phone': phoneCtrl.text.trim(),
                'lead_source': 'Mobile App',
                'priority': 'hot',
                'estimated_value': double.tryParse(valCtrl.text) ?? 0,
              });
              if (ctx.mounted) Navigator.pop(ctx);
              _loadAllData();
            },
            child: const Text('Save Lead'),
          ),
        ],
      ),
    );
  }
}
