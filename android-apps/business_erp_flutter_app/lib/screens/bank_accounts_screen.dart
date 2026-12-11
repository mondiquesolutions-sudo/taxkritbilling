import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class BankAccountsScreen extends StatefulWidget {
  const BankAccountsScreen({super.key});

  @override
  State<BankAccountsScreen> createState() => _BankAccountsScreenState();
}

class _BankAccountsScreenState extends State<BankAccountsScreen> {
  List<dynamic> _accounts = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final res = await ErpMobileApiService.getBankAccounts();
    if (mounted) {
      setState(() {
        _accounts = (res['bank_accounts'] ?? res['accounts'] ?? []) as List<dynamic>;
        _loading = false;
      });
    }
  }

  void _showAddBankDialog() {
    final bankCtrl = TextEditingController();
    final holderCtrl = TextEditingController();
    final accCtrl = TextEditingController();
    final ifscCtrl = TextEditingController();
    final upiCtrl = TextEditingController();
    final balCtrl = TextEditingController(text: '0');

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Add Bank Account'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: bankCtrl, decoration: const InputDecoration(labelText: 'Bank Name *')),
              TextField(controller: holderCtrl, decoration: const InputDecoration(labelText: 'Account Holder Name *')),
              TextField(controller: accCtrl, decoration: const InputDecoration(labelText: 'Account Number *')),
              TextField(controller: ifscCtrl, decoration: const InputDecoration(labelText: 'IFSC Code *')),
              TextField(controller: upiCtrl, decoration: const InputDecoration(labelText: 'UPI ID (Optional)')),
              TextField(controller: balCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Opening Balance (₹)')),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          FilledButton(
            onPressed: () async {
              if (bankCtrl.text.trim().isEmpty || accCtrl.text.trim().isEmpty) return;
              Navigator.pop(ctx);
              await ErpMobileApiService.createBankAccount({
                'bank_name': bankCtrl.text.trim(),
                'account_holder_name': holderCtrl.text.trim(),
                'account_number': accCtrl.text.trim(),
                'ifsc_code': ifscCtrl.text.trim().toUpperCase(),
                'upi_id': upiCtrl.text.trim(),
                'opening_balance': double.tryParse(balCtrl.text.trim()) ?? 0,
              });
              _load();
            },
            child: const Text('Save Bank'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Bank Accounts & Balances'),
        backgroundColor: const Color(0xFF065F46),
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _showAddBankDialog,
        backgroundColor: const Color(0xFF059669),
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add),
        label: const Text('Add Bank'),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _accounts.isEmpty
              ? const Center(child: Text('No bank accounts configured yet. Tap + Add Bank.'))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(12),
                    itemCount: _accounts.length,
                    itemBuilder: (_, i) {
                      final b = _accounts[i] as Map<String, dynamic>;
                      final isDefault = b['is_default'] == true || b['is_default'] == 1;
                      final bal = b['current_balance'] ?? b['opening_balance'] ?? 0;
                      return Card(
                        margin: const EdgeInsets.only(bottom: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Icon(Icons.account_balance_rounded, color: Color(0xFF059669)),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      b['bank_name'] ?? 'Bank Account',
                                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                  if (isDefault)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFD1FAE5),
                                        borderRadius: BorderRadius.circular(20),
                                      ),
                                      child: const Text('DEFAULT', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF065F46))),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text('A/C: ${b['account_number'] ?? '—'}  •  IFSC: ${b['ifsc_code'] ?? '—'}', style: const TextStyle(fontSize: 12, color: Colors.black54)),
                              if ((b['upi_id'] ?? '').toString().isNotEmpty)
                                Text('UPI: ${b['upi_id']}', style: const TextStyle(fontSize: 12, color: Colors.black54)),
                              const SizedBox(height: 8),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text('Balance: ₹$bal', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFF065F46))),
                                  if (!isDefault)
                                    TextButton(
                                      onPressed: () async {
                                        await ErpMobileApiService.setDefaultBankAccount(b['id']);
                                        _load();
                                      },
                                      child: const Text('Set Default'),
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
    );
  }
}
