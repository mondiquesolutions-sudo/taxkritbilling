import 'package:flutter/services.dart';
import 'package:local_auth/local_auth.dart';
import 'package:shared_preferences/shared_preferences.dart';

class BiometricAuthService {
  static final LocalAuthentication _auth = LocalAuthentication();
  static const String _keyBiometricEnabled = 'erp_biometric_enabled';
  static const String _keySecurityPin = 'erp_security_pin';

  /// Check if device hardware supports biometric authentication
  static Future<bool> isDeviceSupported() async {
    try {
      final isSupported = await _auth.isDeviceSupported();
      final canCheck = await _auth.canCheckBiometrics;
      return isSupported || canCheck;
    } catch (_) {
      return false;
    }
  }

  /// Get list of available biometrics (face, fingerprint, iris)
  static Future<List<BiometricType>> getAvailableBiometrics() async {
    try {
      return await _auth.getAvailableBiometrics();
    } catch (_) {
      return [];
    }
  }

  /// Check if user has enabled biometric lock in TaxKrit app settings
  static Future<bool> isBiometricEnabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_keyBiometricEnabled) ?? false;
  }

  /// Enable or disable biometric lock
  static Future<void> setBiometricEnabled(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyBiometricEnabled, enabled);
  }

  /// Check if a backup security PIN is configured
  static Future<String?> getSecurityPin() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keySecurityPin);
  }

  /// Set or update backup security PIN
  static Future<void> setSecurityPin(String pin) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keySecurityPin, pin);
  }

  /// Clear security PIN
  static Future<void> clearSecurityPin() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keySecurityPin);
    await prefs.setBool(_keyBiometricEnabled, false);
  }

  /// Perform biometric authentication with native Android biometric prompt
  static Future<bool> authenticate({
    String localizedReason = 'Scan your fingerprint or face to access TaxKrit GST ERP',
  }) async {
    try {
      final isSupported = await isDeviceSupported();
      if (!isSupported) {
        return false;
      }

      return await _auth.authenticate(
        localizedReason: localizedReason,
        options: const AuthenticationOptions(
          stickyAuth: true,
          biometricOnly: false, // Allows device PIN/pattern as secondary fallback
          useErrorDialogs: true,
          sensitiveTransaction: true,
        ),
      );
    } on PlatformException catch (e) {
      // Platform error (e.g. user cancelled, lockout, not enrolled)
      return false;
    } catch (_) {
      return false;
    }
  }
}
