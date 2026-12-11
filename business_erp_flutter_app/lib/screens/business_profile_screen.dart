import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';
import '../services/biometric_service.dart';
import '../main.dart';

class BusinessProfileScreen extends StatefulWidget {
  const BusinessProfileScreen({super.key});

  @override
  State<BusinessProfileScreen> createState() => _BusinessProfileScreenState();
}

class _BusinessProfileScreenState extends State<BusinessProfileScreen> {
  late TextEditingController _nameCtrl;
  late TextEditingController _gstinCtrl;
  late TextEditingController _panCtrl;
  late TextEditingController _cinCtrl;
  late TextEditingController _fssaiCtrl;
  late TextEditingController _dunsCtrl;
  late TextEditingController _iecCtrl;
  late TextEditingController _tanCtrl;
  late TextEditingController _msmeCtrl;
  late TextEditingController _emailCtrl;
  late TextEditingController _phoneCtrl;
  late TextEditingController _addrCtrl;
  late TextEditingController _cityCtrl;
  late TextEditingController _pinCtrl;
  late TextEditingController _upiCtrl;

  // Explicit 4-Field NEFT / RTGS / IMPS Account Settings
  late TextEditingController _bankAccNameCtrl;
  late TextEditingController _bankAccNoCtrl;
  late TextEditingController _bankIfscCtrl;
  late TextEditingController _bankBranchCtrl;
  late TextEditingController _bankNameCtrl;

  // Invoice Settings & 7 Theme Templates + Billing/Shipping Address, PO, Transport, E-Way & Signatory
  String _selectedTheme = 'theme_1_gst_corporate';
  String _paperSize = 'A4';
  late TextEditingController _defaultBillingAddrCtrl;
  late TextEditingController _defaultShippingAddrCtrl;
  late TextEditingController _defaultPoNoCtrl;
  late TextEditingController _defaultTransportCtrl;
  late TextEditingController _defaultEwayNoCtrl;
  late TextEditingController _signatoryCaptionCtrl;
  bool _saving = false;
  List<dynamic> _bankAccounts = [];
  bool _loadingBanks = true;
  bool _biometricEnabled = false;
  bool _biometricSupported = false;
  late TextEditingController _securityPinCtrl;

  final Map<String, String> _sevenThemes = const {
    'theme_1_gst_corporate': 'Theme 1: Classic Corporate GST (Default A4)',
    'theme_2_vyapar_modern': 'Theme 2: Modern TaxKrit Emerald (Emerald Split)',
    'theme_3_tally_classic': 'Theme 3: Tally Prime Traditional (Full Grid)',
    'theme_4_minimal_executive': 'Theme 4: Executive Minimalist (Clean B2B)',
    'theme_5_retail_thermal_pos': 'Theme 5: Retail & Thermal POS (80mm/58mm)',
    'theme_6_royal_exporter': 'Theme 6: Royal Export & DGFT (IEC/DUNS/FSSAI)',
    'theme_7_colorful_gradient': 'Theme 7: Vibrant Brand Studio (Gradient)',
  };

  @override
  void initState() {
    super.initState();
    final b = ErpMobileApiService.currentBusiness ?? {};
    _nameCtrl = TextEditingController(text: b['business_name'] ?? '');
    _gstinCtrl = TextEditingController(text: b['gstin'] ?? '');
    _panCtrl = TextEditingController(text: b['pan_number'] ?? '');
    _cinCtrl = TextEditingController(text: b['cin_number'] ?? '');
    _fssaiCtrl = TextEditingController(text: b['fssai_license'] ?? '');
    _dunsCtrl = TextEditingController(text: b['duns_number'] ?? '');
    _iecCtrl = TextEditingController(text: b['iec_code'] ?? '');
    _tanCtrl = TextEditingController(text: b['tan_number'] ?? '');
    _msmeCtrl = TextEditingController(text: b['msme_udyam_number'] ?? '');
    _emailCtrl = TextEditingController(text: b['email'] ?? '');
    _phoneCtrl = TextEditingController(text: b['phone'] ?? '');
    _addrCtrl = TextEditingController(text: b['address_line1'] ?? '');
    _cityCtrl = TextEditingController(text: b['city'] ?? '');
    _pinCtrl = TextEditingController(text: b['pincode'] ?? '');
    _upiCtrl = TextEditingController(text: b['upi_id'] ?? '');

    _bankAccNameCtrl = TextEditingController(text: b['bank_account_name'] ?? b['business_name'] ?? '');
    _bankAccNoCtrl = TextEditingController(text: b['bank_account_number'] ?? '');
    _bankIfscCtrl = TextEditingController(text: b['bank_ifsc_code'] ?? '');
    _bankBranchCtrl = TextEditingController(text: b['bank_branch'] ?? '');
    _bankNameCtrl = TextEditingController(text: b['bank_name'] ?? '');

    _selectedTheme = b['invoice_theme'] ?? 'theme_1_gst_corporate';
    final invSet = ErpMobileApiService.currentInvoiceSettings ?? {};
    _defaultBillingAddrCtrl = TextEditingController(text: invSet['default_billing_address'] ?? b['address_line1'] ?? '');
    _defaultShippingAddrCtrl = TextEditingController(text: invSet['default_shipping_address'] ?? b['address_line1'] ?? '');
    _defaultPoNoCtrl = TextEditingController(text: invSet['default_po_number'] ?? '');
    _defaultTransportCtrl = TextEditingController(text: invSet['default_transport'] ?? 'Road / Surface Transport');
    _defaultEwayNoCtrl = TextEditingController(text: invSet['default_eway_number'] ?? '');
    _signatoryCaptionCtrl = TextEditingController(text: invSet['authorized_signatory_label'] ?? 'For ${b['business_name'] ?? 'Authorized Signatory'}');
    _securityPinCtrl = TextEditingController();
    _loadBankAccounts();
    _loadBiometricSettings();
  }

  Future<void> _loadBiometricSettings() async {
    final supported = await BiometricAuthService.isDeviceSupported();
    final enabled = await BiometricAuthService.isBiometricEnabled();
    final pin = await BiometricAuthService.getSecurityPin() ?? '';
    if (mounted) {
      setState(() {
        _biometricSupported = supported;
        _biometricEnabled = enabled;
        _securityPinCtrl.text = pin;
      });
    }
  }

  Future<void> _loadBankAccounts() async {
    final res = await ErpMobileApiService.getBankAccounts();
    if (mounted) {
      setState(() {
        _loadingBanks = false;
        if (res['status'] == 'success') {
          _bankAccounts = res['bank_accounts'] ?? [];
        }
      });
    }
  }

  Future<void> _setDefaultBankAccount(int id) async {
    final res = await ErpMobileApiService.setDefaultBankAccount(id);
    if (mounted) {
      if (res['status'] == 'success') {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: Color(0xFF059669), content: Text('Default bank account updated!')),
        );
        _loadBankAccounts();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to update default bank')),
        );
      }
    }
  }

  Future<void> _deleteBankAccount(int id, String name) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete Bank Account'),
        content: Text('Are you sure you want to delete bank account $name?'),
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

    if (confirm == true) {
      final res = await ErpMobileApiService.deleteBankAccount(id);
      if (mounted) {
        if (res['status'] == 'success') {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(backgroundColor: Color(0xFF059669), content: Text('Bank account deleted')),
          );
          _loadBankAccounts();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to delete bank account')),
          );
        }
      }
    }
  }

  Future<void> _showAddBankAccountDialog() async {
    final bankNameCtrl = TextEditingController();
    final accNameCtrl = TextEditingController(text: _nameCtrl.text);
    final accNoCtrl = TextEditingController();
    final ifscCtrl = TextEditingController();
    final branchCtrl = TextEditingController();
    final upiCtrl = TextEditingController();
    bool isDefault = false;

    await showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (context, setDlgState) => AlertDialog(
          title: const Row(
            children: [
              Icon(Icons.account_balance, color: Color(0xFF059669)),
              SizedBox(width: 8),
              Text('Add Bank Account', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ],
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: bankNameCtrl, decoration: const InputDecoration(labelText: 'Bank Name * (e.g. Bank of Baroda)')),
                TextField(controller: accNameCtrl, decoration: const InputDecoration(labelText: 'Account Holder Name *')),
                TextField(controller: accNoCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Account Number *')),
                TextField(controller: ifscCtrl, textCapitalization: TextCapitalization.characters, decoration: const InputDecoration(labelText: 'IFSC Code *')),
                TextField(controller: branchCtrl, decoration: const InputDecoration(labelText: 'Branch Name')),
                TextField(controller: upiCtrl, decoration: const InputDecoration(labelText: 'Merchant UPI ID (for QR)')),
                const SizedBox(height: 10),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: isDefault,
                  title: const Text('Set as Default Bank for Invoices', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  onChanged: (v) => setDlgState(() => isDefault = v ?? false),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
              onPressed: () async {
                if (bankNameCtrl.text.trim().isEmpty || accNoCtrl.text.trim().isEmpty || ifscCtrl.text.trim().isEmpty) {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please fill all required fields (*)')));
                  return;
                }
                Navigator.pop(ctx);
                final res = await ErpMobileApiService.createBankAccount({
                  'bank_name': bankNameCtrl.text.trim(),
                  'account_name': accNameCtrl.text.trim(),
                  'account_number': accNoCtrl.text.trim(),
                  'ifsc_code': ifscCtrl.text.trim().toUpperCase(),
                  'branch': branchCtrl.text.trim(),
                  'upi_id': upiCtrl.text.trim(),
                  'is_default': isDefault,
                });
                if (res['status'] == 'success') {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(backgroundColor: Color(0xFF059669), content: Text('Bank account added!')));
                  _loadBankAccounts();
                } else {
                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: Colors.red, content: Text(res['message'] ?? 'Failed to add bank account')));
                }
              },
              child: const Text('Save Bank Account'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _saveProfileAndSettings() async {
    setState(() => _saving = true);
    try {
      final res = await ErpMobileApiService.updateBusinessProfile({
        'business_name': _nameCtrl.text,
        'business_type': 'pvt_ltd',
        'gstin': _gstinCtrl.text,
        'pan_number': _panCtrl.text,
        'cin_number': _cinCtrl.text,
        'fssai_license': _fssaiCtrl.text,
        'duns_number': _dunsCtrl.text,
        'iec_code': _iecCtrl.text,
        'tan_number': _tanCtrl.text,
        'msme_udyam_number': _msmeCtrl.text,
        'email': _emailCtrl.text,
        'phone': _phoneCtrl.text,
        'address_line1': _addrCtrl.text,
        'city': _cityCtrl.text,
        'state_code': '27',
        'pincode': _pinCtrl.text,
        'upi_id': _upiCtrl.text,
        'bank_account_name': _bankAccNameCtrl.text,
        'bank_account_number': _bankAccNoCtrl.text,
        'bank_ifsc_code': _bankIfscCtrl.text,
        'bank_branch': _bankBranchCtrl.text,
        'bank_name': _bankNameCtrl.text,
        'invoice_theme': _selectedTheme,
      });

      if (res['business'] != null) {
        ErpMobileApiService.currentBusiness = res['business'];
      }
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Saved Invoice Theme, NEFT/RTGS/IMPS Settings & Business Profile!')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        // Section 1: Invoice Settings & 7 Theme Templates
        Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '1. Invoice Settings & 7 Theme Templates',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF4F46E5)),
                ),
                const SizedBox(height: 8),
                DropdownButtonFormField<String>(
                  initialValue: _selectedTheme,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'Select Active Invoice Theme (1 to 7)',
                    border: OutlineInputBorder(),
                  ),
                  items: _sevenThemes.entries
                      .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value, style: const TextStyle(fontSize: 12))))
                      .toList(),
                  onChanged: (v) => setState(() => _selectedTheme = v ?? 'theme_1_gst_corporate'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: _paperSize,
                  decoration: const InputDecoration(
                    labelText: 'Print Paper Size',
                    border: OutlineInputBorder(),
                  ),
                  items: const [
                    DropdownMenuItem(value: 'A4', child: Text('A4 Standard Tax Invoice')),
                    DropdownMenuItem(value: 'A5', child: Text('A5 Landscape Half-Page')),
                    DropdownMenuItem(value: 'Thermal_80mm', child: Text('Thermal POS 80mm (3-Inch)')),
                    DropdownMenuItem(value: 'Thermal_58mm', child: Text('Thermal POS 58mm (2-Inch)')),
                  ],
                  onChanged: (v) => setState(() => _paperSize = v ?? 'A4'),
                ),
                const SizedBox(height: 10),
                TextField(controller: _defaultBillingAddrCtrl, decoration: const InputDecoration(labelText: 'Billing Address (Default)')),
                TextField(controller: _defaultShippingAddrCtrl, decoration: const InputDecoration(labelText: 'Shipping Address (Default)')),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _defaultPoNoCtrl, decoration: const InputDecoration(labelText: 'PO Number'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _defaultEwayNoCtrl, decoration: const InputDecoration(labelText: 'E-Way Bill No.'))),
                  ],
                ),
                TextField(controller: _defaultTransportCtrl, decoration: const InputDecoration(labelText: 'Transport (Transporter / Vehicle No.)')),
                const SizedBox(height: 8),
                TextField(controller: _signatoryCaptionCtrl, decoration: const InputDecoration(labelText: 'Authorized Signatory Caption')),
                const SizedBox(height: 6),
                OutlinedButton.icon(
                  onPressed: () {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Select PNG/JPG Signature Image under Authorized Signatory Caption')),
                    );
                  },
                  icon: const Icon(Icons.draw_outlined, size: 16),
                  label: const Text('Upload Sign under Authorized Signatory Caption', style: TextStyle(fontSize: 12)),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),

        // Section 2: Multi-Bank Accounts Management (NEFT / RTGS / UPI QR)
        Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Expanded(
                      child: Text(
                        '2. Multi-Bank Accounts & Invoices',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF059669)),
                      ),
                    ),
                    FilledButton.icon(
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF059669),
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      ),
                      onPressed: _showAddBankAccountDialog,
                      icon: const Icon(Icons.add, size: 16),
                      label: const Text('Add Bank', style: TextStyle(fontSize: 12)),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                const Text(
                  'Manage multiple bank accounts (Bank of Baroda, HDFC, SBI, etc.). Select which bank appears on each invoice PDF.',
                  style: TextStyle(fontSize: 11, color: Colors.black54),
                ),
                const SizedBox(height: 10),

                if (_loadingBanks)
                  const Center(child: Padding(padding: EdgeInsets.all(12), child: CircularProgressIndicator()))
                else if (_bankAccounts.isNotEmpty) ...[
                  ..._bankAccounts.map((b) {
                    final bId = b['id'] as int;
                    final isDefault = b['is_default'] == true;
                    return Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: isDefault ? const Color(0xFFECFDF5) : const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: isDefault ? const Color(0xFF10B981) : const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Icon(Icons.account_balance, size: 16, color: Color(0xFF059669)),
                              const SizedBox(width: 6),
                              Text(b['bank_name'] ?? 'Bank', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                              const Spacer(),
                              if (isDefault)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(color: Colors.green.shade100, borderRadius: BorderRadius.circular(4)),
                                  child: const Text('Primary Default', style: TextStyle(fontSize: 10, color: Colors.green, fontWeight: FontWeight.bold)),
                                )
                              else
                                TextButton(
                                  onPressed: () => _setDefaultBankAccount(bId),
                                  style: TextButton.styleFrom(padding: EdgeInsets.zero, minimumSize: const Size(60, 24)),
                                  child: const Text('Set Default', style: TextStyle(fontSize: 11)),
                                ),
                              IconButton(
                                icon: const Icon(Icons.delete_outline, size: 18, color: Colors.red),
                                padding: EdgeInsets.zero,
                                constraints: const BoxConstraints(),
                                onPressed: () => _deleteBankAccount(bId, b['bank_name'] ?? ''),
                              ),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Text('A/C: ${b['account_number']} (${b['account_name']})', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                          Text('IFSC: ${b['ifsc_code']}${b['branch'] != null ? ' • Branch: ${b['branch']}' : ''}${b['upi_id'] != null && b['upi_id'] != '' ? ' • UPI: ${b['upi_id']}' : ''}',
                              style: const TextStyle(fontSize: 11, color: Colors.black54)),
                        ],
                      ),
                    );
                  }),
                  const SizedBox(height: 8),
                ],

                const Divider(height: 20),
                const Text('Primary Bank Details (Fallback):', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.black87)),
                const SizedBox(height: 6),
                TextField(controller: _bankAccNameCtrl, decoration: const InputDecoration(labelText: '1. Account Name (Beneficiary Name) *')),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _bankAccNoCtrl, decoration: const InputDecoration(labelText: '2. Account Number *'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _bankIfscCtrl, decoration: const InputDecoration(labelText: '3. IFSC Code *'))),
                  ],
                ),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _bankBranchCtrl, decoration: const InputDecoration(labelText: '4. Branch Name *'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _bankNameCtrl, decoration: const InputDecoration(labelText: 'Bank Name'))),
                  ],
                ),
                TextField(controller: _upiCtrl, decoration: const InputDecoration(labelText: 'Dynamic BHIM UPI VPA ID (merchant@upi)')),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),

        // Section 3: Statutory Registrations & Business Identity
        Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '3. Company Profile & Statutory Registrations',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 8),
                TextField(controller: _nameCtrl, decoration: const InputDecoration(labelText: 'Legal Business Name *')),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _gstinCtrl, decoration: const InputDecoration(labelText: 'GSTIN (15-Digit)'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _panCtrl, decoration: const InputDecoration(labelText: 'PAN Card No.'))),
                  ],
                ),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _cinCtrl, decoration: const InputDecoration(labelText: 'CIN Number (MCA)'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _fssaiCtrl, decoration: const InputDecoration(labelText: 'FSSAI Food License'))),
                  ],
                ),
                Row(
                  children: [
                    Expanded(child: TextField(controller: _dunsCtrl, decoration: const InputDecoration(labelText: 'D-U-N-S Number'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: _iecCtrl, decoration: const InputDecoration(labelText: 'IEC Code (DGFT)'))),
                  ],
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: _saving ? null : _saveProfileAndSettings,
                    icon: const Icon(Icons.save),
                    label: Text(_saving ? 'Saving...' : 'Save Theme, NEFT/RTGS/IMPS & Profile'),
                  ),
                ),
              ],
            ),
          ),
        ),

        // Section 4: Biometric Security & Mobile App Lock
        Card(
          elevation: 2,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.fingerprint_rounded, color: Color(0xFF4F46E5), size: 24),
                    SizedBox(width: 8),
                    Text('4. Biometric Security & App Lock', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                  ],
                ),
                const SizedBox(height: 6),
                const Text(
                  'Protect your business invoicing and customer data with Android biometric hardware (Fingerprint / Face ID) and a backup PIN.',
                  style: TextStyle(fontSize: 12, color: Colors.black54),
                ),
                const SizedBox(height: 12),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Biometric Fingerprint / Face Unlock', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  subtitle: Text(
                    _biometricSupported
                        ? 'Requires biometric scan when app is opened or resumed'
                        : 'Biometric sensor unavailable on this device (PIN lock will be used)',
                    style: const TextStyle(fontSize: 11),
                  ),
                  value: _biometricEnabled,
                  onChanged: (val) async {
                    if (val && _biometricSupported) {
                      final ok = await BiometricAuthService.authenticate(
                        localizedReason: 'Confirm fingerprint to activate biometric lock',
                      );
                      if (!ok) return;
                    }
                    await BiometricAuthService.setBiometricEnabled(val);
                    setState(() => _biometricEnabled = val);
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(val ? 'Biometric App Lock enabled!' : 'Biometric Lock disabled.')),
                      );
                    }
                  },
                ),
                const Divider(),
                const SizedBox(height: 4),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _securityPinCtrl,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        obscureText: true,
                        decoration: const InputDecoration(
                          labelText: 'Backup 4-Digit Security PIN',
                          hintText: 'e.g. 1234',
                          prefixIcon: Icon(Icons.pin, size: 20),
                          border: OutlineInputBorder(),
                          contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    FilledButton(
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF4F46E5),
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      ),
                      onPressed: () async {
                        if (_securityPinCtrl.text.trim().isNotEmpty) {
                          await BiometricAuthService.setSecurityPin(_securityPinCtrl.text.trim());
                          if (context.mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Backup Security PIN updated successfully!')),
                            );
                          }
                        }
                      },
                      child: const Text('Save PIN'),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),

        // Section 5: Account Session & Sign Out
        Card(
          elevation: 2,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.account_circle_outlined, color: Color(0xFF0F172A), size: 24),
                    SizedBox(width: 8),
                    Text('5. Account Session & Security', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  'Signed in as: ${ErpMobileApiService.currentUser?['name'] ?? 'User'} (${ErpMobileApiService.currentUser?['email'] ?? 'business email'})',
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                ),
                Text(
                  'Role: ${(ErpMobileApiService.currentUser?['role'] ?? 'business_admin').toString().toUpperCase()}',
                  style: const TextStyle(fontSize: 11, color: Colors.black54),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.red,
                      side: const BorderSide(color: Colors.red),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: () async {
                      final confirm = await showDialog<bool>(
                        context: context,
                        builder: (ctx) => AlertDialog(
                          title: const Text('Log Out of TaxKrit?'),
                          content: const Text('Are you sure you want to sign out? Your access token will be revoked on the server.'),
                          actions: [
                            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
                            FilledButton(
                              style: FilledButton.styleFrom(backgroundColor: Colors.red),
                              onPressed: () => Navigator.pop(ctx, true),
                              child: const Text('Log Out'),
                            ),
                          ],
                        ),
                      );

                      if (confirm == true) {
                        await ErpMobileApiService.logout();
                        if (context.mounted) {
                          Navigator.pushAndRemoveUntil(
                            context,
                            MaterialPageRoute(builder: (_) => const ErpLoginScreen()),
                            (r) => false,
                          );
                        }
                      }
                    },
                    icon: const Icon(Icons.logout_rounded),
                    label: const Text('Sign Out / Log Out of Mobile App', style: TextStyle(fontWeight: FontWeight.bold)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
