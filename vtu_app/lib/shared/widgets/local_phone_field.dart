import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../core/constants/app_colors.dart';
import '../../core/utils/internet_service_utils.dart';

/// Nigerian local phone field (08012345678) — no 234 prefix.
class LocalPhoneField extends StatelessWidget {
  final TextEditingController controller;
  final String label;
  final String hint;
  final Color? labelColor;
  final Color? borderColor;

  const LocalPhoneField({
    super.key,
    required this.controller,
    this.label = 'Phone Number',
    this.hint = '08012345678',
    this.labelColor,
    this.borderColor,
  });

  static String? validate(String input) {
    return InternetServiceUtils.smileLocalError(input);
  }

  @override
  Widget build(BuildContext context) {
    final labelStyle = TextStyle(
      fontWeight: FontWeight.w600,
      fontSize: 14,
      color: labelColor ?? AppColors.textPrimary,
    );
    final border = borderColor ?? const Color(0xFFE0E0E0);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: labelStyle),
        const SizedBox(height: 8),
        TextFormField(
          controller: controller,
          keyboardType: TextInputType.phone,
          inputFormatters: [FilteringTextInputFormatter.digitsOnly],
          maxLength: 11,
          decoration: InputDecoration(
            hintText: hint,
            counterText: '',
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: border, width: 1.5),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: border, width: 1.5),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: labelColor ?? AppColors.primary,
                width: 2,
              ),
            ),
          ),
        ),
      ],
    );
  }
}
