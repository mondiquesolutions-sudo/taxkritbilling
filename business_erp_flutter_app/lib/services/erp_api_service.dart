import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ErpMobileApiService {
  // Live Production Server URL (Fallback: Cloud or Localhost)
  static String defaultProductionUrl = 'https://taxkritbilling.info/api/v1';
  static String baseUrl = defaultProductionUrl;
  static String? bearerToken;
  static String androidDeviceId = 'AND-BUSINESS-PRO-01';
  static Map<String, dynamic>? currentUser;
  static Map<String, dynamic>? currentBusiness;
  static Map<String, dynamic>? currentInvoiceSettings;
  static Map<String, dynamic>? currentLicense;
  static List<dynamic> allowedBranches = [];
  static Map<String, dynamic>? activeBranch;

  static bool get isLoggedIn => bearerToken != null && bearerToken!.isNotEmpty;

  /// Initialize Base URL from SharedPreferences or force live production server
  static Future<void> initConfig() async {
    final prefs = await SharedPreferences.getInstance();
    final savedUrl = prefs.getString('erp_server_url');
    if (savedUrl != null && savedUrl.contains('taxkritbilling.info')) {
      baseUrl = normalizeUrl(savedUrl);
    } else {
      baseUrl = defaultProductionUrl;
      await prefs.setString('erp_server_url', baseUrl);
    }
    bearerToken = prefs.getString('erp_token');
    final savedDeviceId = prefs.getString('erp_device_id');
    if (savedDeviceId != null && savedDeviceId.isNotEmpty) {
      androidDeviceId = savedDeviceId;
    }

    // Restore cached session data so user is never logged out
    final userJson = prefs.getString('erp_user');
    if (userJson != null) {
      try { currentUser = jsonDecode(userJson); } catch (_) {}
    }
    final bizJson = prefs.getString('erp_business');
    if (bizJson != null) {
      try { currentBusiness = jsonDecode(bizJson); } catch (_) {}
    }
    final licJson = prefs.getString('erp_license');
    if (licJson != null) {
      try { currentLicense = jsonDecode(licJson); } catch (_) {}
    }
    final branchJson = prefs.getString('erp_active_branch');
    if (branchJson != null) {
      try { activeBranch = jsonDecode(branchJson); } catch (_) {}
    }
  }

  static Future<void> saveSession({
    required String token,
    Map<String, dynamic>? user,
    Map<String, dynamic>? business,
    Map<String, dynamic>? license,
    Map<String, dynamic>? activeBranchData,
    List<dynamic>? branches,
  }) async {
    bearerToken = token;
    if (user != null) currentUser = user;
    if (business != null) currentBusiness = business;
    if (license != null) currentLicense = license;
    if (activeBranchData != null) activeBranch = activeBranchData;
    if (branches != null) allowedBranches = branches;

    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('erp_token', token);
    await prefs.setString('erp_server_url', baseUrl);
    if (user != null) await prefs.setString('erp_user', jsonEncode(user));
    if (business != null) await prefs.setString('erp_business', jsonEncode(business));
    if (license != null) await prefs.setString('erp_license', jsonEncode(license));
    if (activeBranchData != null) await prefs.setString('erp_active_branch', jsonEncode(activeBranchData));
  }

  /// Normalize server URL ensuring valid scheme and /api/v1 suffix
  static String normalizeUrl(String input) {
    String cleanUrl = input.trim();
    if (cleanUrl.isEmpty) return defaultProductionUrl;
    if (!cleanUrl.startsWith('http://') && !cleanUrl.startsWith('https://')) {
      cleanUrl = 'https://$cleanUrl';
    }
    cleanUrl = cleanUrl.replaceAll(RegExp(r'/+$'), '');
    if (!cleanUrl.endsWith('/api/v1')) {
      cleanUrl = '$cleanUrl/api/v1';
    }
    return cleanUrl;
  }

  /// Change server URL dynamically (e.g. for self-hosted / cPanel / custom domain)
  static Future<void> setServerUrl(String newUrl) async {
    baseUrl = normalizeUrl(newUrl);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('erp_server_url', baseUrl);
  }

  static Map<String, String> get headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Android-Device-Id': androidDeviceId,
        if (bearerToken != null) 'Authorization': 'Bearer $bearerToken',
      };

  static Future<Map<String, dynamic>> login({
    required String email,
    required String password,
    required String deviceId,
  }) async {
    androidDeviceId = deviceId;
    baseUrl = normalizeUrl(baseUrl);
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/auth/login'),
        headers: headers,
        body: jsonEncode({
          'email': email,
          'password': password,
          'android_device_id': deviceId,
        }),
      ).timeout(const Duration(seconds: 15));

      dynamic body;
      try {
        body = jsonDecode(res.body);
      } catch (_) {
        return {
          'status': 'error',
          'message': 'Server returned unexpected HTTP ${res.statusCode} response. Please verify the server URL ($baseUrl) and ensure the TaxKrit web service is running.'
        };
      }

      if (body is Map<String, dynamic>) {
        if (res.statusCode == 200 && body['access_token'] != null) {
          await saveSession(
            token: body['access_token'],
            user: body['user'],
            business: body['business'],
            license: body['license'],
            activeBranchData: body['active_branch'],
            branches: body['allowed_branches'] ?? [],
          );
          currentInvoiceSettings = body['invoice_settings'];
        }
        return body;
      }

      return {'status': 'error', 'message': 'Invalid response from server.'};
    } on SocketException catch (e) {
      return {'status': 'error', 'message': 'Cannot reach server at $baseUrl. Check your internet connection or server availability. ($e)'};
    } on HandshakeException catch (e) {
      return {'status': 'error', 'message': 'SSL Handshake failed for $baseUrl. ($e)'};
    } catch (e) {
      return {'status': 'error', 'message': 'Connection error: $e'};
    }
  }

  /// Logout user: revokes Sanctum token on backend, clears local cached session
  static Future<void> logout() async {
    try {
      if (bearerToken != null && bearerToken!.isNotEmpty) {
        await http.post(
          Uri.parse('$baseUrl/auth/logout'),
          headers: headers,
        ).timeout(const Duration(seconds: 5));
      }
    } catch (_) {
      // Ignore network failure during logout, ensure local state is wiped cleanly
    }

    bearerToken = null;
    currentUser = null;
    currentBusiness = null;
    currentLicense = null;
    activeBranch = null;
    allowedBranches = [];

    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('erp_token');
    await prefs.remove('erp_user');
    await prefs.remove('erp_business');
    await prefs.remove('erp_license');
    await prefs.remove('erp_active_branch');
  }

  static Future<Map<String, dynamic>> fetchSubscriptionPlans() async {
    baseUrl = normalizeUrl(baseUrl);
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/auth/plans'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': 'Failed to load subscription plans: $e'};
    }
  }

  static Future<Map<String, dynamic>> registerBusiness(Map<String, dynamic> data) async {
    baseUrl = normalizeUrl(baseUrl);
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/auth/register'),
        headers: headers,
        body: jsonEncode(data),
      ).timeout(const Duration(seconds: 30));

      final body = _safeJson(res);
      if (body['access_token'] != null) {
        await saveSession(
          token: body['access_token'],
          user: body['user'],
          business: body['business'],
          license: body['license'],
          activeBranchData: body['active_branch'],
          branches: body['allowed_branches'] ?? [],
        );
      }
      return body;
    } catch (e) {
      return {'status': 'error', 'message': 'Registration error: $e'};
    }
  }

  static Map<String, dynamic> _safeJson(http.Response res) {
    try {
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) {
        if (res.statusCode >= 400 && !decoded.containsKey('status')) {
          decoded['status'] = 'error';
        }
        return decoded;
      }
      return {'status': res.statusCode < 400 ? 'success' : 'error', 'data': decoded};
    } catch (_) {
      return {
        'status': 'error',
        'message': 'Server returned HTTP ${res.statusCode}: ${res.body.length > 250 ? res.body.substring(0, 250) : res.body}',
      };
    }
  }

  static Future<Map<String, dynamic>> getBranchesAndUsers() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/business/branches-and-users'), headers: headers).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createBranchGstin(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/branches'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createBusinessStaffUser(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/users'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> verifyLicenseKey(String licenseKey) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/license/verify'),
        headers: headers,
        body: jsonEncode({
          'license_key': licenseKey,
          'android_device_id': androidDeviceId,
        }),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getDashboard() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/dashboard'), headers: headers).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getInvoices(String documentType, {int? branchId}) async {
    try {
      var url = '$baseUrl/invoices?type=$documentType';
      if (branchId != null) {
        url += '&branch_id=$branchId&filter_branch=1';
      }
      final res = await http.get(
        Uri.parse(url),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> updateInvoiceSettings(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/invoice-settings'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createInvoice(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/invoices'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 20));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> convertDocument(int invoiceId) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/invoices/$invoiceId/convert'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> initiateGatewayCheckout(
    int invoiceId,
    String gateway,
    double amount,
  ) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/invoices/$invoiceId/pay-online'),
        headers: headers,
        body: jsonEncode({'gateway': gateway, 'amount': amount}),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> recordPayment(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/payments'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getInventory() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/inventory'), headers: headers).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createProduct(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/inventory/products'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getParties({String? type}) async {
    try {
      final url = type != null ? '$baseUrl/parties?type=$type' : '$baseUrl/parties';
      final res = await http.get(Uri.parse(url), headers: headers).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createParty(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/parties'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getGstReports(String startDate, String endDate) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/reports/gst?start_date=$startDate&end_date=$endDate'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> getAccountingReports(String startDate, String endDate) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/reports/accounting?start_date=$startDate&end_date=$endDate'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> updateBusinessProfile(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/profile'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  // =========================================================================
  // MULTI-BANK ACCOUNTS & INVOICE SWITCHER
  // =========================================================================

  static Future<Map<String, dynamic>> getBankAccounts() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/business/bank-accounts'), headers: headers).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> createBankAccount(Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/bank-accounts'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> updateBankAccount(int id, Map<String, dynamic> payload) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/bank-accounts/$id'),
        headers: headers,
        body: jsonEncode(payload),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> setDefaultBankAccount(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/business/bank-accounts/$id/set-default'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> deleteBankAccount(int id) async {
    try {
      final res = await http.delete(
        Uri.parse('$baseUrl/business/bank-accounts/$id'),
        headers: headers,
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  static Future<Map<String, dynamic>> switchInvoiceBank(int invoiceId, int? bankAccountId) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/invoices/$invoiceId/switch-bank'),
        headers: headers,
        body: jsonEncode({'bank_account_id': bankAccountId}),
      ).timeout(const Duration(seconds: 15));
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': '$e'};
    }
  }

  // =========================================================================
  // AI BILL SCANNER & AUTO PURCHASE BILL
  // =========================================================================

  static Future<Map<String, dynamic>> autoCreatePurchaseBill({
    required String filePath,
    required List<int> fileBytes,
    required String fileName,
  }) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/invoices/auto-create-from-bill'),
      );
      request.headers.addAll({
        'Accept': 'application/json',
        'X-Android-Device-Id': androidDeviceId,
        if (bearerToken != null) 'Authorization': 'Bearer $bearerToken',
      });
      request.files.add(http.MultipartFile.fromBytes(
        'bill_file',
        fileBytes,
        filename: fileName,
      ));

      final streamed = await request.send().timeout(const Duration(seconds: 45));
      final res = await http.Response.fromStream(streamed);
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': 'Upload error: $e'};
    }
  }

  static Future<Map<String, dynamic>> aiScanBill({
    required List<int> fileBytes,
    required String fileName,
  }) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/invoices/ai-scan-bill'),
      );
      request.headers.addAll({
        'Accept': 'application/json',
        'X-Android-Device-Id': androidDeviceId,
        if (bearerToken != null) 'Authorization': 'Bearer $bearerToken',
      });
      request.files.add(http.MultipartFile.fromBytes(
        'vendor_bill',
        fileBytes,
        filename: fileName,
      ));

      final streamed = await request.send().timeout(const Duration(seconds: 45));
      final res = await http.Response.fromStream(streamed);
      return _safeJson(res);
    } catch (e) {
      return {'status': 'error', 'message': 'AI scan server error: $e'};
    }
  }

  /// AI Bill Scan helper that accepts a File or file path
  static Future<Map<String, dynamic>> aiBillScan(dynamic fileOrPath) async {
    List<int> bytes;
    String name;
    if (fileOrPath is List<int>) {
      bytes = fileOrPath;
      name = 'bill_${DateTime.now().millisecondsSinceEpoch}.jpg';
    } else if (fileOrPath is File) {
      bytes = await fileOrPath.readAsBytes();
      name = fileOrPath.path.split(Platform.pathSeparator).last;
    } else if (fileOrPath is String) {
      final f = File(fileOrPath);
      bytes = await f.readAsBytes();
      name = fileOrPath.split(Platform.pathSeparator).last;
    } else {
      throw ArgumentError('Unsupported file type for aiBillScan');
    }
    return aiScanBill(fileBytes: bytes, fileName: name);
  }

  // =========================================================================
  // SEND INVOICE TO CUSTOMER (WhatsApp & Email)
  // =========================================================================

  /// Returns direct PDF download URL for the given invoice
  static String getPdfUrl(dynamic invoiceId) {
    final token = bearerToken ?? '';
    return '$baseUrl/invoices/$invoiceId/pdf?preview=1${token.isNotEmpty ? '&token=$token' : ''}';
  }

  static Future<Map<String, dynamic>> sendInvoice(
    dynamic invoiceId, [
    Map<String, dynamic>? data,
  ]) async {
    final payload = data ?? {};
    final res = await http.post(
      Uri.parse('$baseUrl/invoices/$invoiceId/send'),
      headers: headers,
      body: jsonEncode(payload),
    );
    return jsonDecode(res.body);
  }

  static Future<Map<String, dynamic>> lookupGstin(String gstin) async {
    final res = await http.get(
      Uri.parse('$baseUrl/parties/lookup-gstin/$gstin'),
      headers: headers,
    );
    return jsonDecode(res.body);
  }
}
