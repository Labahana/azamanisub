class ReferralProgramSettings {
  final bool enabled;
  final double signupBonus;
  final double bonusToReferee;
  final double firstPurchaseBonus;
  final double purchaseCommission;
  final double minimumPurchase;

  ReferralProgramSettings({
    required this.enabled,
    required this.signupBonus,
    required this.bonusToReferee,
    required this.firstPurchaseBonus,
    required this.purchaseCommission,
    required this.minimumPurchase,
  });

  factory ReferralProgramSettings.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return ReferralProgramSettings(
        enabled: true,
        signupBonus: 0,
        bonusToReferee: 0,
        firstPurchaseBonus: 0,
        purchaseCommission: 0,
        minimumPurchase: 0,
      );
    }

    return ReferralProgramSettings(
      enabled: json['enabled'] == true || json['enabled'] == 1 || json['enabled'] == '1',
      signupBonus: double.tryParse(json['signup_bonus']?.toString() ?? '0') ?? 0.0,
      bonusToReferee: double.tryParse(json['bonus_to_referee']?.toString() ?? '0') ?? 0.0,
      firstPurchaseBonus: double.tryParse(json['first_purchase_bonus']?.toString() ?? '0') ?? 0.0,
      purchaseCommission: double.tryParse(json['purchase_commission']?.toString() ?? '0') ?? 0.0,
      minimumPurchase: double.tryParse(json['minimum_purchase']?.toString() ?? '0') ?? 0.0,
    );
  }
}

class ReferralStatsModel {
  final int totalReferrals;
  final int activeReferrals;
  final double totalEarnings;
  final double pendingEarnings;
  final double thisMonthEarnings;
  final ReferralProgramSettings settings;

  ReferralStatsModel({
    required this.totalReferrals,
    required this.activeReferrals,
    required this.totalEarnings,
    required this.pendingEarnings,
    required this.thisMonthEarnings,
    required this.settings,
  });

  factory ReferralStatsModel.fromJson(Map<String, dynamic> json) {
    return ReferralStatsModel(
      totalReferrals: json['total_referrals'] ?? 0,
      activeReferrals: json['active_referrals'] ?? 0,
      totalEarnings: double.tryParse(json['total_earnings']?.toString() ?? '0') ?? 0.0,
      pendingEarnings: double.tryParse(json['pending_earnings']?.toString() ?? '0') ?? 0.0,
      thisMonthEarnings: double.tryParse(json['this_month_earnings']?.toString() ?? '0') ?? 0.0,
      settings: ReferralProgramSettings.fromJson(
        json['settings'] as Map<String, dynamic>?,
      ),
    );
  }
}
