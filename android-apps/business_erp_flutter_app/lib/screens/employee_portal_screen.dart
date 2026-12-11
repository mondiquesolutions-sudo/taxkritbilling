import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class EmployeePortalScreen extends StatefulWidget {
  const EmployeePortalScreen({super.key});

  @override
  State<EmployeePortalScreen> createState() => _EmployeePortalScreenState();
}

class _EmployeePortalScreenState extends State<EmployeePortalScreen> with SingleTickerProviderStateMixin {
  late TabController _tabCtrl;
  bool _loading = true;
  bool _actionBusy = false;
  Map<String, dynamic>? _todayAttendance;
  Map<String, dynamic> _stats = {};
  List<dynamic> _attendances = [];
  List<dynamic> _leaves = [];
  List<dynamic> _payslips = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 3, vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final res = await ErpMobileApiService.getEmployeePortal();
    if (!mounted) return;
    setState(() {
      _todayAttendance = res['today_attendance'] as Map<String, dynamic>?;
      _stats = (res['stats'] ?? {}) as Map<String, dynamic>;
      _attendances = (res['attendances'] ?? []) as List<dynamic>;
      _leaves = (res['leaves'] ?? []) as List<dynamic>;
      _payslips = (res['payslips'] ?? []) as List<dynamic>;
      _loading = false;
    });
  }

  Future<void> _handleCheckIn() async {
    setState(() => _actionBusy = true);
    final res = await ErpMobileApiService.employeeCheckIn();
    if (!mounted) return;
    setState(() => _actionBusy = false);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? 'Checked in'),
        backgroundColor: res['status'] == 'success' ? Colors.green : Colors.red,
      ),
    );
    _load();
  }

  Future<void> _handleCheckOut() async {
    setState(() => _actionBusy = true);
    final res = await ErpMobileApiService.employeeCheckOut();
    if (!mounted) return;
    setState(() => _actionBusy = false);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? 'Checked out'),
        backgroundColor: res['status'] == 'success' ? Colors.green : Colors.red,
      ),
    );
    _load();
  }

  void _openApplyLeaveSheet() {
    String leaveType = 'casual';
    final startCtrl = TextEditingController(text: DateTime.now().toIso8601String().substring(0, 10));
    final endCtrl = TextEditingController(text: DateTime.now().toIso8601String().substring(0, 10));
    final reasonCtrl = TextEditingController();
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
                    const Text('Apply for Leave', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                    IconButton(icon: const Icon(Icons.close), onPressed: isSaving ? null : () => Navigator.pop(ctx)),
                  ],
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  value: leaveType,
                  decoration: const InputDecoration(labelText: 'Leave Type *', border: OutlineInputBorder(), isDense: true),
                  items: const [
                    DropdownMenuItem(value: 'casual', child: Text('Casual Leave (CL)')),
                    DropdownMenuItem(value: 'sick', child: Text('Sick Leave (SL)')),
                    DropdownMenuItem(value: 'earned', child: Text('Earned Leave (EL)')),
                    DropdownMenuItem(value: 'unpaid', child: Text('Unpaid Leave (LWP)')),
                    DropdownMenuItem(value: 'other', child: Text('Other')),
                  ],
                  onChanged: (v) => setModalState(() => leaveType = v ?? 'casual'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: startCtrl,
                        decoration: const InputDecoration(labelText: 'From (YYYY-MM-DD) *', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: endCtrl,
                        decoration: const InputDecoration(labelText: 'To (YYYY-MM-DD) *', border: OutlineInputBorder(), isDense: true),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Reason *', border: OutlineInputBorder(), isDense: true),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  height: 46,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF047857)),
                    onPressed: isSaving
                        ? null
                        : () async {
                            if (reasonCtrl.text.trim().isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Please enter a reason.'), backgroundColor: Colors.red),
                              );
                              return;
                            }
                            setModalState(() => isSaving = true);
                            final res = await ErpMobileApiService.employeeApplyLeave({
                              'leave_type': leaveType,
                              'start_date': startCtrl.text.trim(),
                              'end_date': endCtrl.text.trim(),
                              'reason': reasonCtrl.text.trim(),
                            });
                            if (!mounted) return;
                            setModalState(() => isSaving = false);
                            if (res['status'] == 'success') {
                              Navigator.pop(ctx);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(res['message']?.toString() ?? 'Leave submitted!'), backgroundColor: Colors.green),
                              );
                              _load();
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(res['message']?.toString() ?? 'Failed to submit leave'), backgroundColor: Colors.red),
                              );
                            }
                          },
                    icon: isSaving
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.send_rounded),
                    label: Text(isSaving ? 'Submitting...' : 'Submit Leave Request'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final userName = ErpMobileApiService.currentUser?['name'] ?? 'Employee';
    final hasIn = _todayAttendance != null && (_todayAttendance!['check_in_time']?.toString().isNotEmpty ?? false);
    final hasOut = _todayAttendance != null && (_todayAttendance!['check_out_time']?.toString().isNotEmpty ?? false);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Employee Portal'),
        backgroundColor: const Color(0xFF047857),
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
        bottom: TabBar(
          controller: _tabCtrl,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          indicatorColor: Colors.amberAccent,
          tabs: const [
            Tab(text: 'Attendance'),
            Tab(text: 'Leaves'),
            Tab(text: 'Salary Slips'),
          ],
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.all(12),
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(colors: [Color(0xFF065F46), Color(0xFF0F766E)]),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Welcome, $userName', style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold)),
                      const SizedBox(height: 4),
                      Text(
                        'Present: ${_stats['present_this_month'] ?? 0}d • Approved Leaves: ${_stats['approved_leaves'] ?? 0}d • Latest Pay: ₹${_stats['latest_net_salary'] ?? 0}',
                        style: const TextStyle(color: Colors.white70, fontSize: 12),
                      ),
                      const SizedBox(height: 10),
                      if (!hasIn)
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton.icon(
                            style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: const Color(0xFF065F46)),
                            onPressed: _actionBusy ? null : _handleCheckIn,
                            icon: const Icon(Icons.login_rounded),
                            label: const Text('Check In Now', style: TextStyle(fontWeight: FontWeight.bold)),
                          ),
                        )
                      else if (!hasOut)
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                'Checked In: ${_todayAttendance!['check_in_time']}',
                                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
                              ),
                            ),
                            FilledButton.icon(
                              style: FilledButton.styleFrom(backgroundColor: Colors.amber, foregroundColor: Colors.black87),
                              onPressed: _actionBusy ? null : _handleCheckOut,
                              icon: const Icon(Icons.logout_rounded, size: 18),
                              label: const Text('Check Out'),
                            ),
                          ],
                        )
                      else
                        Text(
                          'Today: ${_todayAttendance!['check_in_time']} – ${_todayAttendance!['check_out_time']} (${_todayAttendance!['work_hours']} hrs)',
                          style: const TextStyle(color: Colors.greenAccent, fontWeight: FontWeight.bold, fontSize: 12.5),
                        ),
                    ],
                  ),
                ),
                Expanded(
                  child: TabBarView(
                    controller: _tabCtrl,
                    children: [
                      _attendances.isEmpty
                          ? const Center(child: Text('No attendance records yet. Tap Check In Now above.'))
                          : ListView.builder(
                              padding: const EdgeInsets.symmetric(horizontal: 12),
                              itemCount: _attendances.length,
                              itemBuilder: (_, i) {
                                final a = _attendances[i] as Map<String, dynamic>;
                                final appStatus = (a['approval_status'] ?? 'pending').toString();
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: ListTile(
                                    leading: const Icon(Icons.event_available, color: Color(0xFF047857)),
                                    title: Text('${a['attendance_date']} • ${(a['status'] ?? 'present').toString().toUpperCase()}',
                                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                    subtitle: Text('In: ${a['check_in_time'] ?? '—'} | Out: ${a['check_out_time'] ?? '—'} (${a['work_hours'] ?? 0} hrs)'),
                                    trailing: Chip(
                                      label: Text(appStatus.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold)),
                                      backgroundColor: appStatus == 'approved'
                                          ? const Color(0xFFD1FAE5)
                                          : (appStatus == 'rejected' ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7)),
                                    ),
                                  ),
                                );
                              },
                            ),
                      Column(
                        children: [
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text('My Leave Requests', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                                FilledButton.icon(
                                  style: FilledButton.styleFrom(backgroundColor: const Color(0xFF047857)),
                                  onPressed: _openApplyLeaveSheet,
                                  icon: const Icon(Icons.add, size: 18),
                                  label: const Text('Apply Leave'),
                                ),
                              ],
                            ),
                          ),
                          Expanded(
                            child: _leaves.isEmpty
                                ? const Center(child: Text('No leave requests yet.'))
                                : ListView.builder(
                                    padding: const EdgeInsets.symmetric(horizontal: 12),
                                    itemCount: _leaves.length,
                                    itemBuilder: (_, i) {
                                      final l = _leaves[i] as Map<String, dynamic>;
                                      final st = (l['status'] ?? 'pending').toString();
                                      return Card(
                                        margin: const EdgeInsets.only(bottom: 8),
                                        child: ListTile(
                                          title: Text('${(l['leave_type'] ?? '').toString().toUpperCase()} (${l['total_days']}d)',
                                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                          subtitle: Text('${l['start_date']} to ${l['end_date']}\n${l['reason'] ?? ''}'),
                                          isThreeLine: true,
                                          trailing: Chip(
                                            label: Text(st.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold)),
                                            backgroundColor: st == 'approved'
                                                ? const Color(0xFFD1FAE5)
                                                : (st == 'rejected' ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7)),
                                          ),
                                        ),
                                      );
                                    },
                                  ),
                          ),
                        ],
                      ),
                      _payslips.isEmpty
                          ? const Center(child: Text('No salary slips generated yet.'))
                          : ListView.builder(
                              padding: const EdgeInsets.symmetric(horizontal: 12),
                              itemCount: _payslips.length,
                              itemBuilder: (_, i) {
                                final r = _payslips[i] as Map<String, dynamic>;
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: ListTile(
                                    leading: const Icon(Icons.receipt_long, color: Color(0xFF4F46E5)),
                                    title: Text('Payslip • ${r['pay_month']}', style: const TextStyle(fontWeight: FontWeight.bold)),
                                    subtitle: Text(
                                      'Gross: ₹${r['gross_salary']} | PF: ₹${r['pf_deduction']} • ESI: ₹${r['esi_deduction']} • TDS: ₹${r['tds_deduction']}\nDays: ${r['present_days']}/${r['working_days']}',
                                      style: const TextStyle(fontSize: 11.5),
                                    ),
                                    isThreeLine: true,
                                    trailing: Column(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      crossAxisAlignment: CrossAxisAlignment.end,
                                      children: [
                                        Text('₹${r['net_salary']}', style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF047857))),
                                        Text((r['payment_status'] ?? 'pending').toString().toUpperCase(), style: const TextStyle(fontSize: 10)),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                    ],
                  ),
                ),
              ],
            ),
    );
  }
}
