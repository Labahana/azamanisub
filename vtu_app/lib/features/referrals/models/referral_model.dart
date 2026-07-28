class ReferralModel {
  final int id;
  final String firstName;
  final String lastName;
  final String phone;
  final DateTime joinedDate;
  final double earningsFromUser;

  ReferralModel({
    required this.id,
    required this.firstName,
    required this.lastName,
    required this.phone,
    required this.joinedDate,
    required this.earningsFromUser,
  });

  String get fullName => '$firstName $lastName';

  factory ReferralModel.fromJson(Map<String, dynamic> json) {
    return ReferralModel(
      id: json['id'] ?? 0,
      firstName: json['first_name'] ?? '',
      lastName: json['last_name'] ?? '',
      phone: json['phone'] ?? '',
      joinedDate: DateTime.tryParse(json['created_at'] ?? '') ?? DateTime.now(),
      earningsFromUser: double.tryParse(json['earnings_from_user']?.toString() ?? '0') ?? 0.0,
    );
  }
}
