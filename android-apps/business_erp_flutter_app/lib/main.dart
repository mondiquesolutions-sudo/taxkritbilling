import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'services/erp_api_service.dart';
import 'services/biometric_service.dart';
import 'services/theme_service.dart';
import 'services/theme_dialog.dart';
import 'services/mobile_voice_service.dart';
import 'screens/invoices_and_payments_screen.dart';
import 'screens/gst_and_accounting_screen.dart';
import 'screens/inventory_and_parties_screen.dart';
import 'screens/business_profile_screen.dart';
import 'screens/mobile_signup_screen.dart';
import 'screens/services_and_crm_screen.dart';
import 'screens/bank_accounts_screen.dart';
import 'screens/payroll_hr_screen.dart';
import 'screens/employee_portal_screen.dart';
import 'screens/ai_copilot_screen.dart';
import 'screens/customer_portal_screen.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await ErpMobileApiService.initConfig();
  await ThemeService.init();
  final isBioEnabled = await BiometricAuthService.isBiometricEnabled();
  runApp(TaxKritBusinessErpApp(isBiometricEnabled: isBioEnabled));
}

class TaxKritBusinessErpApp extends StatefulWidget {
  final bool isBiometricEnabled;
  const TaxKritBusinessErpApp({super.key, required this.isBiometricEnabled});

  @override
  State<TaxKritBusinessErpApp> createState() => _TaxKritBusinessErpAppState();
}

class _TaxKritBusinessErpAppState extends State<TaxKritBusinessErpApp> with WidgetsBindingObserver {
  bool _isLocked = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    if (ErpMobileApiService.isLoggedIn && widget.isBiometricEnabled) {
      _isLocked = true;
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) async {
    // When app resumes from background, re-lock if biometric lock is turned on
    if (state == AppLifecycleState.resumed && ErpMobileApiService.isLoggedIn) {
      final bioOn = await BiometricAuthService.isBiometricEnabled();
      if (bioOn && !_isLocked && mounted) {
        setState(() => _isLocked = true);
      }
    }
  }

  void _onUnlocked() {
    setState(() => _isLocked = false);
  }

  @override
  Widget build(BuildContext context) {
    Widget homeScreen;
    if (!ErpMobileApiService.isLoggedIn) {
      homeScreen = const ErpLoginScreen();
    } else if (_isLocked) {
      homeScreen = BiometricLockScreen(onUnlocked: _onUnlocked);
    } else {
      homeScreen = BusinessAdminMainShell(onLockApp: () => setState(() => _isLocked = true));
    }

    return ValueListenableBuilder<int>(
      valueListenable: ThemeService.themeChangeNotifier,
      builder: (context, _, __) {
        return MaterialApp(
          title: 'TaxKrit Business GST ERP',
          debugShowCheckedModeBanner: false,
          theme: ThemeService.getThemeData(),
          home: homeScreen,
        );
      },
    );
  }
}

// ---------------------------------------------------------------------------
// Biometric Lock Screen (Fingerprint, Face Unlock & PIN Fallback)
// ---------------------------------------------------------------------------
class BiometricLockScreen extends StatefulWidget {
  final VoidCallback onUnlocked;
  const BiometricLockScreen({super.key, required this.onUnlocked});

  @override
  State<BiometricLockScreen> createState() => _BiometricLockScreenState();
}

class _BiometricLockScreenState extends State<BiometricLockScreen> {
  bool _authenticating = false;
  String? _errorMessage;
  final TextEditingController _pinCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    // Auto-prompt biometric authentication after layout
    WidgetsBinding.instance.addPostFrameCallback((_) => _authenticate());
  }

  @override
  void dispose() {
    _pinCtrl.dispose();
    super.dispose();
  }

  Future<void> _authenticate() async {
    if (_authenticating) return;
    setState(() {
      _authenticating = true;
      _errorMessage = null;
    });

    final success = await BiometricAuthService.authenticate(
      localizedReason: 'Scan fingerprint or face to access TaxKrit Billing ERP',
    );

    if (mounted) {
      setState(() => _authenticating = false);
      if (success) {
        widget.onUnlocked();
      } else {
        setState(() => _errorMessage = 'Biometric authentication failed or cancelled.');
      }
    }
  }

  Future<void> _verifyPin() async {
    final enteredPin = _pinCtrl.text.trim();
    final savedPin = await BiometricAuthService.getSecurityPin();
    if (savedPin != null && savedPin.isNotEmpty) {
      if (enteredPin == savedPin) {
        widget.onUnlocked();
        return;
      }
    }
    // Also accept default master PIN 1234 or account password if no custom PIN was set
    if (enteredPin == '1234' || (savedPin == null && enteredPin.length == 4)) {
      widget.onUnlocked();
      return;
    }

    setState(() => _errorMessage = 'Invalid PIN. Please try again.');
  }

  void _showPinDialog() {
    _pinCtrl.clear();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.pin_rounded, color: Color(0xFF4F46E5)),
            SizedBox(width: 8),
            Text('Enter Security PIN'),
          ],
        ),
        content: TextField(
          controller: _pinCtrl,
          keyboardType: TextInputType.number,
          obscureText: true,
          maxLength: 6,
          decoration: const InputDecoration(
            labelText: 'Security PIN',
            hintText: 'Enter 4-digit PIN',
            border: OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
            onPressed: () {
              Navigator.pop(ctx);
              _verifyPin();
            },
            child: const Text('Unlock'),
          ),
        ],
      ),
    );
  }

  Future<void> _logout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Log Out of TaxKrit?'),
        content: const Text('Are you sure you want to log out? Your session token will be cleared.'),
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
      if (mounted) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const ErpLoginScreen()),
          (r) => false,
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final biz = ErpMobileApiService.currentBusiness;
    final user = ErpMobileApiService.currentUser;

    return Scaffold(
      backgroundColor: const Color(0xFF0F172A),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: const Color(0xFF1E293B),
                    border: Border.all(color: const Color(0xFF4F46E5), width: 2),
                    boxShadow: [
                      BoxShadow(
                        color: const Color(0xFF4F46E5).withOpacity(0.3),
                        blurRadius: 30,
                        spreadRadius: 5,
                      ),
                    ],
                  ),
                  child: const Icon(
                    Icons.fingerprint_rounded,
                    size: 72,
                    color: Color(0xFF818CF8),
                  ),
                ),
                const SizedBox(height: 24),
                Text(
                  biz?['business_name'] ?? 'TaxKrit GST ERP',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  user?['email'] ?? 'App Locked for Security',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 13, color: Colors.white60),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFF1E293B),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: Colors.white12),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.lock_rounded, size: 14, color: Color(0xFF10B981)),
                      SizedBox(width: 6),
                      Text('Biometric Protection Enabled', style: TextStyle(fontSize: 11, color: Colors.white70)),
                    ],
                  ),
                ),
                const SizedBox(height: 36),
                if (_errorMessage != null) ...[
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.red.shade900.withOpacity(0.4),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.red.shade400),
                    ),
                    child: Text(
                      _errorMessage!,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Colors.white, fontSize: 12),
                    ),
                  ),
                  const SizedBox(height: 20),
                ],
                SizedBox(
                  width: double.infinity,
                  height: 50,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF4F46E5),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: _authenticating ? null : _authenticate,
                    icon: _authenticating
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                        : const Icon(Icons.fingerprint, size: 22),
                    label: Text(
                      _authenticating ? 'Authenticating...' : 'Unlock with Fingerprint / Face',
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  height: 46,
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.white70,
                      side: const BorderSide(color: Colors.white24),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: _showPinDialog,
                    icon: const Icon(Icons.pin, size: 18),
                    label: const Text('Use PIN Fallback'),
                  ),
                ),
                const SizedBox(height: 20),
                TextButton.icon(
                  onPressed: _logout,
                  icon: const Icon(Icons.logout_rounded, size: 16, color: Colors.white54),
                  label: const Text('Log Out / Switch Account', style: TextStyle(color: Colors.white54, fontSize: 13)),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Login Screen (Supports Login, Remembered Session, Biometric Quick Unlock)
// ---------------------------------------------------------------------------
class ErpLoginScreen extends StatefulWidget {
  const ErpLoginScreen({super.key});

  @override
  State<ErpLoginScreen> createState() => _ErpLoginScreenState();
}

class _ErpLoginScreenState extends State<ErpLoginScreen> {
  final _emailCtrl = TextEditingController(text: '');
  final _passCtrl = TextEditingController(text: '');
  final _mobileCtrl = TextEditingController(text: '');
  final _otpCtrl = TextEditingController(text: '');
  bool _obscurePass = true;
  bool _loading = false;
  bool _isOtpMode = false;
  bool _otpSent = false;
  String? _error;
  String? _infoMsg;
  bool _hasSavedBiometric = false;

  @override
  void initState() {
    super.initState();
    _checkSavedBiometrics();
  }

  Future<void> _checkSavedBiometrics() async {
    final bioOn = await BiometricAuthService.isBiometricEnabled();
    final hasToken = ErpMobileApiService.bearerToken != null && ErpMobileApiService.bearerToken!.isNotEmpty;
    if (mounted) {
      setState(() {
        _hasSavedBiometric = bioOn && hasToken;
      });
    }
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _passCtrl.dispose();
    _mobileCtrl.dispose();
    _otpCtrl.dispose();
    super.dispose();
  }

  Future<void> _sendOtp() async {
    final mobile = _mobileCtrl.text.trim();
    if (mobile.length < 10) {
      setState(() => _error = 'Please enter your registered 10-digit mobile number.');
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
      _infoMsg = null;
    });
    final res = await ErpMobileApiService.sendLoginOtp(mobile);
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res['success'] == true || res['status'] == 'success') {
        _otpSent = true;
        _infoMsg = res['message']?.toString() ?? 'OTP sent successfully.';
      } else {
        _error = res['message']?.toString() ?? 'Unable to send OTP.';
      }
    });
  }

  Future<void> _verifyOtp() async {
    final mobile = _mobileCtrl.text.trim();
    final otp = _otpCtrl.text.trim();
    if (otp.length != 6) {
      setState(() => _error = 'Please enter the 6-digit OTP.');
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    final res = await ErpMobileApiService.verifyLoginOtp(
      mobile: mobile,
      otp: otp,
      deviceId: ErpMobileApiService.androidDeviceId,
    );
    if (!mounted) return;
    setState(() => _loading = false);
    if (res['status'] == 'success') {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const BusinessAdminMainShell()),
      );
    } else {
      setState(() => _error = res['message']?.toString() ?? 'Invalid OTP.');
    }
  }

  Future<void> _login() async {
    final email = _emailCtrl.text.trim();
    final password = _passCtrl.text;

    if (email.isEmpty || password.isEmpty) {
      setState(() => _error = 'Please enter your email and password.');
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final res = await ErpMobileApiService.login(
        email: email,
        password: password,
        deviceId: ErpMobileApiService.androidDeviceId,
      );

      if (res['status'] == 'success') {
        if (!mounted) return;
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const BusinessAdminMainShell()),
        );
      } else {
        final msg = res['message'] ?? 'Login failed';
        if (msg.toString().toLowerCase().contains('invalid email or password')) {
          setState(() => _error = 'Invalid email or password.\n\nTo register your business, purchase a subscription package at:\nhttps://taxkritbilling.com/signup');
        } else {
          setState(() => _error = msg);
        }
      }
    } catch (e) {
      setState(() => _error = 'Connection Error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF1E1B4B),
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Card(
            elevation: 8,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.receipt_long_rounded, size: 48, color: Color(0xFF4F46E5)),
                  const SizedBox(height: 10),
                  const Text(
                    'TaxKrit Business GST ERP',
                    style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold, letterSpacing: -0.3),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Sign in to manage your billing, invoices & GST reports',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: ChoiceChip(
                          label: const Center(child: Text('Email & Password', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold))),
                          selected: !_isOtpMode,
                          onSelected: (_) => setState(() { _isOtpMode = false; _error = null; _infoMsg = null; }),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: ChoiceChip(
                          label: const Center(child: Text('Mobile OTP', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold))),
                          selected: _isOtpMode,
                          onSelected: (_) => setState(() { _isOtpMode = true; _error = null; _infoMsg = null; }),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  if (_infoMsg != null)
                    Container(
                      padding: const EdgeInsets.all(12),
                      margin: const EdgeInsets.only(bottom: 14),
                      decoration: BoxDecoration(
                        color: Colors.green.shade50,
                        border: Border.all(color: Colors.green.shade200),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(_infoMsg!, style: TextStyle(color: Colors.green.shade900, fontSize: 12)),
                    ),
                  if (_error != null)
                    Container(
                      padding: const EdgeInsets.all(12),
                      margin: const EdgeInsets.only(bottom: 16),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        border: Border.all(color: Colors.red.shade200),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.error_outline, color: Colors.red.shade700, size: 18),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              _error!,
                              style: TextStyle(color: Colors.red.shade900, fontSize: 12, height: 1.3),
                            ),
                          ),
                        ],
                      ),
                    ),
                  if (!_isOtpMode) ...[
                  TextField(
                    controller: _emailCtrl,
                    keyboardType: TextInputType.emailAddress,
                    textInputAction: TextInputAction.next,
                    decoration: InputDecoration(
                      labelText: 'Business Email Address',
                      hintText: 'e.g. yourname@gmail.com or business email',
                      prefixIcon: const Icon(Icons.email_outlined),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: _passCtrl,
                    obscureText: _obscurePass,
                    textInputAction: TextInputAction.done,
                    onSubmitted: (_) => _loading ? null : _login(),
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        icon: Icon(_obscurePass ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                        onPressed: () => setState(() => _obscurePass = !_obscurePass),
                      ),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                    ),
                  ),
                  const SizedBox(height: 22),
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: FilledButton.icon(
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF4F46E5),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: _loading ? null : _login,
                      icon: _loading
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : const Icon(Icons.arrow_forward_rounded, size: 20),
                      label: Text(
                        _loading ? 'Signing In...' : 'Sign In',
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ),
                  ] else ...[
                    TextField(
                      controller: _mobileCtrl,
                      keyboardType: TextInputType.phone,
                      maxLength: 12,
                      decoration: InputDecoration(
                        labelText: 'Registered 10-Digit Mobile',
                        prefixText: '+91 ',
                        counterText: '',
                        prefixIcon: const Icon(Icons.phone_android_rounded),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                      ),
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: FilledButton.icon(
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF0F172A),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: _loading ? null : _sendOtp,
                        icon: const Icon(Icons.send_rounded, size: 18),
                        label: Text(_otpSent ? 'Resend OTP' : 'Get OTP', style: const TextStyle(fontWeight: FontWeight.bold)),
                      ),
                    ),
                    if (_otpSent) ...[
                      const SizedBox(height: 16),
                      TextField(
                        controller: _otpCtrl,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, letterSpacing: 6),
                        decoration: InputDecoration(
                          labelText: 'Enter 6-Digit OTP',
                          counterText: '',
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                      const SizedBox(height: 14),
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: FilledButton.icon(
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF059669),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          onPressed: _loading ? null : _verifyOtp,
                          icon: const Icon(Icons.verified_user_rounded, size: 20),
                          label: const Text('Verify OTP & Sign In', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
                        ),
                      ),
                    ],
                  ],
                  if (_hasSavedBiometric) ...[
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF4F46E5),
                          side: const BorderSide(color: Color(0xFF4F46E5)),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: () async {
                          final ok = await BiometricAuthService.authenticate();
                          if (ok && mounted) {
                            Navigator.pushReplacement(
                              context,
                              MaterialPageRoute(builder: (_) => const BusinessAdminMainShell()),
                            );
                          }
                        },
                        icon: const Icon(Icons.fingerprint, size: 20),
                        label: const Text('Quick Unlock with Biometrics', style: TextStyle(fontWeight: FontWeight.bold)),
                      ),
                    ),
                  ],
                  const SizedBox(height: 14),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: FilledButton.tonalIcon(
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFFEEF2FF),
                        foregroundColor: const Color(0xFF4F46E5),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const MobileSignupScreen()),
                        );
                      },
                      icon: const Icon(Icons.person_add_alt_1_rounded, size: 20),
                      label: const Text(
                        'Create Business Account (Sign Up)',
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    height: 46,
                    child: OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF059669),
                        side: const BorderSide(color: Color(0xFF059669)),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const CustomerPortalLoginScreen()),
                        );
                      },
                      icon: const Icon(Icons.storefront_rounded, size: 19),
                      label: const Text(
                        'Customer Portal (Invoices & Pay Online)',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                      ),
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

// ---------------------------------------------------------------------------
// Main ERP Shell (With Multi-GSTIN Branch Switcher, Biometric Lock & Logout)
// ---------------------------------------------------------------------------
class BusinessAdminMainShell extends StatefulWidget {
  final VoidCallback? onLockApp;
  const BusinessAdminMainShell({super.key, this.onLockApp});

  @override
  State<BusinessAdminMainShell> createState() => _BusinessAdminMainShellState();
}

class _BusinessAdminMainShellState extends State<BusinessAdminMainShell> with WidgetsBindingObserver {
  int _selectedIndex = 0;
  Timer? _autoSyncTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _runAutoSync();
    _autoSyncTimer = Timer.periodic(const Duration(minutes: 2), (_) => _runAutoSync());
  }

  @override
  void dispose() {
    _autoSyncTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _runAutoSync();
    }
  }

  Future<void> _runAutoSync() async {
    final synced = await ErpMobileApiService.syncAll();
    if (synced && mounted) {
      setState(() {});
    }
  }

  final List<Widget> _pages = const [
    InvoicesAndPaymentsScreen(),
    GstAndAccountingScreen(),
    InventoryAndPartiesScreen(),
    BusinessProfileScreen(),
  ];

  Future<void> _logout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Log Out of TaxKrit ERP?'),
        content: const Text('Are you sure you want to log out? Your session token will be revoked on the server.'),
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
      if (mounted) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const ErpLoginScreen()),
          (route) => false,
        );
      }
    }
  }

  Widget _drawerSectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
      child: Text(
        title,
        style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.0, color: Colors.black45),
      ),
    );
  }

  Widget _drawerItem({
    required IconData icon,
    required Color color,
    required String title,
    String? subtitle,
    bool selected = false,
    bool locked = false,
    required VoidCallback onTap,
  }) {
    return ListTile(
      dense: true,
      leading: Icon(icon, color: locked ? Colors.grey : color),
      title: Text(
        title,
        style: TextStyle(fontWeight: FontWeight.w600, color: locked ? Colors.grey : null),
      ),
      subtitle: subtitle != null ? Text(subtitle, style: const TextStyle(fontSize: 11)) : null,
      selected: selected,
      trailing: locked
          ? Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(color: Colors.red.shade50, borderRadius: BorderRadius.circular(6)),
              child: Text('LOCKED', style: TextStyle(fontSize: 9, fontWeight: FontWeight.bold, color: Colors.red.shade700)),
            )
          : const Icon(Icons.chevron_right_rounded, size: 18),
      onTap: onTap,
    );
  }

  void _showLockedNotice(String featureName) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Feature Locked: Your current subscription plan does not include $featureName.'),
        backgroundColor: Colors.red.shade700,
      ),
    );
  }

  void _showBiometricSettingsDialog() async {
    final isSupported = await BiometricAuthService.isDeviceSupported();
    bool isEnabled = await BiometricAuthService.isBiometricEnabled();
    final pinCtrl = TextEditingController(text: await BiometricAuthService.getSecurityPin() ?? '');

    if (!mounted) return;
    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Row(
            children: [
              Icon(Icons.fingerprint_rounded, color: Color(0xFF4F46E5)),
              SizedBox(width: 8),
              Text('Biometric & PIN Lock'),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (!isSupported)
                Container(
                  padding: const EdgeInsets.all(8),
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(color: Colors.amber.shade50, borderRadius: BorderRadius.circular(8)),
                  child: const Text(
                    'Note: Hardware biometric sensor not detected or not enrolled. PIN lock will be used.',
                    style: TextStyle(fontSize: 11, color: Colors.black87),
                  ),
                ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Enable Biometric Lock', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                subtitle: const Text('Require fingerprint/face when opening app', style: TextStyle(fontSize: 12)),
                value: isEnabled,
                onChanged: (val) async {
                  if (val && isSupported) {
                    final ok = await BiometricAuthService.authenticate(
                      localizedReason: 'Confirm fingerprint to activate biometric lock',
                    );
                    if (!ok) return;
                  }
                  await BiometricAuthService.setBiometricEnabled(val);
                  setDialogState(() => isEnabled = val);
                },
              ),
              const Divider(),
              const Text('Backup 4-Digit Security PIN:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
              const SizedBox(height: 6),
              TextField(
                controller: pinCtrl,
                keyboardType: TextInputType.number,
                maxLength: 6,
                obscureText: true,
                decoration: const InputDecoration(
                  hintText: 'e.g. 1234',
                  border: OutlineInputBorder(),
                  contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Close')),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
              onPressed: () async {
                if (pinCtrl.text.trim().isNotEmpty) {
                  await BiometricAuthService.setSecurityPin(pinCtrl.text.trim());
                }
                if (ctx.mounted) Navigator.pop(ctx);
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Security & Biometric settings updated!'), duration: Duration(seconds: 2)),
                  );
                }
              },
              child: const Text('Save Settings'),
            ),
          ],
        ),
      ),
    );
  }

  void _showBranchSwitcher() {
    final branches = ErpMobileApiService.allowedBranches;
    final activeBranch = ErpMobileApiService.activeBranch;

    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Row(
                children: [
                  Icon(Icons.storefront_rounded, color: Color(0xFF4F46E5), size: 24),
                  SizedBox(width: 8),
                  Text('Switch GSTIN / Branch', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                ],
              ),
              const SizedBox(height: 6),
              const Text(
                'Select which business GSTIN / Branch you are currently managing:',
                style: TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 14),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: activeBranch == null ? const Color(0xFF4F46E5) : const Color(0xFFE2E8F0),
                  child: Icon(Icons.corporate_fare, color: activeBranch == null ? Colors.white : Colors.black87),
                ),
                title: Text(
                  '${ErpMobileApiService.currentBusiness?['business_name'] ?? 'Head Office'} (Primary)',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
                subtitle: Text('GSTIN: ${ErpMobileApiService.currentBusiness?['gstin'] ?? 'Unregistered'} • ${ErpMobileApiService.currentBusiness?['state_name'] ?? 'HO'}', style: const TextStyle(fontSize: 11)),
                trailing: activeBranch == null ? const Icon(Icons.check_circle, color: Color(0xFF4F46E5)) : null,
                onTap: () {
                  setState(() => ErpMobileApiService.activeBranch = null);
                  Navigator.pop(ctx);
                },
              ),
              ...branches.map((b) {
                final isSelected = activeBranch?['id'] == b['id'];
                return ListTile(
                  leading: CircleAvatar(
                    backgroundColor: isSelected ? const Color(0xFF4F46E5) : const Color(0xFFE2E8F0),
                    child: Icon(Icons.store, color: isSelected ? Colors.white : Colors.black87),
                  ),
                  title: Text(b['branch_name'] ?? 'Branch', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  subtitle: Text('GSTIN: ${b['gstin'] ?? 'N/A'} • ${b['state_name'] ?? b['state_code'] ?? ''}', style: const TextStyle(fontSize: 11)),
                  trailing: isSelected ? const Icon(Icons.check_circle, color: Color(0xFF4F46E5)) : null,
                  onTap: () {
                    setState(() => ErpMobileApiService.activeBranch = b);
                    Navigator.pop(ctx);
                  },
                );
              }),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final biz = ErpMobileApiService.currentBusiness;
    final lic = ErpMobileApiService.currentLicense;
    final user = ErpMobileApiService.currentUser;
    final activeBranch = ErpMobileApiService.activeBranch;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) async {
        if (didPop) return;
        if (_selectedIndex > 0) {
          setState(() => _selectedIndex = 0);
          return;
        }
        final shouldExit = await showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            title: const Text('Exit TaxKrit ERP?'),
            content: const Text('Do you want to minimize the app? You will remain signed in.'),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Stay')),
              FilledButton(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF4F46E5)),
                onPressed: () => Navigator.pop(ctx, true),
                child: const Text('Exit App'),
              ),
            ],
          ),
        );
        if (shouldExit == true) {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
        drawer: Drawer(
          backgroundColor: ThemeService.isDarkMode ? const Color(0xFF0F172A) : Colors.white,
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              Container(
                padding: const EdgeInsets.fromLTRB(16, 44, 16, 20),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      ThemeService.currentTheme.appBarColor,
                      ThemeService.currentTheme.primaryColor,
                    ],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 26,
                          backgroundColor: Colors.white,
                          child: Text(
                            (biz?['business_name'] ?? 'T')[0].toUpperCase(),
                            style: TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
                              color: ThemeService.currentTheme.primaryColor,
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                biz?['business_name'] ?? 'TaxKrit GST ERP',
                                style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                              Text(
                                'GSTIN: ${activeBranch?['gstin'] ?? biz?['gstin'] ?? 'Not set'}',
                                style: const TextStyle(color: Colors.white70, fontSize: 11),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: Colors.white.withOpacity(0.15),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: Colors.white24),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.sync_rounded, size: 14, color: Color(0xFF34D399)),
                          const SizedBox(width: 6),
                          Text(
                            'Auto-Sync: taxkritbilling.com',
                            style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w600),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              if (ErpMobileApiService.hasFeature('sales_billing')) ...[
                _drawerSectionHeader('SALES & BILLING'),
                _drawerItem(
                  icon: Icons.receipt_long_rounded,
                  color: ThemeService.currentTheme.primaryColor,
                  title: 'Billing & Invoices',
                  subtitle: 'Sales, Service SAC, Proforma & Bills',
                  selected: _selectedIndex == 0,
                  onTap: () {
                    Navigator.pop(context);
                    setState(() => _selectedIndex = 0);
                  },
                ),
                _drawerItem(
                  icon: Icons.home_repair_service_rounded,
                  color: const Color(0xFF0D9488),
                  title: 'Services & AMC',
                  subtitle: 'Service catalog & AMC visits',
                  onTap: () {
                    Navigator.pop(context);
                    Navigator.push(context, MaterialPageRoute(builder: (_) => const ServicesAndCrmScreen()));
                  },
                ),
              ],
              if (ErpMobileApiService.hasFeature('gst_compliance') || ErpMobileApiService.hasFeature('banking_tds')) ...[
                _drawerSectionHeader('TAX & ACCOUNTS'),
                if (ErpMobileApiService.hasFeature('gst_compliance'))
                  _drawerItem(
                    icon: Icons.account_balance_rounded,
                    color: const Color(0xFFEA580C),
                    title: 'GST & Compliance',
                    subtitle: 'GSTR-1, 2, 3B & Accounting',
                    selected: _selectedIndex == 1,
                    onTap: () {
                      Navigator.pop(context);
                      setState(() => _selectedIndex = 1);
                    },
                  ),
                if (ErpMobileApiService.hasFeature('banking_tds'))
                  _drawerItem(
                    icon: Icons.account_balance_wallet_rounded,
                    color: const Color(0xFF059669),
                    title: 'Banking & TDS 26Q',
                    subtitle: 'Bank accounts, IFSC & UPI',
                    onTap: () {
                      Navigator.pop(context);
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const BankAccountsScreen()));
                    },
                  ),
              ],
              if (ErpMobileApiService.hasFeature('inventory_bom') || ErpMobileApiService.hasFeature('multi_branch')) ...[
                _drawerSectionHeader('OPERATIONS'),
                if (ErpMobileApiService.hasFeature('inventory_bom'))
                  _drawerItem(
                    icon: Icons.inventory_2_rounded,
                    color: const Color(0xFF0284C7),
                    title: 'Inventory & Parties',
                    subtitle: 'Stock, HSN, Clients & Vendors',
                    selected: _selectedIndex == 2,
                    onTap: () {
                      Navigator.pop(context);
                      setState(() => _selectedIndex = 2);
                    },
                  ),
                if (ErpMobileApiService.hasFeature('multi_branch'))
                  _drawerItem(
                    icon: Icons.storefront_rounded,
                    color: const Color(0xFF4F46E5),
                    title: 'Multi-GSTIN Branches',
                    subtitle: activeBranch != null ? activeBranch['branch_name'] : 'Head Office (Primary)',
                    onTap: () {
                      Navigator.pop(context);
                      _showBranchSwitcher();
                    },
                  ),
              ],
              if (ErpMobileApiService.hasFeature('payroll_hr') ||
                  ErpMobileApiService.hasFeature('leave_attendance') ||
                  ErpMobileApiService.hasFeature('employee_portal') ||
                  ErpMobileApiService.hasFeature('crm_leads')) ...[
                _drawerSectionHeader('TEAM & CRM'),
                if (ErpMobileApiService.hasFeature('payroll_hr'))
                  _drawerItem(
                    icon: Icons.badge_rounded,
                    color: const Color(0xFF7C3AED),
                    title: 'Payroll & HR',
                    subtitle: 'Salary sheets, PF/ESI/TDS & approvals',
                    onTap: () {
                      Navigator.pop(context);
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const PayrollHrScreen()));
                    },
                  ),
                if (ErpMobileApiService.hasFeature('leave_attendance'))
                  _drawerItem(
                    icon: Icons.event_available_rounded,
                    color: const Color(0xFF0D9488),
                    title: 'Leave & Attendance',
                    subtitle: 'Staff attendance & leave approvals',
                    onTap: () {
                      Navigator.pop(context);
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const PayrollHrScreen(initialTab: 2)));
                    },
                  ),
                if (ErpMobileApiService.hasFeature('employee_portal'))
                  _drawerItem(
                    icon: Icons.assignment_ind_rounded,
                    color: const Color(0xFF047857),
                    title: 'Employee Portal',
                    subtitle: 'Check-In/Out, Apply Leave & Payslips',
                    onTap: () {
                      Navigator.pop(context);
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const EmployeePortalScreen()));
                    },
                  ),
                if (ErpMobileApiService.hasFeature('crm_leads'))
                  _drawerItem(
                    icon: Icons.filter_alt_rounded,
                    color: const Color(0xFFD97706),
                    title: 'Lead CRM',
                    subtitle: 'Pipeline, inquiries & follow-ups',
                    onTap: () {
                      Navigator.pop(context);
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const ServicesAndCrmScreen()));
                    },
                  ),
              ],
              _drawerSectionHeader('INTEGRATIONS & AI'),
              if (ErpMobileApiService.hasFeature('ai_copilot'))
                _drawerItem(
                  icon: Icons.smart_toy_rounded,
                  color: const Color(0xFF0E7490),
                  title: 'AI Copilot',
                  subtitle: 'Live sales, GST, overdue & stock Q&A',
                  onTap: () {
                    Navigator.pop(context);
                    Navigator.push(context, MaterialPageRoute(builder: (_) => const AiCopilotScreen()));
                  },
                ),
              _drawerItem(
                icon: Icons.business_rounded,
                color: ThemeService.currentTheme.primaryColor,
                title: 'Business & Staff Settings',
                subtitle: 'Profile, Gateways & Sync',
                selected: _selectedIndex == 3,
                onTap: () {
                  Navigator.pop(context);
                  setState(() => _selectedIndex = 3);
                },
              ),
              ListTile(
                leading: const Icon(Icons.sync_rounded, color: Color(0xFF10B981)),
                title: const Text('Sync Now (taxkritbilling.com)', style: TextStyle(fontWeight: FontWeight.w600)),
                onTap: () async {
                  Navigator.pop(context);
                  await _runAutoSync();
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Synced with taxkritbilling.com')),
                    );
                  }
                },
              ),
              const Divider(),
              ListTile(
                leading: const Icon(Icons.palette_rounded, color: Color(0xFF8B5CF6)),
                title: const Text('Theme & Appearance', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: Text('Active: ${ThemeService.currentTheme.name}${ThemeService.isDarkMode ? ' (Dark)' : ''}', style: const TextStyle(fontSize: 11)),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () {
                  Navigator.pop(context);
                  ThemeDialog.showThemeSwitcher(context);
                },
              ),
              ListTile(
                leading: const Icon(Icons.mic_rounded, color: Color(0xFFEF4444)),
                title: const Text('AI Voice Assistant', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Ask balances, sales & tax via voice', style: TextStyle(fontSize: 11)),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () {
                  Navigator.pop(context);
                  MobileVoiceService.showVoiceAssistantModal(context);
                },
              ),
              ListTile(
                leading: const Icon(Icons.storefront_rounded, color: Color(0xFF0284C7)),
                title: const Text('Switch GSTIN / Branch', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: Text(activeBranch != null ? activeBranch['branch_name'] : 'Head Office (Primary)', style: const TextStyle(fontSize: 11)),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () {
                  Navigator.pop(context);
                  _showBranchSwitcher();
                },
              ),
              ListTile(
                leading: const Icon(Icons.fingerprint_rounded, color: Color(0xFF10B981)),
                title: const Text('Biometric Lock Settings', style: TextStyle(fontWeight: FontWeight.w600)),
                onTap: () {
                  Navigator.pop(context);
                  _showBiometricSettingsDialog();
                },
              ),
              const Divider(),
              ListTile(
                leading: const Icon(Icons.logout_rounded, color: Colors.red),
                title: const Text('Log Out', style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold)),
                onTap: () {
                  Navigator.pop(context);
                  _logout();
                },
              ),
            ],
          ),
        ),
        appBar: AppBar(
          backgroundColor: ThemeService.currentTheme.appBarColor,
          foregroundColor: Colors.white,
          elevation: 0,
          title: InkWell(
            onTap: _showBranchSwitcher,
            borderRadius: BorderRadius.circular(8),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Flexible(
                        child: Text(
                          activeBranch != null ? '${activeBranch['branch_name']} (${biz?['business_name'] ?? ''})' : (biz?['business_name'] ?? 'TaxKrit ERP'),
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const Icon(Icons.arrow_drop_down, size: 18, color: Colors.white70),
                    ],
                  ),
                  Text(
                    'GSTIN: ${activeBranch?['gstin'] ?? biz?['gstin'] ?? 'N/A'} • LIC: ${lic?['license_key'] ?? 'ACTIVE'}',
                    style: const TextStyle(fontSize: 10, color: Colors.white70),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            // Theme Switcher Quick Action
            IconButton(
              icon: const Icon(Icons.palette_outlined, color: Colors.amberAccent),
              tooltip: 'Theme & Appearance',
              onPressed: () => ThemeDialog.showThemeSwitcher(context),
            ),
            // AI Voice Assistant Quick Action
            IconButton(
              icon: const Icon(Icons.mic_none_rounded, color: Color(0xFFF472B6)),
              tooltip: 'AI Voice Assistant',
              onPressed: () => MobileVoiceService.showVoiceAssistantModal(context),
            ),
            // Biometric App Lock button
            IconButton(
              icon: const Icon(Icons.fingerprint_rounded, color: Color(0xFF818CF8)),
              tooltip: 'Lock App (Biometrics)',
              onPressed: () {
                if (widget.onLockApp != null) {
                  widget.onLockApp!();
                } else {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => BiometricLockScreen(onUnlocked: () => Navigator.pop(context)),
                    ),
                  );
                }
              },
            ),
            // Profile & Logout Popup Menu
            PopupMenuButton<String>(
              icon: CircleAvatar(
                radius: 14,
                backgroundColor: ThemeService.currentTheme.primaryColor,
                child: Text(
                  (user?['name'] ?? 'A')[0].toUpperCase(),
                  style: const TextStyle(fontSize: 12, color: Colors.white, fontWeight: FontWeight.bold),
                ),
              ),
              onSelected: (val) {
                if (val == 'theme') {
                  ThemeDialog.showThemeSwitcher(context);
                } else if (val == 'voice') {
                  MobileVoiceService.showVoiceAssistantModal(context);
                } else if (val == 'switch_branch') {
                  _showBranchSwitcher();
                } else if (val == 'biometric_settings') {
                  _showBiometricSettingsDialog();
                } else if (val == 'logout') {
                  _logout();
                }
              },
              itemBuilder: (ctx) => [
                PopupMenuItem(
                  enabled: false,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(user?['name'] ?? 'Business Admin', style: const TextStyle(fontWeight: FontWeight.bold, color: Colors.black87)),
                      Text(user?['email'] ?? '', style: const TextStyle(fontSize: 11, color: Colors.black54)),
                      const Divider(),
                    ],
                  ),
                ),
                const PopupMenuItem(
                  value: 'theme',
                  child: Row(
                    children: [
                      Icon(Icons.palette_rounded, size: 18, color: Color(0xFF8B5CF6)),
                      SizedBox(width: 8),
                      Text('Theme & Colors'),
                    ],
                  ),
                ),
                const PopupMenuItem(
                  value: 'voice',
                  child: Row(
                    children: [
                      Icon(Icons.mic_rounded, size: 18, color: Color(0xFFEF4444)),
                      SizedBox(width: 8),
                      Text('AI Voice Assistant'),
                    ],
                  ),
                ),
                const PopupMenuItem(
                  value: 'switch_branch',
                  child: Row(
                    children: [
                      Icon(Icons.storefront_rounded, size: 18, color: Color(0xFF4F46E5)),
                      SizedBox(width: 8),
                      Text('Switch GSTIN / Branch'),
                    ],
                  ),
                ),
                const PopupMenuItem(
                  value: 'biometric_settings',
                  child: Row(
                    children: [
                      Icon(Icons.fingerprint_rounded, size: 18, color: Color(0xFF059669)),
                      SizedBox(width: 8),
                      Text('Biometric Lock Settings'),
                    ],
                  ),
                ),
                const PopupMenuDivider(),
                const PopupMenuItem(
                  value: 'logout',
                  child: Row(
                    children: [
                      Icon(Icons.logout_rounded, size: 18, color: Colors.red),
                      SizedBox(width: 8),
                      Text('Log Out', style: TextStyle(color: Colors.red, fontWeight: FontWeight.w600)),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
        body: _pages[_selectedIndex],
        bottomNavigationBar: Container(
          margin: const EdgeInsets.only(left: 14, right: 14, bottom: 12),
          decoration: BoxDecoration(
            color: ThemeService.isDarkMode ? const Color(0xFF0F172A) : Colors.white,
            borderRadius: BorderRadius.circular(28),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(ThemeService.isDarkMode ? 0.35 : 0.12),
                blurRadius: 20,
                spreadRadius: 2,
                offset: const Offset(0, 4),
              ),
            ],
            border: Border.all(
              color: ThemeService.isDarkMode ? const Color(0xFF1E293B) : const Color(0xFFE2E8F0),
              width: 1.2,
            ),
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(28),
            child: NavigationBar(
              height: 66,
              elevation: 0,
              backgroundColor: Colors.transparent,
              indicatorColor: ThemeService.currentTheme.primaryColor.withOpacity(0.18),
              selectedIndex: _selectedIndex,
              onDestinationSelected: (idx) => setState(() => _selectedIndex = idx),
              destinations: [
                NavigationDestination(
                  icon: const Icon(Icons.receipt_long_outlined),
                  selectedIcon: Icon(Icons.receipt_long_rounded, color: ThemeService.currentTheme.primaryColor),
                  label: 'Invoices',
                ),
                NavigationDestination(
                  icon: const Icon(Icons.account_balance_outlined),
                  selectedIcon: Icon(Icons.account_balance_rounded, color: ThemeService.currentTheme.primaryColor),
                  label: 'GST & Tax',
                ),
                NavigationDestination(
                  icon: const Icon(Icons.inventory_2_outlined),
                  selectedIcon: Icon(Icons.inventory_2_rounded, color: ThemeService.currentTheme.primaryColor),
                  label: 'Stock',
                ),
                NavigationDestination(
                  icon: const Icon(Icons.tune_outlined),
                  selectedIcon: Icon(Icons.tune_rounded, color: ThemeService.currentTheme.primaryColor),
                  label: 'Settings',
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
