import 'package:intl/intl.dart';

/// Success copy aligned with the website purchase modals.
class PurchaseMessages {
  static String formatSuccessDate() {
    return DateFormat.yMMMMEEEEd().add_jm().format(DateTime.now());
  }

  static String dataSuccess({
    required String dataSize,
    required String planName,
    required String phone,
  }) {
    final sizeLabel = dataSize.trim().isEmpty ? 'Data' : dataSize.trim();
    final nameLabel = planName.trim().isEmpty ? 'plan' : planName.trim();
    return '$sizeLabel ($nameLabel) has been successfully credited to $phone on ${formatSuccessDate()}.';
  }

  static String smileAirtimeSuccess({
    required double amount,
    required String accountNumber,
  }) {
    final formatted = NumberFormat.currency(locale: 'en_NG', symbol: '₦', decimalDigits: 0)
        .format(amount);
    return '$formatted Smile airtime has been successfully sent to $accountNumber on ${formatSuccessDate()}.';
  }

  static const String smileBundleSuccessSubtitle = 'Your Smile bundle is on its way.';
  static const String smileAirtimeSuccessSubtitle = 'Your Smile airtime is on its way.';
  static const String alphaSuccessSubtitle = 'Your Alpha bundle is on its way.';
  static const String kiraniSuccessSubtitle = 'Your Kirani bundle is on its way.';
}
