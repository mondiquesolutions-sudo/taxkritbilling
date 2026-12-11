import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// ============================================================================
/// TAXKRIT SAAS — DEDICATED SUPERADMIN ANDROID APPLICATION
/// Strictly Isolated Portal: SuperAdmin can ONLY access the 6 SaaS Master Modules:
///   1. License Management (Activate, Suspend, Revoke, Renew, Re-key, Reset Device IDs)
///   2. License Automatic Generator (Auto-generate VYPR-XXXX-XXXX-XXXX-XXXX & bind)
///   3. Create Subscription Plan (Define validity, device limits, branch limits, pricing)
///   4. Payment Gateway (7 Indian Gateways + NEFT/RTGS/IMPS)
///   5. Mail Configuration (SMTP Server & Test Mail Dispatch)
///   6. Business User Profile (Create/Edit Tenant GSTIN, FSSAI, DUNS, IEC, PAN, CIN & Admin User)
/// No Business ERP, Invoice, Inventory, or Client/Vendor switch-over is allowed.
/// ============================================================================
void main() {
  runApp(const SuperAdminLicenseApp());
}

class SuperAdminLicenseApp extends StatelessWidget {
  const SuperAdminLicenseApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'TaxKrit SuperAdmin Console',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFFE11D48),
          brightness: Brightness.dark,
        ),
        scaffoldBackgroundColor: const Color(0xFF090D16),
        useMaterial3: true,
      ),
      home: const SuperAdminAuthGate(),
    );
  }
}

class SuperAdminApi {
  static const String baseUrl = 'http://10.0.2.2:8000/api/v1';

  static Future<Map<String, String>> headers() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('superadmin_token') ?? '';
    return {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      if (token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }
}

class SuperAdminAuthGate extends StatefulWidget {
  const SuperAdminAuthGate({super.key});

  @override
  State<SuperAdminAuthGate> createState() => _SuperAdminAuthGateState();
}

class _SuperAdminAuthGateState extends State<SuperAdminAuthGate> {
  Map<String, dynamic>? _adminUser;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString('superadmin_user');
    if (raw != null) {
      final decoded = jsonDecode(raw);
      if (decoded['role'] == 'superadmin') {
        setState(() {
          _adminUser = decoded;
          _loading = false;
        });
        return;
      }
    }
    setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (_adminUser == null) {
      return SuperAdminLoginScreen(
        onLoggedIn: (user) => setState(() => _adminUser = user),
      );
    }
    return SuperAdminSixModuleConsole(
      user: _adminUser!,
      onLogout: () async {
        final prefs = await SharedPreferences.getInstance();
        await prefs.clear();
        setState(() => _adminUser = null);
      },
    );
  }
}

/// ============================================================================
/// STRICTLY ISOLATED SUPERADMIN LOGIN SCREEN
/// ============================================================================
class SuperAdminLoginScreen extends StatefulWidget {
  final ValueChanged<Map<String, dynamic>> onLoggedIn;
  const SuperAdminLoginScreen({super.key, required this.onLoggedIn});

  @override
  State<SuperAdminLoginScreen> createState() => _SuperAdminLoginScreenState();
}

class _SuperAdminLoginScreenState extends State<SuperAdminLoginScreen> {
  final _emailCtrl = TextEditingController(text: 'care.mondique@gmail.com');
  final _passCtrl = TextEditingController(text: 'Adminsuper@123');
  bool _busy = false;
  String? _error;

  Future<void> _login() async {
    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final res = await http.post(
        Uri.parse('${SuperAdminApi.baseUrl}/superadmin/auth/login'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({
          'email': _emailCtrl.text.trim(),
          'password': _passCtrl.text,
          'device_name': 'SuperAdmin-Android-Console',
        }),
      );

      final body = jsonDecode(res.body);
      if (res.statusCode == 200 && body['user']?['role'] == 'superadmin') {
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('superadmin_token', body['token']);
        await prefs.setString('superadmin_user', jsonEncode(body['user']));
        widget.onLoggedIn(body['user']);
      } else {
        setState(() => _error = body['message'] ?? 'Access denied. SuperAdmin only.');
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Card(
            color: const Color(0xFF111827),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
              side: const BorderSide(color: Color(0xFF9F1239)),
            ),
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFE11D48).withOpacity(0.2),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: const Icon(Icons.shield_rounded, size: 42, color: Color(0xFFFB7185)),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'SUPERADMIN MASTER PORTAL',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, letterSpacing: 1.1),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Restricted to 6 SaaS Modules: License Mgmt • Auto Generator • Plans • Payment Gateways • Mail Config (SMTP) • Business User Profiles',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 11, color: Colors.white60),
                  ),
                  const SizedBox(height: 20),
                  if (_error != null)
                    Container(
                      padding: const EdgeInsets.all(10),
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: Colors.red.shade900.withOpacity(0.5),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(_error!, style: const TextStyle(color: Colors.redAccent, fontSize: 12)),
                    ),
                  TextField(
                    controller: _emailCtrl,
                    decoration: const InputDecoration(
                      labelText: 'SuperAdmin Email',
                      prefixIcon: Icon(Icons.admin_panel_settings),
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _passCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Master Password',
                      prefixIcon: Icon(Icons.lock),
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 18),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: FilledButton.icon(
                      style: FilledButton.styleFrom(backgroundColor: const Color(0xFFE11D48)),
                      onPressed: _busy ? null : _login,
                      icon: const Icon(Icons.login),
                      label: Text(_busy ? 'VERIFYING...' : 'SIGN IN TO SUPERADMIN'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// ============================================================================
/// 6-MODULE SUPERADMIN CONSOLE
/// ============================================================================
class SuperAdminSixModuleConsole extends StatefulWidget {
  final Map<String, dynamic> user;
  final VoidCallback onLogout;

  const SuperAdminSixModuleConsole({
    super.key,
    required this.user,
    required this.onLogout,
  });

  @override
  State<SuperAdminSixModuleConsole> createState() => _SuperAdminSixModuleConsoleState();
}

class _SuperAdminSixModuleConsoleState extends State<SuperAdminSixModuleConsole> {
  int _tabIndex = 0;
  bool _loading = true;

  Map<String, dynamic> _stats = {};
  List<dynamic> _businesses = [];
  List<dynamic> _plans = [];
  List<dynamic> _gateways = [];
  Map<String, dynamic> _mailConfig = {};
  String _sampleLicenseKey = 'VYPR-AUTO-XXXX-XXXX-XXXX';

  @override
  void initState() {
    super.initState();
    _fetchAllModules();
  }

  Future<void> _fetchAllModules() async {
    setState(() => _loading = true);
    try {
      final res = await http.get(
        Uri.parse('${SuperAdminApi.baseUrl}/superadmin/tenants'),
        headers: await SuperAdminApi.headers(),
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        setState(() {
          _stats = data['stats'] ?? {};
          _businesses = data['businesses'] ?? [];
          _plans = data['plans'] ?? [];
          _gateways = data['gateways'] ?? [];
          _mailConfig = data['mail_config'] ?? {};
          _sampleLicenseKey = data['sample_license_key'] ?? 'VYPR-AUTO-2026-KEY1-9999';
        });
      }
    } catch (_) {}
    setState(() => _loading = false);
  }

  void _showSnack(String msg) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      _buildModule1LicenseManagement(),
      _buildModule2LicenseAutoGenerator(),
      _buildModule3CreateSubscriptionPlan(),
      _buildModule4PaymentGateways(),
      _buildModule5MailConfiguration(),
      _buildModule6BusinessUserProfiles(),
    ];

    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF111827),
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('TaxKrit SuperAdmin', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
            Text(
              '6 Restricted Modules Only • ${widget.user['email']}',
              style: const TextStyle(fontSize: 10, color: Color(0xFFFB7185)),
            ),
          ],
        ),
        actions: [
          IconButton(onPressed: _fetchAllModules, icon: const Icon(Icons.refresh)),
          IconButton(onPressed: widget.onLogout, icon: const Icon(Icons.logout, color: Colors.redAccent)),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : pages[_tabIndex],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tabIndex,
        onDestinationSelected: (idx) => setState(() => _tabIndex = idx),
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        destinations: const [
          NavigationDestination(icon: Icon(Icons.vpn_key), label: '1. Licenses'),
          NavigationDestination(icon: Icon(Icons.auto_fix_high), label: '2. Auto Key'),
          NavigationDestination(icon: Icon(Icons.workspace_premium), label: '3. Plans'),
          NavigationDestination(icon: Icon(Icons.account_balance_wallet), label: '4. Gateways'),
          NavigationDestination(icon: Icon(Icons.mark_email_read), label: '5. Mail SMTP'),
          NavigationDestination(icon: Icon(Icons.business), label: '6. Profiles'),
        ],
      ),
    );
  }

  /// ==========================================================================
  /// MODULE 1: LICENSE MANAGEMENT
  /// ==========================================================================
  Widget _buildModule1LicenseManagement() {
    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        Row(
          children: [
            _kpiTile('Businesses', '${_stats['total_businesses'] ?? _businesses.length}', Colors.blue),
            const SizedBox(width: 8),
            _kpiTile('Active Keys', '${_stats['active_licenses'] ?? 0}', Colors.green),
            const SizedBox(width: 8),
            _kpiTile('Gateways', '${_stats['active_gateways'] ?? 0}/8', Colors.amber),
          ],
        ),
        const SizedBox(height: 14),
        const Text(
          '1. LICENSE MANAGEMENT (ACTIVATE / SUSPEND / RENEW / RE-KEY)',
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white70),
        ),
        const SizedBox(height: 8),
        ..._businesses.expand((biz) {
          final List<dynamic> licenses = biz['licenses'] ?? [];
          return licenses.map((lic) => Card(
                color: const Color(0xFF111827),
                margin: const EdgeInsets.only(bottom: 10),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              biz['legal_name'] ?? '',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                            ),
                          ),
                          Chip(
                            label: Text(
                              (lic['status'] ?? 'active').toString().toUpperCase(),
                              style: const TextStyle(fontSize: 10),
                            ),
                          ),
                        ],
                      ),
                      SelectableText(
                        lic['license_key'] ?? '',
                        style: const TextStyle(
                          fontFamily: 'monospace',
                          color: Colors.amberAccent,
                          fontWeight: FontWeight.bold,
                          fontSize: 13,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'GSTIN: ${biz['gstin'] ?? 'N/A'} • Expires: ${lic['expires_at'] ?? 'N/A'}',
                        style: const TextStyle(fontSize: 11, color: Colors.white60),
                      ),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: [
                          _licenseActionBtn(lic['id'], 'activate', 'Activate', Colors.green),
                          _licenseActionBtn(lic['id'], 'renew', '+365d Renew', Colors.blue),
                          _licenseActionBtn(lic['id'], 'regenerate_key', 'Auto Re-Key', Colors.purple),
                          _licenseActionBtn(lic['id'], 'suspend', 'Suspend', Colors.orange),
                          _licenseActionBtn(lic['id'], 'revoke', 'Revoke', Colors.red),
                          _licenseActionBtn(lic['id'], 'reset_devices', 'Reset Android IDs', Colors.teal),
                        ],
                      ),
                    ],
                  ),
                ),
              ));
        }),
      ],
    );
  }

  Widget _licenseActionBtn(int licenseId, String action, String label, Color color) {
    return OutlinedButton(
      style: OutlinedButton.styleFrom(
        foregroundColor: color,
        side: BorderSide(color: color.withOpacity(0.5)),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        minimumSize: const Size(0, 30),
      ),
      onPressed: () async {
        final res = await http.post(
          Uri.parse('${SuperAdminApi.baseUrl}/superadmin/licenses/$licenseId/action'),
          headers: await SuperAdminApi.headers(),
          body: jsonEncode({'action': action, 'extend_days': 365}),
        );
        if (res.statusCode == 200) {
          final body = jsonDecode(res.body);
          _showSnack(body['message'] ?? 'License updated');
          _fetchAllModules();
        }
      },
      child: Text(label, style: const TextStyle(fontSize: 11)),
    );
  }

  /// ==========================================================================
  /// MODULE 2: LICENSE AUTOMATIC GENERATOR
  /// ==========================================================================
  Widget _buildModule2LicenseAutoGenerator() {
    int? selectedBizId = _businesses.isNotEmpty ? _businesses.first['id'] : null;
    int? selectedPlanId = _plans.isNotEmpty ? _plans.first['id'] : null;
    final daysCtrl = TextEditingController(text: '365');
    bool sendAlert = true;

    return StatefulBuilder(
      builder: (context, setLocalState) {
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              color: const Color(0xFF111827),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      '2. AUTOMATIC LICENSE KEY GENERATOR',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFFFB7185)),
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Cryptographically generate VYPR-XXXX-XXXX-XXXX-XXXX keys and bind them to any Business User Profile.',
                      style: TextStyle(fontSize: 12, color: Colors.white60),
                    ),
                    const SizedBox(height: 14),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.black54,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: Colors.amber.withOpacity(0.5)),
                      ),
                      child: Column(
                        children: [
                          const Text('NEXT AUTO-GENERATED KEY PREVIEW', style: TextStyle(fontSize: 10, color: Colors.white54)),
                          const SizedBox(height: 4),
                          SelectableText(
                            _sampleLicenseKey,
                            style: const TextStyle(
                              fontFamily: 'monospace',
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                              color: Colors.amberAccent,
                            ),
                          ),
                          TextButton.icon(
                            onPressed: () async {
                              final res = await http.get(
                                Uri.parse('${SuperAdminApi.baseUrl}/superadmin/licenses/preview-key'),
                                headers: await SuperAdminApi.headers(),
                              );
                              if (res.statusCode == 200) {
                                final body = jsonDecode(res.body);
                                setState(() => _sampleLicenseKey = body['license_key']);
                              }
                            },
                            icon: const Icon(Icons.casino, size: 16),
                            label: const Text('Roll New Random Key'),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    DropdownButtonFormField<int>(
                      value: selectedBizId,
                      decoration: const InputDecoration(labelText: 'Select Business User Profile', border: OutlineInputBorder()),
                      items: _businesses
                          .map((b) => DropdownMenuItem<int>(
                                value: b['id'],
                                child: Text('${b['legal_name']} (${b['gstin'] ?? 'No GSTIN'})', overflow: TextOverflow.ellipsis),
                              ))
                          .toList(),
                      onChanged: (v) => setLocalState(() => selectedBizId = v),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<int>(
                      value: selectedPlanId,
                      decoration: const InputDecoration(labelText: 'Select Subscription Plan', border: OutlineInputBorder()),
                      items: _plans
                          .map((p) => DropdownMenuItem<int>(
                                value: p['id'],
                                child: Text('${p['name']} (₹${p['price_yearly']}/yr)'),
                              ))
                          .toList(),
                      onChanged: (v) => setLocalState(() => selectedPlanId = v),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: daysCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'Validity Days', border: OutlineInputBorder()),
                    ),
                    SwitchListTile(
                      value: sendAlert,
                      onChanged: (v) => setLocalState(() => sendAlert = v),
                      title: const Text('Email License Key via Outbound SMTP Server', style: TextStyle(fontSize: 13)),
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: FilledButton.icon(
                        style: FilledButton.styleFrom(backgroundColor: const Color(0xFFE11D48)),
                        onPressed: () async {
                          if (selectedBizId == null || selectedPlanId == null) return;
                          final res = await http.post(
                            Uri.parse('${SuperAdminApi.baseUrl}/superadmin/licenses/auto-generate'),
                            headers: await SuperAdminApi.headers(),
                            body: jsonEncode({
                              'business_id': selectedBizId,
                              'subscription_plan_id': selectedPlanId,
                              'validity_days': int.tryParse(daysCtrl.text) ?? 365,
                              'send_license_email': sendAlert,
                            }),
                          );
                          if (res.statusCode == 201 || res.statusCode == 200) {
                            final body = jsonDecode(res.body);
                            _showSnack(body['message'] ?? 'Auto-generated key!');
                            _fetchAllModules();
                          }
                        },
                        icon: const Icon(Icons.bolt),
                        label: const Text('AUTO-GENERATE & ASSIGN LICENSE KEY'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  /// ==========================================================================
  /// MODULE 3: CREATE SUBSCRIPTION PLAN
  /// ==========================================================================
  Widget _buildModule3CreateSubscriptionPlan() {
    final nameCtrl = TextEditingController();
    final codeCtrl = TextEditingController();
    final monthCtrl = TextEditingController(text: '999');
    final yearCtrl = TextEditingController(text: '7999');
    final daysCtrl = TextEditingController(text: '365');
    final usersCtrl = TextEditingController(text: '10');
    final branchesCtrl = TextEditingController(text: '5');
    final devicesCtrl = TextEditingController(text: '5');

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          color: const Color(0xFF111827),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '3. CREATE / UPDATE SUBSCRIPTION PLAN',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFFFB7185)),
                ),
                const SizedBox(height: 12),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Plan Name (e.g. Diamond Multi-GSTIN)', border: OutlineInputBorder())),
                const SizedBox(height: 10),
                TextField(controller: codeCtrl, decoration: const InputDecoration(labelText: 'Plan Code (e.g. diamond-365)', border: OutlineInputBorder())),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: monthCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Monthly ₹', border: OutlineInputBorder()))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: yearCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Yearly ₹', border: OutlineInputBorder()))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: daysCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Validity Days', border: OutlineInputBorder()))),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: usersCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Max Staff', border: OutlineInputBorder()))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: branchesCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Max GSTINs', border: OutlineInputBorder()))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: devicesCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Android Devices', border: OutlineInputBorder()))),
                  ],
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  height: 46,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFFE11D48)),
                    onPressed: () async {
                      final res = await http.post(
                        Uri.parse('${SuperAdminApi.baseUrl}/superadmin/plans'),
                        headers: await SuperAdminApi.headers(),
                        body: jsonEncode({
                          'name': nameCtrl.text,
                          'code': codeCtrl.text,
                          'price_monthly': double.tryParse(monthCtrl.text) ?? 999,
                          'price_yearly': double.tryParse(yearCtrl.text) ?? 7999,
                          'validity_days': int.tryParse(daysCtrl.text) ?? 365,
                          'max_users': int.tryParse(usersCtrl.text) ?? 10,
                          'max_branches': int.tryParse(branchesCtrl.text) ?? 5,
                          'max_android_devices': int.tryParse(devicesCtrl.text) ?? 5,
                          'max_invoices_per_month': 100000,
                          'android_app_access': true,
                          'multi_payment_gateway': true,
                          'gst_reports_enabled': true,
                        }),
                      );
                      if (res.statusCode == 201 || res.statusCode == 200) {
                        _showSnack('Subscription plan saved!');
                        _fetchAllModules();
                      }
                    },
                    icon: const Icon(Icons.add_circle),
                    label: const Text('SAVE SUBSCRIPTION PLAN'),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        const Text('EXISTING SUBSCRIPTION PLANS', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white70)),
        const SizedBox(height: 6),
        ..._plans.map((p) => Card(
              color: const Color(0xFF111827),
              child: ListTile(
                title: Text('${p['name']} (${p['code']})', style: const TextStyle(fontWeight: FontWeight.bold)),
                subtitle: Text('Validity: ${p['validity_days']}d • Staff: ${p['max_users']} • GSTINs: ${p['max_branches']} • Android: ${p['max_android_devices']}'),
                trailing: Text('₹${p['price_yearly']}/yr', style: const TextStyle(color: Colors.greenAccent, fontWeight: FontWeight.bold)),
              ),
            )),
      ],
    );
  }

  /// ==========================================================================
  /// MODULE 4: PAYMENT GATEWAY (7 INDIAN PROVIDERS — STRIPE REMOVED)
  /// ==========================================================================
  Widget _buildModule4PaymentGateways() {
    final providers = [
      {'code': 'razorpay', 'name': 'Razorpay Payment Gateway'},
      {'code': 'phonepe', 'name': 'PhonePe PG'},
      {'code': 'paytm', 'name': 'Paytm PG'},
      {'code': 'cashfree', 'name': 'Cashfree Payments'},
      {'code': 'instamojo', 'name': 'Instamojo Links'},
      {'code': 'upi_qr', 'name': 'Dynamic BHIM UPI QR'},
      {'code': 'bank_transfer', 'name': 'NEFT / RTGS / IMPS Bank Transfer'},
    ];

    return ListView.builder(
      padding: const EdgeInsets.all(14),
      itemCount: providers.length,
      itemBuilder: (context, i) {
        final prov = providers[i];
        final existing = _gateways.cast<Map<String, dynamic>?>().firstWhere(
              (g) => g?['gateway_name'] == prov['code'] || g?['provider'] == prov['code'],
              orElse: () => null,
            );
        final keyCtrl = TextEditingController(text: existing?['key_id_or_merchant_id'] ?? '');
        final secretCtrl = TextEditingController(text: existing?['key_secret_or_salt'] ?? '');
        final accNameCtrl = TextEditingController(text: existing?['bank_account_name'] ?? '');
        final accNoCtrl = TextEditingController(text: existing?['bank_account_number'] ?? '');
        final ifscCtrl = TextEditingController(text: existing?['bank_ifsc_code'] ?? '');
        final branchCtrl = TextEditingController(text: existing?['bank_branch'] ?? '');
        bool isActive = existing?['is_enabled'] ?? true;

        return StatefulBuilder(
          builder: (context, setCardState) => Card(
            color: const Color(0xFF111827),
            margin: const EdgeInsets.only(bottom: 10),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(prov['name']!, style: const TextStyle(fontWeight: FontWeight.bold)),
                      Switch(
                        value: isActive,
                        onChanged: (v) => setCardState(() => isActive = v),
                      ),
                    ],
                  ),
                  if (prov['code'] == 'bank_transfer') ...[
                    TextField(controller: accNameCtrl, decoration: const InputDecoration(labelText: 'Account Name *', isDense: true)),
                    const SizedBox(height: 6),
                    TextField(controller: accNoCtrl, decoration: const InputDecoration(labelText: 'Account Number *', isDense: true)),
                    const SizedBox(height: 6),
                    TextField(controller: ifscCtrl, decoration: const InputDecoration(labelText: 'IFSC Code *', isDense: true)),
                    const SizedBox(height: 6),
                    TextField(controller: branchCtrl, decoration: const InputDecoration(labelText: 'Branch Name *', isDense: true)),
                  ] else ...[
                    TextField(controller: keyCtrl, decoration: const InputDecoration(labelText: 'API Key / Merchant ID / UPI VPA', isDense: true)),
                    const SizedBox(height: 6),
                    TextField(controller: secretCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'API Secret / Salt', isDense: true)),
                  ],
                  const SizedBox(height: 8),
                  Align(
                    alignment: Alignment.centerRight,
                    child: FilledButton(
                      style: FilledButton.styleFrom(backgroundColor: const Color(0xFFE11D48)),
                      onPressed: () async {
                        final res = await http.post(
                          Uri.parse('${SuperAdminApi.baseUrl}/superadmin/payment-gateways'),
                          headers: await SuperAdminApi.headers(),
                          body: jsonEncode({
                            'gateway_name': prov['code'],
                            'environment': 'sandbox',
                            'key_id_or_merchant_id': keyCtrl.text,
                            'key_secret_or_salt': secretCtrl.text,
                            'bank_account_name': accNameCtrl.text,
                            'bank_account_number': accNoCtrl.text,
                            'bank_ifsc_code': ifscCtrl.text,
                            'bank_branch': branchCtrl.text,
                            'is_enabled': isActive,
                          }),
                        );
                        if (res.statusCode == 200) {
                          _showSnack('${prov['name']} updated!');
                          _fetchAllModules();
                        }
                      },
                      child: const Text('Save Gateway'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  /// ==========================================================================
  /// MODULE 5: SUPERADMIN MAIL CONFIGURATION (SMTP SERVER)
  /// ==========================================================================
  Widget _buildModule5MailConfiguration() {
    final mailHostCtrl = TextEditingController(text: _mailConfig['mail_host'] ?? 'smtp.gmail.com');
    final mailPortCtrl = TextEditingController(text: (_mailConfig['mail_port'] ?? 587).toString());
    final mailUserCtrl = TextEditingController(text: _mailConfig['mail_username'] ?? 'care.mondique@gmail.com');
    final mailPassCtrl = TextEditingController(text: _mailConfig['mail_password'] ?? '');
    final mailFromAddrCtrl = TextEditingController(text: _mailConfig['mail_from_address'] ?? 'care.mondique@gmail.com');
    final mailFromNameCtrl = TextEditingController(text: _mailConfig['mail_from_name'] ?? 'TaxKrit GST & License Desk');
    final mailReplyToCtrl = TextEditingController(text: _mailConfig['mail_reply_to_address'] ?? 'care.mondique@gmail.com');
    String mailMailer = _mailConfig['mail_mailer'] ?? 'smtp';
    String mailEncryption = _mailConfig['mail_encryption'] ?? 'tls';
    bool mailEnabled = _mailConfig['mail_enabled'] ?? true;

    final testEmailCtrl = TextEditingController(text: 'care.mondique@gmail.com');
    final testSubjectCtrl = TextEditingController(text: 'TaxKrit SuperAdmin SMTP Verification');
    final testBodyCtrl = TextEditingController(text: 'Your TaxKrit SuperAdmin SMTP Mail Server is configured and active.');

    return StatefulBuilder(
      builder: (context, setMsgState) => ListView(
        padding: const EdgeInsets.all(14),
        children: [
          Card(
            color: const Color(0xFF111827),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Expanded(
                        child: Text(
                          '5. SUPERADMIN MAIL CONFIGURATION (SMTP SERVER)',
                          style: TextStyle(fontWeight: FontWeight.bold, color: Colors.amberAccent),
                        ),
                      ),
                      Switch(
                        value: mailEnabled,
                        onChanged: (v) => setMsgState(() => mailEnabled = v),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          value: mailMailer,
                          decoration: const InputDecoration(labelText: 'Mailer Driver', border: OutlineInputBorder(), isDense: true),
                          items: const [
                            DropdownMenuItem(value: 'smtp', child: Text('SMTP Server')),
                            DropdownMenuItem(value: 'ses', child: Text('Amazon SES')),
                            DropdownMenuItem(value: 'postmark', child: Text('Postmark')),
                            DropdownMenuItem(value: 'mailgun', child: Text('Mailgun')),
                          ],
                          onChanged: (v) => setMsgState(() => mailMailer = v ?? 'smtp'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          value: mailEncryption,
                          decoration: const InputDecoration(labelText: 'Encryption', border: OutlineInputBorder(), isDense: true),
                          items: const [
                            DropdownMenuItem(value: 'tls', child: Text('TLS (587)')),
                            DropdownMenuItem(value: 'ssl', child: Text('SSL (465)')),
                            DropdownMenuItem(value: 'none', child: Text('None (25)')),
                          ],
                          onChanged: (v) => setMsgState(() => mailEncryption = v ?? 'tls'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        flex: 2,
                        child: TextField(
                          controller: mailHostCtrl,
                          decoration: const InputDecoration(labelText: 'SMTP Host (e.g. smtp.gmail.com)', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: mailPortCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Port', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: mailUserCtrl,
                          decoration: const InputDecoration(labelText: 'SMTP Username', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: mailPassCtrl,
                          obscureText: true,
                          decoration: const InputDecoration(labelText: 'SMTP Password / App Pass', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: mailFromAddrCtrl,
                          decoration: const InputDecoration(labelText: 'From Email Address', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: mailFromNameCtrl,
                          decoration: const InputDecoration(labelText: 'From Sender Name', border: OutlineInputBorder(), isDense: true),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: mailReplyToCtrl,
                    decoration: const InputDecoration(labelText: 'Reply-To Support Email', border: OutlineInputBorder(), isDense: true),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      style: FilledButton.styleFrom(backgroundColor: Colors.indigo),
                      onPressed: () async {
                        final res = await http.post(
                          Uri.parse('${SuperAdminApi.baseUrl}/superadmin/mail-settings'),
                          headers: await SuperAdminApi.headers(),
                          body: jsonEncode({
                            'mail_mailer': mailMailer,
                            'mail_host': mailHostCtrl.text.trim(),
                            'mail_port': int.tryParse(mailPortCtrl.text) ?? 587,
                            'mail_username': mailUserCtrl.text.trim(),
                            'mail_password': mailPassCtrl.text,
                            'mail_encryption': mailEncryption,
                            'mail_from_address': mailFromAddrCtrl.text.trim(),
                            'mail_from_name': mailFromNameCtrl.text.trim(),
                            'mail_reply_to_address': mailReplyToCtrl.text.trim(),
                            'mail_enabled': mailEnabled,
                            'mail_send_on_license_issue': true,
                            'mail_send_on_invoice': true,
                          }),
                        );
                        if (res.statusCode == 200) {
                          _showSnack('SuperAdmin SMTP Mail Configuration saved!');
                          _fetchAllModules();
                        }
                      },
                      icon: const Icon(Icons.save),
                      label: const Text('SAVE MAIL CONFIGURATION'),
                    ),
                  ),
                  const Divider(height: 22),
                  const Text('SEND TEST SMTP EMAIL', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white70)),
                  const SizedBox(height: 8),
                  TextField(controller: testEmailCtrl, decoration: const InputDecoration(labelText: 'Recipient Email', border: OutlineInputBorder(), isDense: true)),
                  const SizedBox(height: 6),
                  TextField(controller: testSubjectCtrl, decoration: const InputDecoration(labelText: 'Subject', border: OutlineInputBorder(), isDense: true)),
                  const SizedBox(height: 6),
                  TextField(controller: testBodyCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Message Body', border: OutlineInputBorder(), isDense: true)),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final res = await http.post(
                          Uri.parse('${SuperAdminApi.baseUrl}/superadmin/mail-test'),
                          headers: await SuperAdminApi.headers(),
                          body: jsonEncode({
                            'recipient_email': testEmailCtrl.text.trim(),
                            'subject': testSubjectCtrl.text.trim(),
                            'message': testBodyCtrl.text.trim(),
                          }),
                        );
                        if (res.statusCode == 200) {
                          _showSnack('Test SMTP Email dispatched to ${testEmailCtrl.text}!');
                          _fetchAllModules();
                        }
                      },
                      icon: const Icon(Icons.mark_email_read),
                      label: const Text('SEND TEST EMAIL NOW'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  /// ==========================================================================
  /// MODULE 6: BUSINESS USER PROFILE (CREATE & UPDATE STATUTORY IDENTIFIERS)
  /// ==========================================================================
  Widget _buildModule6BusinessUserProfiles() {
    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        FilledButton.icon(
          style: FilledButton.styleFrom(backgroundColor: const Color(0xFFE11D48)),
          onPressed: () => _openCreateBusinessProfileDialog(),
          icon: const Icon(Icons.person_add_alt_1),
          label: const Text('CREATE NEW BUSINESS USER PROFILE + AUTO LICENSE'),
        ),
        const SizedBox(height: 12),
        ..._businesses.map((biz) {
          final legalCtrl = TextEditingController(text: biz['legal_name'] ?? '');
          final gstinCtrl = TextEditingController(text: biz['gstin'] ?? '');
          final panCtrl = TextEditingController(text: biz['pan_number'] ?? '');
          final fssaiCtrl = TextEditingController(text: biz['fssai_license'] ?? '');
          final dunsCtrl = TextEditingController(text: biz['duns_number'] ?? '');
          final iecCtrl = TextEditingController(text: biz['iec_code'] ?? '');
          final cinCtrl = TextEditingController(text: biz['cin_number'] ?? '');
          final emailCtrl = TextEditingController(text: biz['email'] ?? '');
          final phoneCtrl = TextEditingController(text: biz['phone'] ?? '');

          return Card(
            color: const Color(0xFF111827),
            margin: const EdgeInsets.only(bottom: 12),
            child: ExpansionTile(
              title: Text(biz['legal_name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold)),
              subtitle: Text('GSTIN: ${biz['gstin'] ?? 'N/A'} • PAN: ${biz['pan_number'] ?? 'N/A'}', style: const TextStyle(fontSize: 11)),
              childrenPadding: const EdgeInsets.all(12),
              children: [
                TextField(controller: legalCtrl, decoration: const InputDecoration(labelText: 'Legal Company Name', isDense: true)),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Expanded(child: TextField(controller: gstinCtrl, decoration: const InputDecoration(labelText: '15-Digit GSTIN', isDense: true))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: panCtrl, decoration: const InputDecoration(labelText: 'PAN Card No.', isDense: true))),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Expanded(child: TextField(controller: fssaiCtrl, decoration: const InputDecoration(labelText: 'FSSAI License', isDense: true))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: dunsCtrl, decoration: const InputDecoration(labelText: 'D-U-N-S Number', isDense: true))),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Expanded(child: TextField(controller: iecCtrl, decoration: const InputDecoration(labelText: 'IEC Code', isDense: true))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: cinCtrl, decoration: const InputDecoration(labelText: 'CIN Number', isDense: true))),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Business Login Email', isDense: true))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Mobile / WhatsApp', isDense: true))),
                  ],
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: Colors.indigo),
                    onPressed: () async {
                      final res = await http.post(
                        Uri.parse('${SuperAdminApi.baseUrl}/superadmin/business-profile/${biz['id']}'),
                        headers: await SuperAdminApi.headers(),
                        body: jsonEncode({
                          'legal_name': legalCtrl.text,
                          'gstin': gstinCtrl.text,
                          'pan_number': panCtrl.text,
                          'fssai_license': fssaiCtrl.text,
                          'duns_number': dunsCtrl.text,
                          'iec_code': iecCtrl.text,
                          'cin_number': cinCtrl.text,
                          'email': emailCtrl.text,
                          'phone': phoneCtrl.text,
                          'state_code': gstinCtrl.text.length >= 2 ? gstinCtrl.text.substring(0, 2) : '27',
                          'state_name': biz['state_name'] ?? 'Maharashtra',
                        }),
                      );
                      if (res.statusCode == 200) {
                        _showSnack('Business User Profile updated!');
                        _fetchAllModules();
                      }
                    },
                    child: const Text('Save Business User Profile'),
                  ),
                ),
              ],
            ),
          );
        }),
      ],
    );
  }

  Future<void> _openCreateBusinessProfileDialog() async {
    final legalCtrl = TextEditingController();
    final gstinCtrl = TextEditingController(text: '27AAACV9999K1Z5');
    final panCtrl = TextEditingController(text: 'AAACV9999K');
    final fssaiCtrl = TextEditingController();
    final dunsCtrl = TextEditingController();
    final iecCtrl = TextEditingController();
    final cinCtrl = TextEditingController();
    final adminNameCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final passCtrl = TextEditingController(text: 'Admin@123');

    await showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Create Business User Profile + License', style: TextStyle(fontSize: 15)),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: legalCtrl, decoration: const InputDecoration(labelText: 'Legal Company Name *')),
              TextField(controller: gstinCtrl, decoration: const InputDecoration(labelText: '15-Digit GSTIN')),
              TextField(controller: panCtrl, decoration: const InputDecoration(labelText: 'PAN Number')),
              TextField(controller: fssaiCtrl, decoration: const InputDecoration(labelText: 'FSSAI License')),
              TextField(controller: dunsCtrl, decoration: const InputDecoration(labelText: 'D-U-N-S Number')),
              TextField(controller: iecCtrl, decoration: const InputDecoration(labelText: 'IEC Code')),
              TextField(controller: cinCtrl, decoration: const InputDecoration(labelText: 'CIN Number')),
              TextField(controller: adminNameCtrl, decoration: const InputDecoration(labelText: 'Admin Full Name *')),
              TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Admin Login Email *')),
              TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Admin Mobile *')),
              TextField(controller: passCtrl, decoration: const InputDecoration(labelText: 'Admin Password *')),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          FilledButton(
            onPressed: () async {
              final planId = _plans.isNotEmpty ? _plans.first['id'] : 1;
              final res = await http.post(
                Uri.parse('${SuperAdminApi.baseUrl}/superadmin/tenants'),
                headers: await SuperAdminApi.headers(),
                body: jsonEncode({
                  'legal_name': legalCtrl.text,
                  'gstin': gstinCtrl.text,
                  'pan_number': panCtrl.text,
                  'fssai_license': fssaiCtrl.text,
                  'duns_number': dunsCtrl.text,
                  'iec_code': iecCtrl.text,
                  'cin_number': cinCtrl.text,
                  'state_code': '27',
                  'state_name': 'Maharashtra',
                  'admin_name': adminNameCtrl.text,
                  'email': emailCtrl.text,
                  'phone': phoneCtrl.text,
                  'admin_password': passCtrl.text,
                  'subscription_plan_id': planId,
                  'validity_days': 365,
                }),
              );
              if (res.statusCode == 201 && mounted) {
                Navigator.pop(ctx);
                _showSnack('Business Profile & Auto-License Created!');
                _fetchAllModules();
              }
            },
            child: const Text('Create & Auto-License'),
          ),
        ],
      ),
    );
  }

  Widget _kpiTile(String label, String value, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: color.withOpacity(0.12),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: color.withOpacity(0.4)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: const TextStyle(fontSize: 10, color: Colors.white60)),
            const SizedBox(height: 2),
            Text(value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: color)),
          ],
        ),
      ),
    );
  }
}
