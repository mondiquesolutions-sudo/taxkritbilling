import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/erp_api_service.dart';

class MobileSignupScreen extends StatefulWidget {
  const MobileSignupScreen({super.key});

  @override
  State<MobileSignupScreen> createState() => _MobileSignupScreenState();
}

class _MobileSignupScreenState extends State<MobileSignupScreen> {
  int _currentStep = 0;
  bool _loading = true;
  bool _submitting = false;
  String? _errorMessage;

  List<dynamic> _plans = [];
  Map<String, dynamic> _states = {};
  Map<String, dynamic> _adminBank = {};
  String _adminUpiVpa = 'taxkritbilling@okhdfcbank';
  String _supportPhone = '+91 9820000001';
  String _supportWhatsapp = '+91 9820000001';

  // Selection state
  int? _selectedPlanId;
  String _billingCycle = 'yearly'; // 'yearly' | 'monthly'
  String _paymentGateway = 'bhim_upi'; // 'bhim_upi' | 'bank_transfer' | 'razorpay' | 'phonepe'

  // Form Controllers
  final _businessNameCtrl = TextEditingController();
  final _tradeNameCtrl = TextEditingController();
  final _gstinCtrl = TextEditingController();
  final _panCtrl = TextEditingController();
  final _cityCtrl = TextEditingController();
  final _pincodeCtrl = TextEditingController();
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _confirmPassCtrl = TextEditingController();
  final _gatewayPaymentIdCtrl = TextEditingController();

  String _businessType = 'proprietorship';
  String _selectedStateCode = '27';
  bool _obscurePass = true;
  bool _lookingUpGst = false;

  final List<Map<String, String>> _businessTypes = [
    {'key': 'proprietorship', 'label': 'Proprietorship'},
    {'key': 'pvt_ltd', 'label': 'Private Limited (Pvt Ltd)'},
    {'key': 'llp', 'label': 'Limited Liability Partnership (LLP)'},
    {'key': 'partnership', 'label': 'Partnership'},
    {'key': 'public_ltd', 'label': 'Public Limited'},
    {'key': 'trust', 'label': 'Trust / Society / NGO'},
    {'key': 'other', 'label': 'Other Enterprise'},
  ];

  @override
  void initState() {
    super.initState();
    _loadPlansAndConfig();
  }

  @override
  void dispose() {
    _businessNameCtrl.dispose();
    _tradeNameCtrl.dispose();
    _gstinCtrl.dispose();
    _panCtrl.dispose();
    _cityCtrl.dispose();
    _pincodeCtrl.dispose();
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _passwordCtrl.dispose();
    _confirmPassCtrl.dispose();
    _gatewayPaymentIdCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadPlansAndConfig() async {
    setState(() => _loading = true);
    final res = await ErpMobileApiService.fetchSubscriptionPlans();
    if (res['status'] == 'success') {
      setState(() {
        _plans = res['plans'] ?? [];
        _states = (res['states'] as Map<String, dynamic>?) ?? {'27': 'Maharashtra'};
        _adminBank = (res['admin_bank'] as Map<String, dynamic>?) ?? {};
        _adminUpiVpa = res['admin_upi_vpa'] ?? 'taxkritbilling@okhdfcbank';
        final support = res['support_contact'] ?? {};
        _supportPhone = support['phone'] ?? '+91 9820000001';
        _supportWhatsapp = support['whatsapp'] ?? '+91 9820000001';
        if (_plans.isNotEmpty) {
          _selectedPlanId = _plans.first['id'];
        }
        _loading = false;
      });
    } else {
      setState(() {
        _errorMessage = res['message'] ?? 'Failed to connect to TaxKrit server.';
        _loading = false;
      });
    }
  }

  Future<void> _lookupGstin() async {
    final gstin = _gstinCtrl.text.trim().toUpperCase();
    if (gstin.length != 15) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter a valid 15-character GSTIN.')),
      );
      return;
    }

    setState(() => _lookingUpGst = true);
    final res = await ErpMobileApiService.lookupGstin(gstin);
    setState(() => _lookingUpGst = false);

    if (res['status'] == 'success' && res['result'] != null) {
      final r = res['result'];
      setState(() {
        if ((r['legal_name'] ?? '').isNotEmpty) {
          _businessNameCtrl.text = r['legal_name'];
        }
        if ((r['trade_name'] ?? '').isNotEmpty) {
          _tradeNameCtrl.text = r['trade_name'];
        }
        if ((r['state_code'] ?? '').isNotEmpty) {
          _selectedStateCode = r['state_code'];
        }
        if ((r['city'] ?? '').isNotEmpty) {
          _cityCtrl.text = r['city'];
        }
        if ((r['pincode'] ?? '').isNotEmpty) {
          _pincodeCtrl.text = r['pincode'];
        }
        if (gstin.length >= 12) {
          _panCtrl.text = gstin.substring(2, 12);
        }
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('GSTIN verified & details auto-filled!'),
            backgroundColor: Color(0xFF059669),
          ),
        );
      }
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message'] ?? 'Could not auto-fetch GSTIN. You can still enter details manually.'),
            backgroundColor: Colors.amber.shade800,
          ),
        );
      }
    }
  }

  Map<String, dynamic>? get _selectedPlan {
    try {
      return _plans.firstWhere((p) => p['id'] == _selectedPlanId);
    } catch (_) {
      return null;
    }
  }

  double get _currentAmount {
    final plan = _selectedPlan;
    if (plan == null) return 0.0;
    final monthly = double.tryParse('${plan['price_monthly']}') ?? 0.0;
    if (_billingCycle == 'monthly') return monthly;
    if (_billingCycle == '3_months') {
      final p3 = double.tryParse('${plan['price_3_months']}') ?? 0.0;
      return p3 > 0 ? p3 : (monthly * 3 * 0.95);
    }
    if (_billingCycle == '6_months') {
      final p6 = double.tryParse('${plan['price_6_months']}') ?? 0.0;
      return p6 > 0 ? p6 : (monthly * 6 * 0.90);
    }
    return double.tryParse('${plan['price_yearly']}') ?? 0.0;
  }

  Future<void> _submitRegistration() async {
    if (_businessNameCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter Business Legal Name')),
      );
      setState(() => _currentStep = 1);
      return;
    }
    if (_emailCtrl.text.trim().isEmpty || !_emailCtrl.text.contains('@')) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter a valid Business Email Address')),
      );
      setState(() => _currentStep = 1);
      return;
    }
    if (_phoneCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter Contact Mobile Number')),
      );
      setState(() => _currentStep = 1);
      return;
    }
    if (_passwordCtrl.text.length < 6) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Password must be at least 6 characters')),
      );
      setState(() => _currentStep = 1);
      return;
    }
    if (_passwordCtrl.text != _confirmPassCtrl.text) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Passwords do not match')),
      );
      setState(() => _currentStep = 1);
      return;
    }
    if (_gatewayPaymentIdCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(_paymentGateway == 'bhim_upi' || _paymentGateway == 'bank_transfer'
              ? 'Please enter the 12-digit UPI / Bank UTR Number.'
              : 'Please enter the Payment Transaction ID.'),
        ),
      );
      return;
    }

    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    final payload = {
      'subscription_plan_id': _selectedPlanId,
      'billing_cycle': _billingCycle,
      'business_name': _businessNameCtrl.text.trim(),
      'trade_name': _tradeNameCtrl.text.trim().isNotEmpty ? _tradeNameCtrl.text.trim() : _businessNameCtrl.text.trim(),
      'business_type': _businessType,
      'gstin': _gstinCtrl.text.trim().isNotEmpty ? _gstinCtrl.text.trim().toUpperCase() : null,
      'pan_number': _panCtrl.text.trim().isNotEmpty ? _panCtrl.text.trim().toUpperCase() : null,
      'state_code': _selectedStateCode,
      'city': _cityCtrl.text.trim().isNotEmpty ? _cityCtrl.text.trim() : 'Mumbai',
      'pincode': _pincodeCtrl.text.trim().isNotEmpty ? _pincodeCtrl.text.trim() : '${_selectedStateCode}0001',
      'name': _nameCtrl.text.trim().isNotEmpty ? _nameCtrl.text.trim() : 'Business Admin',
      'email': _emailCtrl.text.trim(),
      'phone': _phoneCtrl.text.trim(),
      'password': _passwordCtrl.text,
      'payment_gateway': _paymentGateway,
      'gateway_payment_id': _gatewayPaymentIdCtrl.text.trim(),
      'gateway_order_id': 'AND-ORD-${DateTime.now().millisecondsSinceEpoch}',
    };

    final res = await ErpMobileApiService.registerBusiness(payload);
    setState(() => _submitting = false);

    if (res['status'] == 'subscription_on_hold' || res['status'] == 'success') {
      final isOnHold = res['is_on_hold'] == true;
      final waUrl = res['whatsapp_alert_url'] as String?;

      if (!mounted) return;
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: Row(
            children: [
              Icon(
                isOnHold ? Icons.pause_circle_filled_rounded : Icons.check_circle_rounded,
                color: isOnHold ? Colors.amber.shade700 : const Color(0xFF059669),
                size: 28,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  isOnHold ? 'Subscription On Hold' : 'Registration Complete!',
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                isOnHold
                    ? 'Your Business registration and payment reference (UTR: ${_gatewayPaymentIdCtrl.text.trim()}) have been successfully recorded!\n\n'
                        'Because offline UPI / Bank Transfer verification is required, your subscription is currently ON HOLD. An automated notification has been sent to SuperAdmin & Support.\n\n'
                        'SuperAdmin will verify your payment and activate your TaxKrit license shortly.'
                    : 'Your business account is active and your TaxKrit license has been issued!',
                style: const TextStyle(fontSize: 13, height: 1.4),
              ),
              if (isOnHold && waUrl != null) ...[
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFDCFCE7),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFF86EFAC)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.mark_chat_unread_rounded, color: Color(0xFF15803D), size: 20),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text(
                          'Tap below to send your payment proof directly to SuperAdmin on WhatsApp for faster activation.',
                          style: TextStyle(fontSize: 11, color: Color(0xFF14532D)),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
          actions: [
            if (isOnHold && waUrl != null)
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF25D366)),
                onPressed: () async {
                  final uri = Uri.parse(waUrl);
                  try {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  } catch (_) {}
                },
                icon: const Icon(Icons.chat),
                label: const Text('Open WhatsApp to Admin'),
              ),
            TextButton(
              onPressed: () {
                Navigator.pop(ctx); // Close dialog
                Navigator.pop(context); // Return to login
              },
              child: const Text('Go to Sign In'),
            ),
          ],
        ),
      );
    } else {
      setState(() => _errorMessage = res['message'] ?? 'Registration failed.');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Register Business Account'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  if (_errorMessage != null)
                    Container(
                      padding: const EdgeInsets.all(12),
                      margin: const EdgeInsets.only(bottom: 16),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        border: Border.all(color: Colors.red.shade200),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Row(
                        children: [
                          Icon(Icons.error_outline, color: Colors.red.shade700, size: 20),
                          const SizedBox(width: 10),
                          Expanded(child: Text(_errorMessage!, style: TextStyle(color: Colors.red.shade900, fontSize: 12))),
                        ],
                      ),
                    ),

                  // Progress Step Header
                  Row(
                    children: [
                      _buildStepPill(0, '1. Select Plan'),
                      const SizedBox(width: 8),
                      _buildStepPill(1, '2. Business Info'),
                      const SizedBox(width: 8),
                      _buildStepPill(2, '3. Payment'),
                    ],
                  ),
                  const SizedBox(height: 20),

                  if (_currentStep == 0) _buildStep1Plans(),
                  if (_currentStep == 1) _buildStep2BusinessDetails(),
                  if (_currentStep == 2) _buildStep3PaymentAndSubmit(),
                ],
              ),
            ),
    );
  }

  Widget _buildStepPill(int step, String title) {
    final active = _currentStep == step;
    final done = _currentStep > step;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _currentStep = step),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: active ? const Color(0xFF4F46E5) : (done ? const Color(0xFF059669) : Colors.grey.shade200),
            borderRadius: BorderRadius.circular(8),
          ),
          alignment: Alignment.center,
          child: Text(
            title,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              color: (active || done) ? Colors.white : Colors.black54,
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildCycleTab(String cycleKey, String label) {
    final isSelected = _billingCycle == cycleKey;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _billingCycle = cycleKey),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: isSelected ? const Color(0xFF4F46E5) : Colors.transparent,
            borderRadius: BorderRadius.circular(8),
            boxShadow: isSelected ? [const BoxShadow(color: Colors.black12, blurRadius: 4)] : null,
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontWeight: FontWeight.bold,
              fontSize: 11,
              color: isSelected ? Colors.white : Colors.black87,
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildStep1Plans() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // 4 Billing Cycles Selector (Monthly, 3 Months, 6 Months, Yearly)
        Container(
          padding: const EdgeInsets.all(4),
          decoration: BoxDecoration(
            color: Colors.grey.shade200,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            children: [
              _buildCycleTab('monthly', '1 Month\n(30d)'),
              _buildCycleTab('3_months', '3 Months\n(90d)'),
              _buildCycleTab('6_months', '6 Months\n(180d)'),
              _buildCycleTab('yearly', '1 Year\n(365d)'),
            ],
          ),
        ),
        const SizedBox(height: 16),

        // Plans list
        ..._plans.map((p) {
          final isSelected = p['id'] == _selectedPlanId;
          final monthly = double.tryParse('${p['price_monthly']}') ?? 0.0;
          double price = double.tryParse('${p['price_yearly']}') ?? 0.0;
          String cycleTag = '/ year';
          if (_billingCycle == 'monthly') {
            price = monthly;
            cycleTag = '/ mo';
          } else if (_billingCycle == '3_months') {
            final p3 = double.tryParse('${p['price_3_months']}') ?? 0.0;
            price = p3 > 0 ? p3 : (monthly * 3 * 0.95);
            cycleTag = '/ 3 mo';
          } else if (_billingCycle == '6_months') {
            final p6 = double.tryParse('${p['price_6_months']}') ?? 0.0;
            price = p6 > 0 ? p6 : (monthly * 6 * 0.90);
            cycleTag = '/ 6 mo';
          }
          return GestureDetector(
            onTap: () => setState(() => _selectedPlanId = p['id']),
            child: Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: isSelected ? const Color(0xFFEEF2FF) : Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: isSelected ? const Color(0xFF4F46E5) : Colors.grey.shade300, width: isSelected ? 2 : 1),
                boxShadow: [
                  BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 2)),
                ],
              ),
              child: Row(
                children: [
                  Radio<int>(
                    value: p['id'],
                    groupValue: _selectedPlanId,
                    onChanged: (val) => setState(() => _selectedPlanId = val),
                    activeColor: const Color(0xFF4F46E5),
                  ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(p['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                        const SizedBox(height: 4),
                        Text(
                          '${p['max_users'] ?? 5} Users • ${p['max_invoices_per_month'] ?? 500} Invoices/mo • Android App Access',
                          style: const TextStyle(fontSize: 11, color: Colors.black54),
                        ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        '₹${price.toStringAsFixed(0)}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                      ),
                      Text(cycleTag, style: const TextStyle(fontSize: 10, color: Colors.black45)),
                    ],
                  ),
                ],
              ),
            ),
          );
        }),

        const SizedBox(height: 16),
        SizedBox(
          width: double.infinity,
          height: 48,
          child: FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
            onPressed: () => setState(() => _currentStep = 1),
            icon: const Icon(Icons.arrow_forward),
            label: const Text('Next: Business & Contact Info'),
          ),
        ),
      ],
    );
  }

  Widget _buildStep2BusinessDetails() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // GSTIN & Autofill Row
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: TextField(
                controller: _gstinCtrl,
                textCapitalization: TextCapitalization.characters,
                decoration: InputDecoration(
                  labelText: 'GSTIN (Optional)',
                  hintText: '15-character GSTIN',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ),
            const SizedBox(width: 8),
            SizedBox(
              height: 56,
              child: FilledButton.tonal(
                onPressed: _lookingUpGst ? null : _lookupGstin,
                child: _lookingUpGst
                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Text('Auto-Fill'),
              ),
            ),
          ],
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _businessNameCtrl,
          decoration: InputDecoration(
            labelText: 'Business Legal Name *',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _tradeNameCtrl,
          decoration: InputDecoration(
            labelText: 'Trade Name (Optional)',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        DropdownButtonFormField<String>(
          initialValue: _businessType,
          decoration: InputDecoration(
            labelText: 'Business Constitution',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
          items: _businessTypes
              .map((b) => DropdownMenuItem(value: b['key'], child: Text(b['label']!)))
              .toList(),
          onChanged: (val) => setState(() => _businessType = val!),
        ),
        const SizedBox(height: 14),

        Row(
          children: [
            Expanded(
              child: DropdownButtonFormField<String>(
                initialValue: _states.containsKey(_selectedStateCode) ? _selectedStateCode : _states.keys.first,
                decoration: InputDecoration(
                  labelText: 'State *',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
                items: _states.entries
                    .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value.toString(), overflow: TextOverflow.ellipsis)))
                    .toList(),
                onChanged: (val) => setState(() => _selectedStateCode = val!),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: TextField(
                controller: _cityCtrl,
                decoration: InputDecoration(
                  labelText: 'City *',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 14),

        const Divider(height: 24),
        const Text('Owner / Admin Account', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
        const SizedBox(height: 12),

        TextField(
          controller: _nameCtrl,
          decoration: InputDecoration(
            labelText: 'Full Name *',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _emailCtrl,
          keyboardType: TextInputType.emailAddress,
          decoration: InputDecoration(
            labelText: 'Business Email *',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _phoneCtrl,
          keyboardType: TextInputType.phone,
          decoration: InputDecoration(
            labelText: 'Mobile Phone *',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _passwordCtrl,
          obscureText: _obscurePass,
          decoration: InputDecoration(
            labelText: 'Password (min 6 chars) *',
            suffixIcon: IconButton(
              icon: Icon(_obscurePass ? Icons.visibility : Icons.visibility_off),
              onPressed: () => setState(() => _obscurePass = !_obscurePass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 14),

        TextField(
          controller: _confirmPassCtrl,
          obscureText: _obscurePass,
          decoration: InputDecoration(
            labelText: 'Confirm Password *',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 20),

        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () => setState(() => _currentStep = 0),
                child: const Text('Back'),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
                onPressed: () => setState(() => _currentStep = 2),
                child: const Text('Next: Payment'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildStep3PaymentAndSubmit() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Summary Card
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFFF1F5F9),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.grey.shade300),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(_selectedPlan?['name'] ?? 'Plan', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                  Text('${_billingCycle.toUpperCase()} Billing Cycle', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                ],
              ),
              Text(
                '₹${_currentAmount.toStringAsFixed(2)}',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),

        const Text('Choose Payment Method', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
        const SizedBox(height: 10),

        // Method 1: BHIM UPI / QR
        RadioListTile<String>(
          value: 'bhim_upi',
          groupValue: _paymentGateway,
          onChanged: (v) => setState(() => _paymentGateway = v!),
          title: const Text('BHIM UPI / Any UPI App (GPay, PhonePe, Paytm)', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
          subtitle: const Text('Hold pending verification • Admin auto-alerted on WhatsApp', style: TextStyle(fontSize: 11)),
        ),

        // Method 2: Bank Transfer (NEFT/IMPS)
        RadioListTile<String>(
          value: 'bank_transfer',
          groupValue: _paymentGateway,
          onChanged: (v) => setState(() => _paymentGateway = v!),
          title: const Text('Direct Bank Transfer (NEFT / IMPS / RTGS)', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
          subtitle: const Text('Hold pending verification • Admin auto-alerted on WhatsApp', style: TextStyle(fontSize: 11)),
        ),

        // Method 3: Razorpay / PhonePe
        RadioListTile<String>(
          value: 'razorpay',
          groupValue: _paymentGateway,
          onChanged: (v) => setState(() => _paymentGateway = v!),
          title: const Text('Razorpay / PhonePe Online Payment', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
          subtitle: const Text('Instant automatic license activation', style: TextStyle(fontSize: 11)),
        ),

        const SizedBox(height: 12),

        // Gateway Details Box
        if (_paymentGateway == 'bhim_upi') ...[
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFFEF3C7),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.amber.shade300),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.qr_code_2, color: Color(0xFF92400E)),
                    SizedBox(width: 8),
                    Text('SuperAdmin Official UPI VPA:', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: Color(0xFF92400E))),
                  ],
                ),
                const SizedBox(height: 6),
                SelectableText(
                  _adminUpiVpa,
                  style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF78350F)),
                ),
                const SizedBox(height: 6),
                Text(
                  '1. Open GPay / PhonePe / Paytm / BHIM.\n2. Pay ₹${_currentAmount.toStringAsFixed(2)} to the VPA above.\n3. Enter the 12-digit UTR below.',
                  style: const TextStyle(fontSize: 11, color: Color(0xFF78350F), height: 1.4),
                ),
              ],
            ),
          ),
        ] else if (_paymentGateway == 'bank_transfer') ...[
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6FF),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.blue.shade200),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.account_balance, color: Color(0xFF1E40AF)),
                    SizedBox(width: 8),
                    Text('SuperAdmin Bank Settlement Details:', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: Color(0xFF1E40AF))),
                  ],
                ),
                const SizedBox(height: 8),
                Text('Bank: ${_adminBank['bank_name'] ?? 'Bank of Baroda'}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                Text('A/C Name: ${_adminBank['account_name'] ?? 'Mondique Solutions (OPC) Private Limited'}', style: const TextStyle(fontSize: 12)),
                SelectableText('A/C No: ${_adminBank['account_number'] ?? '05860200002265'}', style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.bold)),
                SelectableText('IFSC: ${_adminBank['ifsc_code'] ?? 'BARB0PARLIA'}', style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.bold)),
                Text('Branch: ${_adminBank['branch'] ?? 'PARLIAMENT STREET, NEW DELHI'}', style: const TextStyle(fontSize: 11, color: Colors.black54)),
              ],
            ),
          ),
        ],

        const SizedBox(height: 16),
        TextField(
          controller: _gatewayPaymentIdCtrl,
          decoration: InputDecoration(
            labelText: (_paymentGateway == 'bhim_upi' || _paymentGateway == 'bank_transfer')
                ? 'Bank / UPI UTR Number (12 digits) *'
                : 'Payment Reference / Transaction ID *',
            hintText: 'e.g. 432109876543 or pay_12345',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),

        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(
            color: const Color(0xFFF8FAFC),
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Colors.grey.shade200),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Support WhatsApp: $_supportWhatsapp', style: const TextStyle(fontSize: 11, color: Colors.black54)),
              Text('Helpline: $_supportPhone', style: const TextStyle(fontSize: 11, color: Colors.black54)),
            ],
          ),
        ),

        const SizedBox(height: 24),
        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () => setState(() => _currentStep = 1),
                child: const Text('Back'),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF059669),
                  padding: const EdgeInsets.symmetric(vertical: 14),
                ),
                onPressed: _submitting ? null : _submitRegistration,
                icon: _submitting
                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Icon(Icons.check_circle_outline),
                label: Text(_submitting ? 'Registering...' : 'Register Business'),
              ),
            ),
          ],
        ),
      ],
    );
  }
}
