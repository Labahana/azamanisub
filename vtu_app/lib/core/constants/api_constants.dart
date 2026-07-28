class ApiConstants {
  static const String siteUrl = 'https://azamanisub.com.ng';
  static const String baseUrl = '$siteUrl/api/v1';

  // Legal / App Store + Play Console
  static const String privacyPolicyUrl = '$siteUrl/privacy-policy.php';
  static const String termsOfServiceUrl = '$siteUrl/terms-of-service.php';
  static const String deleteAccountUrl = '$siteUrl/delete-account.php';
  static const String supportPageUrl = '$siteUrl/support.php';

  // Auth
  static const String login = '/app-login';
  static const String register = '/app-register';
  static const String refresh = '/app-refresh';

  // Profile
  static const String profile = '/profile';
  static const String balance = '/balance';
  static const String wallet = '/wallet';
  static const String walletKyc = '/wallet/kyc';

  // Services
  static const String airtime = '/airtime';
  static const String data = '/data';
  static const String cable = '/cable';
  static const String cableVerify = '/cable/verify';
  static const String cableProviders = '/cable/providers';
  static const String electricity = '/electricity';
  static const String electricityVerify = '/electricity/verify';
  static const String exam = '/exam';
  static const String alpha = '/alpha';
  static const String kirani = '/kirani';
  static const String smile = '/smile';

  // Plans
  static const String dataPlans = '/plans/data';
  static const String cablePlans = '/plans/cable';
  static const String examPlans = '/plans/exam';
  static const String alphaPlans = '/plans/alpha';
  static const String kiraniPlans = '/plans/kirani';
  static const String smilePlans = '/plans/smile';
  static const String discos = '/discos';
  static const String networks = '/networks';

  // Transactions
  static const String transactions = '/transactions';
  static const String transaction = '/transaction'; // + /{ref}

  // Referrals
  static const String referrals = '/referrals';
  static const String referralStats = '/referrals/stats';
  static const String validateReferral = '/referrals/validate';
}
