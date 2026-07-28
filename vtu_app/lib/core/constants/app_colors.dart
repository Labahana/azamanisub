import 'package:flutter/material.dart';

class AppColors {
  // Primary 
  static const Color primary = Color(0xFF0066CC);
  static const Color primaryDark = Color(0xFF0052A3);
  static const Color primaryLight = Color(0xFF3D8FDB);
  
  // Secondary
  static const Color secondary = Color(0xFF00C851);
  static const Color secondaryDark = Color(0xFF00A040);
  
  // Accent
  static const Color accent = Color(0xFFFF8800);
  static const Color accentLight = Color(0xFFFFAD42);
  
  // Backgrounds
  static const Color scaffoldBg = Color(0xFFF5F7FA);
  static const Color cardBg = Colors.white;
  static const Color darkBg = Color(0xFF1A1A2E);
  static const Color surfaceDark = Color(0xFF16213E);
  
  // Text
  static const Color textPrimary = Color(0xFF1A1A2E);
  static const Color textSecondary = Color(0xFF6C757D);
  static const Color textLight = Color(0xFF9CA3AF);
  
  // Status
  static const Color success = Color(0xFF00C851);
  static const Color error = Color(0xFFFF4444);
  static const Color warning = Color(0xFFFFBB33);
  static const Color info = Color(0xFF33B5E5);
  
  // Network colors
  static const Color mtn = Color(0xFFFFCB05);
  static const Color glo = Color(0xFF50B748);
  static const Color airtel = Color(0xFFE40000);
  static const Color nineMobile = Color(0xFF006B3F);
  
  // Gradients
  static const LinearGradient primaryGradient = LinearGradient(
    colors: [primary, primaryDark],
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
  );
  
  static const LinearGradient balanceGradient = LinearGradient(
    colors: [Color(0xFF0066CC), Color(0xFF0A2463)],
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
  );
  
  static const LinearGradient successGradient = LinearGradient(
    colors: [Color(0xFF00C851), Color(0xFF00A040)],
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
  );
}
