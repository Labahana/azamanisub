/// Number formatting and limits aligned with public_html Smile / Alpha / Kirani services.
class InternetServiceUtils {
  static const int smileMinAirtime = 100;
  static const int smileMaxAirtime = 50000;

  /// Smile provider expects local format: 08012345678
  static String smileLocalNumber(String input) {
    var digits = input.replaceAll(RegExp(r'\D'), '');
    if (digits.length == 13 && digits.startsWith('234')) {
      return '0${digits.substring(3)}';
    }
    if (digits.length == 10) {
      return '0$digits';
    }
    if (digits.length == 11 && digits.startsWith('0')) {
      return digits;
    }
    return digits;
  }

  static bool isValidSmileLocal(String input) {
    return RegExp(r'^0\d{10}$').hasMatch(smileLocalNumber(input));
  }

  static String? smileLocalError(String input) {
    if (isValidSmileLocal(input)) return null;
    return 'Enter a valid number in 08012345678 format.';
  }

  /// Alpha provider expects local format: 08012345678
  static String alphaProviderNumber(String input) => smileLocalNumber(input);

  static bool isValidAlphaNumber(String input) => isValidSmileLocal(input);

  static String? alphaNumberError(String input) {
    if (isValidSmileLocal(input)) return null;
    return 'Enter a valid number in 08012345678 format.';
  }

  /// Kirani provider expects local format: 08012345678
  static String kiraniProviderNumber(String input) => smileLocalNumber(input);

  static bool isValidKiraniNumber(String input) => isValidSmileLocal(input);

  static String? kiraniNumberError(String input) {
    if (isValidSmileLocal(input)) return null;
    return 'Enter a valid number in 08012345678 format.';
  }

  static int? parsePlanId(dynamic id) {
    if (id is int) return id;
    return int.tryParse(id?.toString() ?? '');
  }
}
