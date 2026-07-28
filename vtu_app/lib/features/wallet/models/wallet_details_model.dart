class WalletDetails {
  final String balance;
  final String referralEarnings;
  final List<WalletAccount> accounts;
  final bool kycRequired;
  final bool hasKyc;
  final bool hasVirtualAccount;
  final bool kycPending;
  final bool vaFailed;
  final bool gatewayInactive;
  final String? kycIdType;
  final String? kycSubmittedAt;
  final String? message;

  const WalletDetails({
    required this.balance,
    required this.referralEarnings,
    required this.accounts,
    this.kycRequired = false,
    this.hasKyc = false,
    this.hasVirtualAccount = false,
    this.kycPending = false,
    this.vaFailed = false,
    this.gatewayInactive = false,
    this.kycIdType,
    this.kycSubmittedAt,
    this.message,
  });

  factory WalletDetails.fromJson(Map<String, dynamic> json) {
    final rawAccounts = json['accounts'] ?? json['virtual_accounts'];
    final accounts = <WalletAccount>[];

    if (rawAccounts is List) {
      for (final item in rawAccounts) {
        if (item is Map<String, dynamic>) {
          accounts.add(WalletAccount.fromJson(item));
        } else if (item is Map) {
          accounts.add(WalletAccount.fromJson(Map<String, dynamic>.from(item)));
        }
      }
    } else if (json['account_number'] != null) {
      accounts.add(
        WalletAccount(
          bankName: json['bank_name']?.toString() ?? '',
          accountNumber: json['account_number']?.toString() ?? '',
          accountName: json['account_name']?.toString() ?? '',
        ),
      );
    }

    return WalletDetails(
      balance: json['balance']?.toString() ?? '0.00',
      referralEarnings: json['referral_earnings']?.toString() ?? '0.00',
      accounts: accounts,
      kycRequired: json['kyc_required'] == true,
      hasKyc: json['has_kyc'] == true,
      hasVirtualAccount: json['has_virtual_account'] == true,
      kycPending: json['kyc_pending'] == true,
      vaFailed: json['va_failed'] == true,
      gatewayInactive: json['gateway_inactive'] == true,
      kycIdType: json['kyc_id_type']?.toString(),
      kycSubmittedAt: json['kyc_submitted_at']?.toString(),
      message: json['message']?.toString(),
    );
  }

  /// PaymentPoint account is being created automatically (no KYC needed).
  bool get vaPending =>
      !hasVirtualAccount &&
      accounts.isEmpty &&
      !kycRequired &&
      !gatewayInactive &&
      !vaFailed;

  bool get showFundingBanner =>
      kycRequired || kycPending || vaPending || vaFailed;
}

class WalletAccount {
  final String bankName;
  final String accountNumber;
  final String accountName;

  const WalletAccount({
    required this.bankName,
    required this.accountNumber,
    required this.accountName,
  });

  factory WalletAccount.fromJson(Map<String, dynamic> json) {
    return WalletAccount(
      bankName: json['bank_name']?.toString() ?? '',
      accountNumber: json['account_number']?.toString() ?? '',
      accountName: json['account_name']?.toString() ?? '',
    );
  }

  Map<String, String> toMap() => {
        'bank_name': bankName,
        'account_number': accountNumber,
        'account_name': accountName,
      };
}
