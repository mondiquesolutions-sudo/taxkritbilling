import 'package:flutter/material.dart';
import 'theme_service.dart';

class ThemeDialog {
  static void showThemeSwitcher(BuildContext context) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
      builder: (ctx) => const _ThemeSwitcherSheet(),
    );
  }
}

class _ThemeSwitcherSheet extends StatefulWidget {
  const _ThemeSwitcherSheet();

  @override
  State<_ThemeSwitcherSheet> createState() => _ThemeSwitcherSheetState();
}

class _ThemeSwitcherSheetState extends State<_ThemeSwitcherSheet> {
  @override
  Widget build(BuildContext context) {
    final currentKey = ThemeService.currentThemeKey;
    final isDark = ThemeService.isDarkMode;

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Row(
                  children: [
                    Icon(Icons.palette_rounded, color: Color(0xFF4F46E5), size: 24),
                    SizedBox(width: 10),
                    Text(
                      'App Theme & Appearance',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
                IconButton(
                  icon: const Icon(Icons.close_rounded),
                  onPressed: () => Navigator.pop(context),
                ),
              ],
            ),
            const SizedBox(height: 4),
            const Text(
              'Select your preferred color palette and display appearance:',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
            const SizedBox(height: 16),

            // Dark Mode Switch Card
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
                borderRadius: BorderRadius.circular(16),
              ),
              child: SwitchListTile(
                contentPadding: EdgeInsets.zero,
                secondary: Icon(
                  isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
                  color: isDark ? Colors.amber : Colors.orange,
                ),
                title: const Text('OLED Dark Mode', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                subtitle: const Text('Reduces battery drain and eye strain', style: TextStyle(fontSize: 11)),
                value: isDark,
                onChanged: (val) async {
                  await ThemeService.toggleDarkMode(val);
                  setState(() {});
                },
              ),
            ),
            const SizedBox(height: 16),

            const Text('Color Palettes:', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
            const SizedBox(height: 10),

            // Color Swatches Grid
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                childAspectRatio: 2.8,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
              ),
              itemCount: ThemeService.availableThemes.length,
              itemBuilder: (ctx, idx) {
                final theme = ThemeService.availableThemes[idx];
                final isSelected = theme.key == currentKey;

                return InkWell(
                  onTap: () async {
                    await ThemeService.setTheme(theme.key);
                    setState(() {});
                  },
                  borderRadius: BorderRadius.circular(14),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    decoration: BoxDecoration(
                      color: theme.primaryColor.withOpacity(isSelected ? 0.15 : 0.05),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: isSelected ? theme.primaryColor : Colors.grey.withOpacity(0.25),
                        width: isSelected ? 2 : 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        CircleAvatar(
                          radius: 12,
                          backgroundColor: theme.primaryColor,
                          child: Icon(theme.icon, size: 13, color: Colors.white),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            theme.name,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                              color: isSelected ? theme.primaryColor : null,
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (isSelected)
                          Icon(Icons.check_circle_rounded, size: 16, color: theme.primaryColor),
                      ],
                    ),
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}
