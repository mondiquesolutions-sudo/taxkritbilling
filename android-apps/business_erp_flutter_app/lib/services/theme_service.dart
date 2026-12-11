import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppThemeOption {
  final String key;
  final String name;
  final Color primaryColor;
  final Color accentColor;
  final Color appBarColor;
  final IconData icon;

  const AppThemeOption({
    required this.key,
    required this.name,
    required this.primaryColor,
    required this.accentColor,
    required this.appBarColor,
    required this.icon,
  });
}

class ThemeService {
  static const String _keyTheme = 'app_selected_theme';
  static const String _keyDarkMode = 'app_dark_mode_enabled';

  static final List<AppThemeOption> availableThemes = [
    const AppThemeOption(
      key: 'indigo',
      name: 'TaxKrit Indigo',
      primaryColor: Color(0xFF4F46E5),
      accentColor: Color(0xFF6366F1),
      appBarColor: Color(0xFF0F172A),
      icon: Icons.shield_rounded,
    ),
    const AppThemeOption(
      key: 'emerald',
      name: 'Emerald Vyapar',
      primaryColor: Color(0xFF059669),
      accentColor: Color(0xFF10B981),
      appBarColor: Color(0xFF064E3B),
      icon: Icons.eco_rounded,
    ),
    const AppThemeOption(
      key: 'amber',
      name: 'Royal Gold',
      primaryColor: Color(0xFFD97706),
      accentColor: Color(0xFFF59E0B),
      appBarColor: Color(0xFF451A03),
      icon: Icons.star_rounded,
    ),
    const AppThemeOption(
      key: 'cyan',
      name: 'Ocean Cyan',
      primaryColor: Color(0xFF0284C7),
      accentColor: Color(0xFF0EA5E9),
      appBarColor: Color(0xFF0C4A6E),
      icon: Icons.water_drop_rounded,
    ),
    const AppThemeOption(
      key: 'purple',
      name: 'Vibrant Amethyst',
      primaryColor: Color(0xFF7C3AED),
      accentColor: Color(0xFF8B5CF6),
      appBarColor: Color(0xFF3B0764),
      icon: Icons.auto_awesome_rounded,
    ),
    const AppThemeOption(
      key: 'rose',
      name: 'Crimson Ruby',
      primaryColor: Color(0xFFE11D48),
      accentColor: Color(0xFFF43F5E),
      appBarColor: Color(0xFF881337),
      icon: Icons.favorite_rounded,
    ),
    const AppThemeOption(
      key: 'slate',
      name: 'Midnight Black',
      primaryColor: Color(0xFF1E293B),
      accentColor: Color(0xFF334155),
      appBarColor: Color(0xFF020617),
      icon: Icons.dark_mode_rounded,
    ),
  ];

  static String currentThemeKey = 'indigo';
  static bool isDarkMode = false;
  static ValueNotifier<int> themeChangeNotifier = ValueNotifier<int>(0);

  static Future<void> init() async {
    final prefs = await SharedPreferences.getInstance();
    currentThemeKey = prefs.getString(_keyTheme) ?? 'indigo';
    isDarkMode = prefs.getBool(_keyDarkMode) ?? false;
  }

  static AppThemeOption get currentTheme {
    return availableThemes.firstWhere(
      (t) => t.key == currentThemeKey,
      orElse: () => availableThemes.first,
    );
  }

  static Future<void> setTheme(String themeKey) async {
    currentThemeKey = themeKey;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyTheme, themeKey);
    themeChangeNotifier.value++;
  }

  static Future<void> toggleDarkMode(bool dark) async {
    isDarkMode = dark;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyDarkMode, dark);
    themeChangeNotifier.value++;
  }

  static ThemeData getThemeData() {
    final opt = currentTheme;
    final brightness = isDarkMode ? Brightness.dark : Brightness.light;
    final bgColor = isDarkMode ? const Color(0xFF090D16) : const Color(0xFFF8FAFC);
    final cardColor = isDarkMode ? const Color(0xFF0F172A) : Colors.white;

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorSchemeSeed: opt.primaryColor,
      scaffoldBackgroundColor: bgColor,
      cardColor: cardColor,
      appBarTheme: AppBarTheme(
        backgroundColor: opt.appBarColor,
        foregroundColor: Colors.white,
        elevation: 0,
        centerTitle: false,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: opt.primaryColor,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: opt.primaryColor,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: cardColor,
        indicatorColor: opt.primaryColor.withOpacity(0.18),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: opt.primaryColor);
          }
          return TextStyle(fontSize: 11, color: isDarkMode ? Colors.white60 : Colors.black54);
        }),
        iconTheme: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return IconThemeData(color: opt.primaryColor, size: 22);
          }
          return IconThemeData(color: isDarkMode ? Colors.white60 : Colors.black54, size: 22);
        }),
      ),
    );
  }
}
