import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:http/http.dart' as http;
import 'package:printing/printing.dart';
import '../services/erp_api_service.dart';

class SendInvoiceScreen extends StatefulWidget {
  final int invoiceId;
  final String invoiceNumber;
  final String partyName;
  final String partyPhone;
  final String partyEmail;
  final double grandTotal;

  const SendInvoiceScreen({
    super.key,
    required this.invoiceId,
    required this.invoiceNumber,
    required this.partyName,
    required this.partyPhone,
    required this.partyEmail,
    required this.grandTotal,
  });

  @override
  State<SendInvoiceScreen> createState() => _SendInvoiceScreenState();
}

class _SendInvoiceScreenState extends State<SendInvoiceScreen> {
  late final TextEditingController _emailCtrl;
  late final TextEditingController _phoneCtrl;
  late final TextEditingController _messageCtrl;

  String _channel = 'both'; // 'both' | 'whatsapp' | 'email'
  bool _downloading = false;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _emailCtrl = TextEditingController(text: widget.partyEmail);
    _phoneCtrl = TextEditingController(text: widget.partyPhone);
    _messageCtrl = TextEditingController(
      text:
          'Dear ${widget.partyName},\n\nPlease find your invoice ${widget.invoiceNumber} for ₹${widget.grandTotal.toStringAsFixed(2)} attached.\n\nThank you for your business!\n\nTaxKrit GST ERP',
    );
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _messageCtrl.dispose();
    super.dispose();
  }

  void _showSnack(String msg, {bool error = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: error ? Colors.red.shade700 : const Color(0xFF059669),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    );
  }

  Future<void> _directPrintPdf() async {
    setState(() => _downloading = true);
    try {
      final pdfUrl = ErpMobileApiService.getPdfUrl(widget.invoiceId);
      final res = await http.get(Uri.parse(pdfUrl), headers: ErpMobileApiService.headers).timeout(const Duration(seconds: 25));
      final isPdf = res.bodyBytes.length >= 4 && res.bodyBytes[0] == 0x25 && res.bodyBytes[1] == 0x50 && res.bodyBytes[2] == 0x44 && res.bodyBytes[3] == 0x46;
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty && isPdf) {
        await Printing.layoutPdf(
          onLayout: (format) async => res.bodyBytes,
          name: '${widget.invoiceNumber.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_')}.pdf',
        );
      } else {
        final msg = (res.body.startsWith('<!DOCTYPE') || res.body.startsWith('<html'))
            ? 'Session expired. Please sign in again.'
            : 'Failed to fetch invoice PDF (${res.statusCode})';
        _showSnack(msg, error: true);
      }
    } catch (e) {
      _showSnack('Print Error: $e', error: true);
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Future<void> _sharePdfDirectly() async {
    setState(() => _downloading = true);
    try {
      final pdfUrl = ErpMobileApiService.getPdfUrl(widget.invoiceId);
      final res = await http.get(Uri.parse(pdfUrl), headers: ErpMobileApiService.headers).timeout(const Duration(seconds: 25));
      final isPdf = res.bodyBytes.length >= 4 && res.bodyBytes[0] == 0x25 && res.bodyBytes[1] == 0x50 && res.bodyBytes[2] == 0x44 && res.bodyBytes[3] == 0x46;
      if (res.statusCode == 200 && res.bodyBytes.isNotEmpty && isPdf) {
        await Printing.sharePdf(
          bytes: res.bodyBytes,
          filename: '${widget.invoiceNumber.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_')}.pdf',
        );
      } else {
        final msg = (res.body.startsWith('<!DOCTYPE') || res.body.startsWith('<html'))
            ? 'Session expired. Please sign in again.'
            : 'Failed to prepare PDF for sharing (${res.statusCode})';
        _showSnack(msg, error: true);
      }
    } catch (e) {
      _showSnack('Share Error: $e', error: true);
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Future<void> _sendViaWhatsApp() async {
    String rawPhone = _phoneCtrl.text.trim();
    String phone = rawPhone.replaceAll(RegExp(r'[^0-9]'), '');
    if (phone.isEmpty) {
      _showSnack('Please enter a valid phone number', error: true);
      return;
    }
    if (phone.length == 10) {
      phone = '91$phone';
    }

    setState(() => _sending = true);
    String? backendWaUrl;
    try {
      final res = await ErpMobileApiService.sendInvoice(widget.invoiceId, {
        'channel': 'whatsapp',
        'phone': rawPhone,
        'custom_message': _messageCtrl.text,
      });
      final waRes = (res['results'] is Map && res['results']['whatsapp'] is Map)
          ? Map<String, dynamic>.from(res['results']['whatsapp'])
          : <String, dynamic>{};

      if (waRes['provider'] == 'fast2sms' && waRes['success'] == true) {
        _showSnack(waRes['message']?.toString() ?? 'WhatsApp message sent via Fast2SMS!');
        return;
      }
      backendWaUrl = (waRes['whatsapp_url'] ?? waRes['fallback_link'] ?? '').toString();
    } catch (_) {
      // Fallback to direct WhatsApp launch below
    } finally {
      if (mounted) setState(() => _sending = false);
    }

    if (backendWaUrl != null && backendWaUrl.isNotEmpty) {
      try {
        final launched = await launchUrl(Uri.parse(backendWaUrl), mode: LaunchMode.externalApplication);
        if (launched) return;
      } catch (_) {}
    }

    final message = Uri.encodeComponent(_messageCtrl.text);

    // 1. Try native WhatsApp URI scheme
    final nativeUri = Uri.parse('whatsapp://send?phone=$phone&text=$message');
    try {
      final launched = await launchUrl(nativeUri, mode: LaunchMode.externalNonBrowserApplication);
      if (launched) return;
    } catch (_) {}

    // 2. Try api.whatsapp.com
    final apiUri = Uri.parse('https://api.whatsapp.com/send?phone=$phone&text=$message');
    try {
      final launched = await launchUrl(apiUri, mode: LaunchMode.externalApplication);
      if (launched) return;
    } catch (_) {}

    // 3. Fallback to wa.me
    final waUri = Uri.parse('https://wa.me/$phone?text=$message');
    try {
      final launched = await launchUrl(waUri, mode: LaunchMode.externalApplication);
      if (launched) return;
    } catch (_) {}

    _showSnack('Could not open WhatsApp. Please ensure WhatsApp or WhatsApp Business is installed.', error: true);
  }

  Future<void> _sendViaEmail() async {
    if (_emailCtrl.text.trim().isEmpty) {
      _showSnack('Please enter a valid email address', error: true);
      return;
    }
    setState(() => _sending = true);
    try {
      final res = await ErpMobileApiService.sendInvoice(widget.invoiceId, {
        'channel': 'email',
        'email': _emailCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        'custom_message': _messageCtrl.text,
      });
      if (res['status'] == 'success' || res['sent'] == true) {
        _showSnack(res['message']?.toString() ?? 'Invoice sent successfully via email!');
      } else {
        _showSnack(res['message'] ?? 'Failed to send invoice', error: true);
      }
    } catch (e) {
      _showSnack('Send error: $e', error: true);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _sendBoth() async {
    await _sendViaEmail();
    await _sendViaWhatsApp();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Send Invoice'),
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Invoice summary chip
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFEEF2FF),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFF818CF8)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.receipt_long, color: Color(0xFF4F46E5), size: 22),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          widget.invoiceNumber,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 15,
                            color: Color(0xFF4F46E5),
                            fontFamily: 'monospace',
                          ),
                        ),
                        Text(
                          '${widget.partyName} • ₹${widget.grandTotal.toStringAsFixed(2)}',
                          style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Channel selector
            const Text(
              'Send Channel',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
            ),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(
                  value: 'both',
                  label: Text('Both'),
                  icon: Icon(Icons.send, size: 15),
                ),
                ButtonSegment(
                  value: 'whatsapp',
                  label: Text('WhatsApp'),
                  icon: Icon(Icons.chat, size: 15),
                ),
                ButtonSegment(
                  value: 'email',
                  label: Text('Email'),
                  icon: Icon(Icons.email, size: 15),
                ),
              ],
              selected: {_channel},
              onSelectionChanged: (s) => setState(() => _channel = s.first),
            ),
            const SizedBox(height: 16),

            // Email field
            TextField(
              controller: _emailCtrl,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(
                labelText: 'Customer Email',
                prefixIcon: Icon(Icons.email_outlined),
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),

            // Phone field
            TextField(
              controller: _phoneCtrl,
              keyboardType: TextInputType.phone,
              decoration: const InputDecoration(
                labelText: 'Customer WhatsApp Phone',
                prefixIcon: Icon(Icons.phone_outlined),
                border: OutlineInputBorder(),
                hintText: '+91XXXXXXXXXX',
              ),
            ),
            const SizedBox(height: 10),

            // Custom message
            TextField(
              controller: _messageCtrl,
              maxLines: 5,
              decoration: const InputDecoration(
                labelText: 'Custom Message',
                prefixIcon: Icon(Icons.message_outlined),
                border: OutlineInputBorder(),
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 24),

            // Direct Mobile Print & Native PDF Share Row
            Row(
              children: [
                Expanded(
                  child: SizedBox(
                    height: 48,
                    child: OutlinedButton.icon(
                      onPressed: _downloading ? null : _directPrintPdf,
                      icon: _downloading
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : const Icon(Icons.print_rounded, color: Color(0xFF4F46E5)),
                      label: const Text('Direct Print', style: TextStyle(color: Color(0xFF4F46E5), fontWeight: FontWeight.bold)),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: Color(0xFF4F46E5)),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: SizedBox(
                    height: 48,
                    child: FilledButton.tonalIcon(
                      onPressed: _downloading ? null : _sharePdfDirectly,
                      icon: const Icon(Icons.share_rounded, color: Color(0xFF15803D)),
                      label: const Text('Share PDF', style: TextStyle(color: Color(0xFF15803D), fontWeight: FontWeight.bold)),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFFDCFCE7),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // WhatsApp button
            if (_channel == 'both' || _channel == 'whatsapp')
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: FilledButton.icon(
                    onPressed: _sendViaWhatsApp,
                    icon: const Icon(Icons.chat_bubble),
                    label: const Text('Send WhatsApp Message', style: TextStyle(fontWeight: FontWeight.bold)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF25D366),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),

            // Email button
            if (_channel == 'both' || _channel == 'email')
              SizedBox(
                width: double.infinity,
                height: 48,
                child: FilledButton.icon(
                  onPressed: _sending ? null : _sendViaEmail,
                  icon: _sending
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Icon(Icons.email),
                  label: Text(_sending ? 'Sending...' : 'Send via Email'),
                  style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
                ),
              ),

            // Both button
            if (_channel == 'both')
              Padding(
                padding: const EdgeInsets.only(top: 10),
                child: SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: FilledButton.icon(
                    onPressed: _sending ? null : _sendBoth,
                    icon: const Icon(Icons.send),
                    label: const Text('Send via Both (WhatsApp + Email)'),
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0F172A)),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
