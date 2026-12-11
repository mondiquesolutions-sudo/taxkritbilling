import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class AiCopilotScreen extends StatefulWidget {
  const AiCopilotScreen({super.key});

  @override
  State<AiCopilotScreen> createState() => _AiCopilotScreenState();
}

class _AiCopilotScreenState extends State<AiCopilotScreen> {
  final TextEditingController _ctrl = TextEditingController();
  Map<String, dynamic> _pulse = {};
  bool _sending = false;
  final List<Map<String, dynamic>> _messages = [
    {
      'role': 'assistant',
      'text': 'Hello! I am TaxKrit AI Copilot. Ask about today\'s sales, overdue bills, GST liability, low stock, or bank balances.',
      'items': <dynamic>[],
    }
  ];

  @override
  void initState() {
    super.initState();
    _loadPulse();
  }

  Future<void> _loadPulse() async {
    final res = await ErpMobileApiService.getAiCopilotPulse();
    if (mounted && res['pulse'] is Map) {
      setState(() => _pulse = Map<String, dynamic>.from(res['pulse']));
    }
  }

  Future<void> _send(String prompt) async {
    final p = prompt.trim();
    if (p.isEmpty || _sending) return;
    _ctrl.clear();
    setState(() {
      _messages.add({'role': 'user', 'text': p, 'items': <dynamic>[]});
      _sending = true;
    });

    final res = await ErpMobileApiService.sendAiCopilotChat(p);
    if (mounted) {
      setState(() {
        _messages.add({
          'role': 'assistant',
          'text': res['reply'] ?? res['message'] ?? 'Done.',
          'items': (res['items'] ?? <dynamic>[]) as List<dynamic>,
        });
        _sending = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final chips = [
      "What are today's sales?",
      "Show overdue invoices",
      "What is my GST liability?",
      "Check low stock items",
      "Bank account balances",
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('TaxKrit AI Copilot'),
        backgroundColor: const Color(0xFF0E7490),
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _loadPulse),
        ],
      ),
      body: Column(
        children: [
          if (_pulse.isNotEmpty)
            Container(
              color: const Color(0xFFECFEFF),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _pulseChip('Today', '₹${_pulse['sales_today'] ?? 0}'),
                    _pulseChip('Month', '₹${_pulse['sales_month'] ?? 0}'),
                    _pulseChip('Receivable', '₹${_pulse['receivables'] ?? 0}'),
                    _pulseChip('Overdue', '${_pulse['overdue_count'] ?? 0}'),
                    _pulseChip('Low Stock', '${_pulse['low_stock_count'] ?? 0}'),
                  ],
                ),
              ),
            ),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            child: Row(
              children: chips
                  .map((c) => Padding(
                        padding: const EdgeInsets.only(right: 6),
                        child: ActionChip(
                          label: Text(c, style: const TextStyle(fontSize: 11)),
                          onPressed: () => _send(c),
                        ),
                      ))
                  .toList(),
            ),
          ),
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.all(12),
              itemCount: _messages.length,
              itemBuilder: (_, i) {
                final m = _messages[i];
                final isUser = m['role'] == 'user';
                final items = (m['items'] ?? <dynamic>[]) as List<dynamic>;
                return Align(
                  alignment: isUser ? Alignment.centerRight : Alignment.centerLeft,
                  child: Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(12),
                    constraints: const BoxConstraints(maxWidth: 320),
                    decoration: BoxDecoration(
                      color: isUser ? const Color(0xFF4F46E5) : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          m['text'] ?? '',
                          style: TextStyle(color: isUser ? Colors.white : Colors.black87, fontSize: 13),
                        ),
                        if (items.isNotEmpty) ...[
                          const Divider(height: 14),
                          ...items.map((it) => Padding(
                                padding: const EdgeInsets.only(bottom: 4),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Expanded(child: Text('${it['label'] ?? ''}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600))),
                                    Text('${it['value'] ?? ''}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF0E7490))),
                                  ],
                                ),
                              )),
                        ],
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
          if (_sending) const LinearProgressIndicator(minHeight: 2),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(10),
              child: Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _ctrl,
                      onSubmitted: _send,
                      decoration: InputDecoration(
                        hintText: 'Ask AI Copilot...',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filled(
                    onPressed: () => _send(_ctrl.text),
                    style: IconButton.styleFrom(backgroundColor: const Color(0xFF0E7490)),
                    icon: const Icon(Icons.send),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _pulseChip(String label, String val) {
    return Container(
      margin: const EdgeInsets.only(right: 8),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFA5F3FC)),
      ),
      child: Text('$label: $val', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF155E75))),
    );
  }
}
