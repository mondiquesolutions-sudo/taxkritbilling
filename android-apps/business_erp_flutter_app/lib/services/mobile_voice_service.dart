import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'erp_api_service.dart';
import 'theme_service.dart';

class MobileVoiceService {
  static void showVoiceAssistantModal(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => const _VoiceAssistantBottomSheet(),
    );
  }
}

class _VoiceAssistantBottomSheet extends StatefulWidget {
  const _VoiceAssistantBottomSheet();

  @override
  State<_VoiceAssistantBottomSheet> createState() => _VoiceAssistantBottomSheetState();
}

class _VoiceAssistantBottomSheetState extends State<_VoiceAssistantBottomSheet> with SingleTickerProviderStateMixin {
  final TextEditingController _promptCtrl = TextEditingController();
  bool _loading = false;
  String? _responseSpeech;
  Map<String, dynamic>? _responseData;
  late AnimationController _animCtrl;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(vsync: this, duration: const Duration(milliseconds: 1200))..repeat(reverse: true);
  }

  @override
  void dispose() {
    _animCtrl.dispose();
    _promptCtrl.dispose();
    super.dispose();
  }

  Future<void> _sendQuery(String query) async {
    final clean = query.trim();
    if (clean.isEmpty) return;

    setState(() {
      _loading = true;
      _responseSpeech = null;
      _responseData = null;
    });

    try {
      final token = ErpMobileApiService.bearerToken;
      final uri = Uri.parse('${ErpMobileApiService.baseUrl}/ai/voice-agent');
      final res = await http.post(
        uri,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          if (token != null) 'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'prompt': clean}),
      );

      final data = jsonDecode(res.body);
      if (mounted) {
        setState(() {
          _loading = false;
          _responseSpeech = data['speech_response'] ?? 'I analyzed your request.';
          _responseData = data['data'];
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _responseSpeech = 'Could not reach TaxKrit AI Server: $e';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = ThemeService.currentTheme;
    final isDark = ThemeService.isDarkMode;

    return Container(
      padding: EdgeInsets.only(
        top: 20,
        left: 20,
        right: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F172A) : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(28)),
        boxShadow: const [BoxShadow(color: Colors.black26, blurRadius: 20)],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: theme.primaryColor.withOpacity(0.15),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(Icons.mic_rounded, color: theme.primaryColor, size: 22),
                  ),
                  const SizedBox(width: 10),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'TaxKrit AI Voice Assistant',
                        style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                      ),
                      Text(
                        'Voice Accounting & Hands-Free Invoicing',
                        style: TextStyle(fontSize: 11, color: isDark ? Colors.white60 : Colors.black54),
                      ),
                    ],
                  ),
                ],
              ),
              IconButton(
                icon: const Icon(Icons.close_rounded),
                onPressed: () => Navigator.pop(context),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Response Banner
          if (_responseSpeech != null)
            Container(
              padding: const EdgeInsets.all(14),
              margin: const EdgeInsets.only(bottom: 14),
              decoration: BoxDecoration(
                color: theme.primaryColor.withOpacity(0.1),
                border: Border.all(color: theme.primaryColor.withOpacity(0.3)),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.volume_up_rounded, color: theme.primaryColor, size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      _responseSpeech!,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: isDark ? Colors.white : Colors.black87,
                      ),
                    ),
                  ),
                ],
              ),
            ),

          // Suggested Prompts Pills
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _buildPromptChip("Today's sales", theme),
                _buildPromptChip("GST liability", theme),
                _buildPromptChip("Total collection", theme),
                _buildPromptChip("Party balances", theme),
                _buildPromptChip("Create bill for ₹500", theme),
              ],
            ),
          ),
          const SizedBox(height: 14),

          // Input Bar with Mic & Send
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _promptCtrl,
                  decoration: InputDecoration(
                    hintText: "Speak or type: 'Today sale', 'Rahul balance'...",
                    hintStyle: TextStyle(fontSize: 12, color: isDark ? Colors.white38 : Colors.black38),
                    filled: true,
                    fillColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(16),
                      borderSide: BorderSide.none,
                    ),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  ),
                  onSubmitted: _sendQuery,
                ),
              ),
              const SizedBox(width: 8),
              if (_loading)
                Padding(
                  padding: const EdgeInsets.all(10),
                  child: SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(strokeWidth: 2.5, color: theme.primaryColor),
                  ),
                )
              else
                IconButton.filled(
                  style: IconButton.styleFrom(
                    backgroundColor: theme.primaryColor,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  icon: const Icon(Icons.arrow_upward_rounded, color: Colors.white),
                  onPressed: () => _sendQuery(_promptCtrl.text),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildPromptChip(String text, AppThemeOption theme) {
    return Padding(
      padding: const EdgeInsets.only(right: 6),
      child: ActionChip(
        label: Text(text, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
        backgroundColor: theme.primaryColor.withOpacity(0.08),
        side: BorderSide(color: theme.primaryColor.withOpacity(0.2)),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        onPressed: () {
          _promptCtrl.text = text;
          _sendQuery(text);
        },
      ),
    );
  }
}
