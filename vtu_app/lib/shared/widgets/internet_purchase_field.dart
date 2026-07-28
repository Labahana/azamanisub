import 'package:flutter/material.dart';
import '../../core/constants/app_colors.dart';

/// Purple theme used on Smile / Alpha / Kirani purchase screens.
class InternetPurchaseTheme {
  InternetPurchaseTheme._();

  static const Color purple = Color(0xFF7C3AED);
  static const Color purpleBorder = Color(0xFFC4B5FD);
}

/// Purple-styled label + control for internet purchase forms.
class InternetPurchaseField extends StatelessWidget {
  final String label;
  final Widget child;
  final Color accentColor;

  const InternetPurchaseField({
    super.key,
    required this.label,
    required this.child,
    this.accentColor = InternetPurchaseTheme.purple,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.w600,
            color: accentColor,
          ),
        ),
        const SizedBox(height: 8),
        child,
      ],
    );
  }
}

InputDecoration internetPurchaseInputDecoration({
  String? hintText,
  Color borderColor = InternetPurchaseTheme.purpleBorder,
  Color focusColor = InternetPurchaseTheme.purple,
}) {
  return InputDecoration(
    hintText: hintText,
    contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(color: borderColor, width: 1.5),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(color: borderColor, width: 1.5),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(color: focusColor, width: 2),
    ),
  );
}

/// Centered circular brand icon at top of purchase form.
class InternetPurchaseBrandIcon extends StatelessWidget {
  final List<Color> gradientColors;
  final Widget child;
  final Color? shadowColor;

  const InternetPurchaseBrandIcon({
    super.key,
    required this.gradientColors,
    required this.child,
    this.shadowColor,
  });

  @override
  Widget build(BuildContext context) {
    final shadow = shadowColor ?? gradientColors.first;
    return Container(
      width: 72,
      height: 72,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        gradient: LinearGradient(
          colors: gradientColors,
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        boxShadow: [
          BoxShadow(
            color: shadow.withValues(alpha: 0.35),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: child,
    );
  }
}

/// Purple-bordered dropdown matching Smile purchase UI.
class InternetPurchasePurpleDropdown<T> extends StatelessWidget {
  final T? value;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?>? onChanged;
  final String? hint;

  const InternetPurchasePurpleDropdown({
    super.key,
    required this.value,
    required this.items,
    required this.onChanged,
    this.hint,
  });

  @override
  Widget build(BuildContext context) {
    return InputDecorator(
      decoration: internetPurchaseInputDecoration(),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<T>(
          value: value,
          hint: hint != null ? Text(hint!) : null,
          isExpanded: true,
          items: items,
          onChanged: onChanged,
        ),
      ),
    );
  }
}

/// Full-width purple Proceed button.
class InternetPurchaseProceedButton extends StatelessWidget {
  final VoidCallback? onPressed;

  const InternetPurchaseProceedButton({super.key, required this.onPressed});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: 54,
      child: ElevatedButton(
        onPressed: onPressed,
        style: ElevatedButton.styleFrom(
          backgroundColor: InternetPurchaseTheme.purple,
          foregroundColor: Colors.white,
          disabledBackgroundColor: InternetPurchaseTheme.purple.withValues(alpha: 0.45),
          elevation: 0,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
        child: const Text(
          'Proceed',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
        ),
      ),
    );
  }
}

/// White app bar used on Smile-style purchase screens.
PreferredSizeWidget internetPurchaseAppBar({
  required String title,
  required BuildContext context,
}) {
  return AppBar(
    backgroundColor: Colors.white,
    foregroundColor: AppColors.textPrimary,
    elevation: 0,
    title: Text(
      title,
      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 20),
    ),
    leading: IconButton(
      icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 20),
      onPressed: () => Navigator.pop(context),
    ),
  );
}
