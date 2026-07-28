import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../core/constants/app_colors.dart';

/// Phone field with fixed [234] prefix — user enters 10 digits only (matches website).
class NgPhonePrefixField extends StatefulWidget {
  final TextEditingController controller;
  final String label;
  final String hint;
  final ValueChanged<String>? onChanged;
  final bool relaxedValidation;

  const NgPhonePrefixField({
    super.key,
    required this.controller,
    this.label = 'Phone Number',
    this.hint = '8082806964',
    this.onChanged,
    this.relaxedValidation = true,
  });

  /// Strip to local 10 digits (no leading 0).
  static String localPart(String value) {
    var digits = value.replaceAll(RegExp(r'\D'), '');
    if (digits.startsWith('234')) digits = digits.substring(3);
    if (digits.startsWith('0')) digits = digits.substring(1);
    return digits;
  }

  static String toInternational(String localInput) {
    final local = localPart(localInput);
    return local.length == 10 ? '234$local' : '';
  }

  static bool isValid(String localInput, {bool relaxed = true}) {
    final local = localPart(localInput);
    if (local.length != 10) return false;
    if (relaxed) return RegExp(r'^\d{10}$').hasMatch(local);
    return RegExp(r'^[789]\d{9}$').hasMatch(local);
  }

  static String? validationMessage(String localInput, {bool relaxed = true}) {
    if (isValid(localInput, relaxed: relaxed)) return null;
    if (relaxed) {
      return 'Enter exactly 10 digits after 234 (e.g. 8082806964).';
    }
    return 'Enter a valid 10-digit Nigerian mobile number after 234.';
  }

  @override
  State<NgPhonePrefixField> createState() => _NgPhonePrefixFieldState();
}

class _NgPhonePrefixFieldState extends State<NgPhonePrefixField> {
  String? _error;

  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_sync);
  }

  @override
  void dispose() {
    widget.controller.removeListener(_sync);
    super.dispose();
  }

  void _sync() {
    final raw = widget.controller.text.replaceAll(RegExp(r'\D'), '');
    var maxLen = raw.startsWith('0') ? 11 : 10;
    var digits = raw.length > maxLen ? raw.substring(0, maxLen) : raw;
    final local = NgPhonePrefixField.localPart(digits);
    if (local != widget.controller.text) {
      widget.controller.value = TextEditingValue(
        text: local,
        selection: TextSelection.collapsed(offset: local.length),
      );
      digits = local;
    }
    setState(() {
      _error = digits.isEmpty
          ? null
          : NgPhonePrefixField.validationMessage(
              digits,
              relaxed: widget.relaxedValidation,
            );
    });
    widget.onChanged?.call(NgPhonePrefixField.toInternational(digits));
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          widget.label,
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
        ),
        const SizedBox(height: 8),
        Row(
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
              decoration: BoxDecoration(
                color: const Color(0xFFF1F3F5),
                borderRadius: const BorderRadius.horizontal(
                  left: Radius.circular(12),
                ),
                border: Border.all(
                  color: _error != null
                      ? AppColors.error
                      : const Color(0xFFE0E0E0),
                ),
              ),
              child: const Text(
                '234',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF495057),
                ),
              ),
            ),
            Expanded(
              child: TextFormField(
                controller: widget.controller,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                maxLength: 11,
                decoration: InputDecoration(
                  hintText: widget.hint,
                  counterText: '',
                  errorText: null,
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 16,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: const BorderRadius.horizontal(
                      right: Radius.circular(12),
                    ),
                    borderSide: BorderSide(
                      color: _error != null
                          ? AppColors.error
                          : const Color(0xFFE0E0E0),
                    ),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: const BorderRadius.horizontal(
                      right: Radius.circular(12),
                    ),
                    borderSide: BorderSide(
                      color: _error != null
                          ? AppColors.error
                          : const Color(0xFFE0E0E0),
                    ),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: const BorderRadius.horizontal(
                      right: Radius.circular(12),
                    ),
                    borderSide: BorderSide(
                      color: _error != null
                          ? AppColors.error
                          : AppColors.primary,
                      width: 2,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(top: 6),
            child: Text(
              _error!,
              style: const TextStyle(color: AppColors.error, fontSize: 12),
            ),
          )
        else
          const Padding(
            padding: EdgeInsets.only(top: 6),
            child: Text(
              'Enter the number without 234 (e.g. 8082806964)',
              style: TextStyle(color: AppColors.textSecondary, fontSize: 12),
            ),
          ),
      ],
    );
  }
}
