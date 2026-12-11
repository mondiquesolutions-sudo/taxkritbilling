import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class PayrollHrScreen extends StatefulWidget {
  final int initialTab;
  const PayrollHrScreen({super.key, this.initialTab = 0});

  @override
  State<PayrollHrScreen> createState() => _PayrollHrScreenState();
}

class _PayrollHrScreenState extends State<PayrollHrScreen> with SingleTickerProviderStateMixin {
  late TabController _tabCtrl;
  bool _loading = true;
  String _payMonth = '${DateTime.now().year}-${DateTime.now().month.toString().padLeft(2, '0')}';
  Map<String, dynamic> _stats = {};
  List<dynamic> _records = [];
  List<dynamic> _staff = [];
  List<dynamic> _leaves = [];
  List<dynamic> _attendances = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 4, initialIndex: widget.initialTab.clamp(0, 3), vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final res = await ErpMobileApiService.getPayroll(month: _payMonth);
    if (mounted) {
      setState(() {
        _stats = (res['stats'] ?? {}) as Map<String, dynamic>;
        _records = (res['records'] ?? []) as List<dynamic>;
        _staff = (res['staff_list'] ?? []) as List<dynamic>;
        _leaves = (res['leaves'] ?? []) as List<dynamic>;
        _attendances = (res['attendances'] ?? []) as List<dynamic>;
        _loading = false;
      });
    }
  }

  Future<void> _generate() async {
    setState(() => _loading = true);
    final res = await ErpMobileApiService.generatePayroll(_payMonth);
    if (mounted) {
      setState(() {
        _stats = (res['stats'] ?? _stats) as Map<String, dynamic>;
        _records = (res['records'] ?? _records) as List<dynamic>;
        _staff = (res['staff_list'] ?? _staff) as List<dynamic>;
        _leaves = (res['leaves'] ?? _leaves) as List<dynamic>;
        _attendances = (res['attendances'] ?? _attendances) as List<dynamic>;
        _loading = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Payroll synced for $_payMonth')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Payroll & HR'),
        backgroundColor: const Color(0xFF5B21B6),
        foregroundColor: Colors.white,
        bottom: TabBar(
          controller: _tabCtrl,
          isScrollable: true,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          indicatorColor: Colors.amberAccent,
          tabs: const [
            Tab(text: 'Monthly Payroll'),
            Tab(text: 'Staff & Salary Structure'),
            Tab(text: 'Leave Approvals'),
            Tab(text: 'Attendance Approvals'),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.person_add_alt_1_rounded),
            tooltip: 'Add Staff',
            onPressed: _openAddStaffSheet,
          ),
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : TabBarView(
              controller: _tabCtrl,
              children: [
                Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.all(12),
                      child: Row(
                        children: [
                          Expanded(
                            child: Text('Month: $_payMonth  •  Pending: ₹${_stats['pending_amount'] ?? 0}',
                                style: const TextStyle(fontWeight: FontWeight.bold)),
                          ),
                          FilledButton.icon(
                            onPressed: _generate,
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF6D28D9)),
                            icon: const Icon(Icons.sync, size: 18),
                            label: const Text('Sync Payroll'),
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: _records.isEmpty
                          ? const Center(child: Text('No payroll generated for this month. Tap Sync Payroll.'))
                          : ListView.builder(
                              padding: const EdgeInsets.symmetric(horizontal: 12),
                              itemCount: _records.length,
                              itemBuilder: (_, i) {
                                final r = _records[i] as Map<String, dynamic>;
                                final isPaid = r['payment_status'] == 'paid';
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  child: ListTile(
                                    title: Text(r['employee_name'] ?? 'Staff', style: const TextStyle(fontWeight: FontWeight.bold)),
                                    subtitle: Text(
                                      '${r['designation'] ?? 'Staff'} • ${r['present_days']}/${r['working_days']} days\nPF: ₹${r['pf_deduction'] ?? 0} • ESI: ₹${r['esi_deduction'] ?? 0} • TDS: ₹${r['tds_deduction'] ?? 0} | Net: ₹${r['net_salary']}',
                                      style: const TextStyle(fontSize: 12),
                                    ),
                                    isThreeLine: true,
                                    trailing: isPaid
                                        ? const Chip(label: Text('PAID', style: TextStyle(fontSize: 10, color: Color(0xFF065F46))), backgroundColor: Color(0xFFD1FAE5))
                                        : TextButton(
                                            onPressed: () async {
                                              await ErpMobileApiService.markPayrollPaid(r['id']);
                                              _load();
                                            },
                                            child: const Text('Mark Paid'),
                                          ),
                                  ),
                                );
                              },
                            ),
                    ),
                  ],
                ),
                Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(12, 12, 12, 6),
                      child: Row(
                        children: [
                          const Expanded(
                            child: Text(
                              'Staff & Salary Sheet Structure',
                              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                            ),
                          ),
                          FilledButton.icon(
                            onPressed: _openAddStaffSheet,
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF5B21B6)),
                            icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                            label: const Text('Add Staff'),
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: _staff.isEmpty
                          ? Center(
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  const Text('No staff members found.'),
                                  const SizedBox(height: 12),
                                  FilledButton.icon(
                                    onPressed: _openAddStaffSheet,
                                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF5B21B6)),
                                    icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                                    label: const Text('Add First Staff Member'),
                                  ),
                                ],
                              ),
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.all(12),
                              itemCount: _staff.length,
                              itemBuilder: (_, i) {
                                final u = _staff[i] as Map<String, dynamic>;
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: ListTile(
                                    leading: CircleAvatar(child: Text((u['name'] ?? 'S')[0].toUpperCase())),
                                    title: Text(u['name'] ?? 'Staff', style: const TextStyle(fontWeight: FontWeight.bold)),
                                    subtitle: Text('${u['designation'] ?? u['role']} • ${u['email'] ?? ''}'),
                                    trailing: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text('₹${u['salary'] ?? 0}', style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF5B21B6))),
                                        IconButton(
                                          icon: const Icon(Icons.tune_rounded, size: 20, color: Color(0xFF5B21B6)),
                                          tooltip: 'Edit Salary Structure',
                                          onPressed: () => _openEditSalaryStructureSheet(u),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                    ),
                  ],
                ),
                // TAB 3: Leave Approvals
                _leaves.isEmpty
                    ? const Center(child: Text('No leave requests found.'))
                    : ListView.builder(
                        padding: const EdgeInsets.all(12),
                        itemCount: _leaves.length,
                        itemBuilder: (_, i) {
                          final lv = _leaves[i] as Map<String, dynamic>;
                          final st = (lv['status'] ?? 'pending').toString();
                          return Card(
                            margin: const EdgeInsets.only(bottom: 8),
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
                                          '${lv['employee_name'] ?? 'Staff'} (${(lv['leave_type'] ?? '').toString().toUpperCase()})',
                                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                                        ),
                                      ),
                                      Chip(
                                        label: Text(st.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold)),
                                        backgroundColor: st == 'approved'
                                            ? const Color(0xFFD1FAE5)
                                            : (st == 'rejected' ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7)),
                                      ),
                                    ],
                                  ),
                                  Text('${lv['start_date']} to ${lv['end_date']} (${lv['total_days']} days)', style: const TextStyle(fontSize: 12)),
                                  if ((lv['reason'] ?? '').toString().isNotEmpty)
                                    Padding(
                                      padding: const EdgeInsets.only(top: 4),
                                      child: Text('Reason: ${lv['reason']}', style: const TextStyle(fontSize: 12, color: Colors.black54)),
                                    ),
                                  if (st == 'pending') ...[
                                    const SizedBox(height: 8),
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.end,
                                      children: [
                                        OutlinedButton(
                                          style: OutlinedButton.styleFrom(foregroundColor: Colors.red),
                                          onPressed: () async {
                                            await ErpMobileApiService.approveLeave(lv['id'] as int, 'rejected');
                                            _load();
                                          },
                                          child: const Text('Reject'),
                                        ),
                                        const SizedBox(width: 8),
                                        FilledButton(
                                          style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
                                          onPressed: () async {
                                            await ErpMobileApiService.approveLeave(lv['id'] as int, 'approved');
                                            _load();
                                          },
                                          child: const Text('Approve'),
                                        ),
                                      ],
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                // TAB 4: Attendance Approvals
                Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(12, 12, 12, 6),
                      child: Row(
                        children: [
                          const Expanded(
                            child: Text('Staff Attendance & Approvals', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                          ),
                          FilledButton.icon(
                            onPressed: _openMarkAttendanceSheet,
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0D9488)),
                            icon: const Icon(Icons.fact_check_outlined, size: 18),
                            label: const Text('Mark Attendance'),
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: _attendances.isEmpty
                          ? const Center(child: Text('No attendance records for this month.'))
                          : ListView.builder(
                              padding: const EdgeInsets.all(12),
                              itemCount: _attendances.length,
                              itemBuilder: (_, i) {
                                final att = _attendances[i] as Map<String, dynamic>;
                                final appSt = (att['approval_status'] ?? 'pending').toString();
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 8),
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
                                                '${att['employee_name'] ?? 'Staff'} • ${att['attendance_date']}',
                                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                                              ),
                                            ),
                                            Chip(
                                              label: Text(appSt.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold)),
                                              backgroundColor: appSt == 'approved'
                                                  ? const Color(0xFFD1FAE5)
                                                  : (appSt == 'rejected' ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7)),
                                            ),
                                          ],
                                        ),
                                        Text(
                                          'Status: ${(att['status'] ?? 'present').toString().toUpperCase()} • In: ${att['check_in_time'] ?? '—'} | Out: ${att['check_out_time'] ?? '—'} (${att['work_hours'] ?? 0} hrs)',
                                          style: const TextStyle(fontSize: 12, color: Colors.black54),
                                        ),
                                        if (appSt == 'pending') ...[
                                          const SizedBox(height: 8),
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.end,
                                            children: [
                                              OutlinedButton(
                                                style: OutlinedButton.styleFrom(foregroundColor: Colors.red),
                                                onPressed: () async {
                                                  await ErpMobileApiService.approveAttendance(att['id'] as int, 'rejected');
                                                  _load();
                                                },
                                                child: const Text('Reject'),
                                              ),
                                              const SizedBox(width: 8),
                                              FilledButton(
                                                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
                                                onPressed: () async {
                                                  await ErpMobileApiService.approveAttendance(att['id'] as int, 'approved');
                                                  _load();
                                                },
                                                child: const Text('Approve'),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                    ),
                  ],
                ),
              ],
            ),
    );
  }

  void _openMarkAttendanceSheet() {
    if (_staff.isEmpty) return;
    int selectedUserId = int.tryParse('${_staff.first['id']}') ?? 0;
    String selectedStatus = 'present';
    final dateCtrl = TextEditingController(text: DateTime.now().toIso8601String().substring(0, 10));
    final inCtrl = TextEditingController(text: '09:30');
    final outCtrl = TextEditingController(text: '18:30');
    bool isSaving = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(left: 16, right: 16, top: 16, bottom: MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Mark Staff Attendance', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                    IconButton(icon: const Icon(Icons.close), onPressed: isSaving ? null : () => Navigator.pop(ctx)),
                  ],
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<int>(
                  value: selectedUserId,
                  decoration: const InputDecoration(labelText: 'Staff Member *', border: OutlineInputBorder(), isDense: true),
                  items: _staff.map((u) => DropdownMenuItem<int>(
                    value: int.tryParse('${u['id']}') ?? 0,
                    child: Text('${u['name'] ?? 'Staff'}'),
                  )).toList(),
                  onChanged: (v) => setModalState(() => selectedUserId = v ?? selectedUserId),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: dateCtrl,
                        decoration: const InputDecoration(labelText: 'Date (YYYY-MM-DD) *', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        value: selectedStatus,
                        decoration: const InputDecoration(labelText: 'Status *', border: OutlineInputBorder(), isDense: true),
                        items: const [
                          DropdownMenuItem(value: 'present', child: Text('Present')),
                          DropdownMenuItem(value: 'half_day', child: Text('Half Day')),
                          DropdownMenuItem(value: 'absent', child: Text('Absent (LWP)')),
                          DropdownMenuItem(value: 'on_leave', child: Text('On Leave')),
                          DropdownMenuItem(value: 'holiday', child: Text('Holiday')),
                        ],
                        onChanged: (v) => setModalState(() => selectedStatus = v ?? 'present'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: inCtrl,
                        decoration: const InputDecoration(labelText: 'Check-In (HH:MM)', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: outCtrl,
                        decoration: const InputDecoration(labelText: 'Check-Out (HH:MM)', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                SizedBox(
                  height: 46,
                  child: FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0D9488)),
                    onPressed: isSaving
                        ? null
                        : () async {
                            setModalState(() => isSaving = true);
                            final res = await ErpMobileApiService.storeAttendance({
                              'user_id': selectedUserId,
                              'attendance_date': dateCtrl.text.trim(),
                              'status': selectedStatus,
                              'check_in_time': inCtrl.text.trim(),
                              'check_out_time': outCtrl.text.trim(),
                            });
                            if (!mounted) return;
                            setModalState(() => isSaving = false);
                            if (res['status'] == 'success') {
                              Navigator.pop(ctx);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(res['message']?.toString() ?? 'Attendance saved!'), backgroundColor: Colors.green),
                              );
                              _load();
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(res['message']?.toString() ?? 'Failed to save attendance'), backgroundColor: Colors.red),
                              );
                            }
                          },
                    child: Text(isSaving ? 'Saving...' : 'Save Attendance'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _openAddStaffSheet() {
    final nameCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final mobileCtrl = TextEditingController();
    final salaryCtrl = TextEditingController();
    final designationCtrl = TextEditingController();
    final departmentCtrl = TextEditingController();
    final joiningDateCtrl = TextEditingController(text: DateTime.now().toIso8601String().substring(0, 10));
    final panCtrl = TextEditingController();
    final uanCtrl = TextEditingController();
    final bankAccCtrl = TextEditingController();
    String selectedRole = 'staff';
    String selectedStatus = 'active';
    bool isSaving = false;

    showModalBottomSheet(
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
                    const Text('Add Staff & Salary Structure', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                    IconButton(icon: const Icon(Icons.close), onPressed: isSaving ? null : () => Navigator.pop(ctx)),
                  ],
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: nameCtrl,
                  decoration: const InputDecoration(labelText: 'Full Name *', border: OutlineInputBorder(), isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(labelText: 'Email Address *', border: OutlineInputBorder(), isDense: true),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: mobileCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: const InputDecoration(labelText: 'Mobile / Phone', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: salaryCtrl,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: const InputDecoration(labelText: 'Monthly Salary (₹)', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        value: selectedRole,
                        decoration: const InputDecoration(labelText: 'Role *', border: OutlineInputBorder(), isDense: true),
                        items: const [
                          DropdownMenuItem(value: 'staff', child: Text('Staff / Sales')),
                          DropdownMenuItem(value: 'manager', child: Text('Manager')),
                          DropdownMenuItem(value: 'ca', child: Text('Accountant / CA')),
                        ],
                        onChanged: (v) => setModalState(() => selectedRole = v ?? 'staff'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        value: selectedStatus,
                        decoration: const InputDecoration(labelText: 'Status *', border: OutlineInputBorder(), isDense: true),
                        items: const [
                          DropdownMenuItem(value: 'active', child: Text('Active')),
                          DropdownMenuItem(value: 'inactive', child: Text('Inactive')),
                        ],
                        onChanged: (v) => setModalState(() => selectedStatus = v ?? 'active'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: designationCtrl,
                        decoration: const InputDecoration(labelText: 'Designation', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: departmentCtrl,
                        decoration: const InputDecoration(labelText: 'Department', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: joiningDateCtrl,
                        decoration: const InputDecoration(labelText: 'Joining Date (YYYY-MM-DD)', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: panCtrl,
                        textCapitalization: TextCapitalization.characters,
                        decoration: const InputDecoration(labelText: 'PAN Number', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: uanCtrl,
                        decoration: const InputDecoration(labelText: 'UAN / PF Number', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: bankAccCtrl,
                        decoration: const InputDecoration(labelText: 'Salary Bank A/C', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                const Text('Default login password: TaxKrit@123', style: TextStyle(fontSize: 11, color: Colors.black54)),
                const SizedBox(height: 14),
                SizedBox(
                  height: 46,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF5B21B6)),
                    onPressed: isSaving
                        ? null
                        : () async {
                            if (nameCtrl.text.trim().isEmpty || emailCtrl.text.trim().isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Full Name and Email are required.'), backgroundColor: Colors.red),
                              );
                              return;
                            }
                            setModalState(() => isSaving = true);
                            final res = await ErpMobileApiService.createStaffMember({
                              'name': nameCtrl.text.trim(),
                              'email': emailCtrl.text.trim(),
                              'mobile': mobileCtrl.text.trim(),
                              'role': selectedRole,
                              'status': selectedStatus,
                              'salary': double.tryParse(salaryCtrl.text.trim()) ?? 0,
                              'designation': designationCtrl.text.trim(),
                              'department': departmentCtrl.text.trim(),
                              'joining_date': joiningDateCtrl.text.trim(),
                              'pan_number': panCtrl.text.trim(),
                              'uan_number': uanCtrl.text.trim(),
                              'bank_account': bankAccCtrl.text.trim(),
                            });
                            if (!mounted) return;
                            setModalState(() => isSaving = false);
                            if (res['status'] == 'success') {
                              Navigator.pop(ctx);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(res['message']?.toString() ?? 'Staff member added!'),
                                  backgroundColor: Colors.green,
                                ),
                              );
                              _load();
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(res['message']?.toString() ?? 'Failed to add staff'),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          },
                    icon: isSaving
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.save_rounded),
                    label: Text(isSaving ? 'Saving...' : 'Save Staff Member'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _openEditSalaryStructureSheet(Map<String, dynamic> u) {
    final int? userId = int.tryParse('${u['id']}');
    if (userId == null) return;
    final salaryCtrl = TextEditingController(text: '${u['salary'] ?? 0}');
    final designationCtrl = TextEditingController(text: '${u['designation'] ?? ''}');
    final departmentCtrl = TextEditingController(text: '${u['department'] ?? ''}');
    final joiningDateCtrl = TextEditingController(text: '${u['joining_date'] ?? ''}');
    final panCtrl = TextEditingController(text: '${u['pan_number'] ?? ''}');
    final uanCtrl = TextEditingController(text: '${u['uan_number'] ?? ''}');
    final bankAccCtrl = TextEditingController(text: '${u['bank_account'] ?? ''}');
    bool isSaving = false;

    showModalBottomSheet(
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
                        'Salary Structure — ${u['name'] ?? 'Staff'}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(icon: const Icon(Icons.close), onPressed: isSaving ? null : () => Navigator.pop(ctx)),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: salaryCtrl,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: const InputDecoration(labelText: 'Monthly Gross Salary (₹) *', border: OutlineInputBorder(), isDense: true),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: designationCtrl,
                        decoration: const InputDecoration(labelText: 'Designation', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: departmentCtrl,
                        decoration: const InputDecoration(labelText: 'Department', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: joiningDateCtrl,
                        decoration: const InputDecoration(labelText: 'Joining Date (YYYY-MM-DD)', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: panCtrl,
                        textCapitalization: TextCapitalization.characters,
                        decoration: const InputDecoration(labelText: 'PAN Number', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: uanCtrl,
                        decoration: const InputDecoration(labelText: 'UAN / PF Number', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: bankAccCtrl,
                        decoration: const InputDecoration(labelText: 'Salary Bank A/C', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                SizedBox(
                  height: 46,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF5B21B6)),
                    onPressed: isSaving
                        ? null
                        : () async {
                            final salary = double.tryParse(salaryCtrl.text.trim());
                            if (salary == null || salary < 0) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Please enter a valid monthly salary.'), backgroundColor: Colors.red),
                              );
                              return;
                            }
                            setModalState(() => isSaving = true);
                            final res = await ErpMobileApiService.updateStaffSalaryProfile(userId, {
                              'salary': salary,
                              'designation': designationCtrl.text.trim(),
                              'department': departmentCtrl.text.trim(),
                              'joining_date': joiningDateCtrl.text.trim(),
                              'pan_number': panCtrl.text.trim(),
                              'uan_number': uanCtrl.text.trim(),
                              'bank_account': bankAccCtrl.text.trim(),
                            });
                            if (!mounted) return;
                            setModalState(() => isSaving = false);
                            if (res['status'] == 'success') {
                              Navigator.pop(ctx);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(res['message']?.toString() ?? 'Salary structure updated!'),
                                  backgroundColor: Colors.green,
                                ),
                              );
                              _load();
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(res['message']?.toString() ?? 'Failed to update salary structure'),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          },
                    icon: isSaving
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.save_rounded),
                    label: Text(isSaving ? 'Saving...' : 'Save Salary Structure'),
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
