/// Nigerian phone number normalization and format validation.
class PhoneUtils {
  static String? normalize(String phone) {
    var p = phone.replaceAll(RegExp(r'[\s\-().+]'), '');
    if (p.startsWith('234') && p.length == 13) {
      p = '0${p.substring(3)}';
    } else if (RegExp(r'^[789]\d{9}$').hasMatch(p)) {
      p = '0$p';
    }
    if (RegExp(r'^0[789]\d{9}$').hasMatch(p)) return p;
    return null;
  }

  static PhoneValidationResult validate(String phone) {
    final normalized = normalize(phone);
    if (normalized == null) {
      return PhoneValidationResult(
        valid: false,
        message: 'Please enter a valid 11-digit Nigerian phone number.',
      );
    }
    return PhoneValidationResult(valid: true, normalized: normalized);
  }
}

class PhoneValidationResult {
  final bool valid;
  final String? normalized;
  final String message;

  PhoneValidationResult({
    required this.valid,
    this.normalized,
    this.message = '',
  });
}
