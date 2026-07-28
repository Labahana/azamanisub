import 'dart:convert';

class UserModel {
  final int id;
  final String firstName;
  final String lastName;
  final String email;
  final String phone;
  final String balance;
  final String role;
  final String? referralCode;
  final double referralEarnings;

  UserModel({
    required this.id,
    required this.firstName,
    required this.lastName,
    required this.email,
    required this.phone,
    required this.balance,
    required this.role,
    this.referralCode,
    this.referralEarnings = 0.0,
  });

  String get fullName => '$firstName $lastName';

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] is int 
          ? json['id'] 
          : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      firstName: json['first_name'] ?? '',
      lastName: json['last_name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'] ?? '',
      balance: (json['balance'] ?? '0.00').toString(),
      role: json['role'] ?? 'user',
      referralCode: json['referral_code'],
      referralEarnings: double.tryParse(json['referral_earnings']?.toString() ?? '0') ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'first_name': firstName,
    'last_name': lastName,
    'email': email,
    'phone': phone,
    'balance': balance,
    'role': role,
    'referral_code': referralCode,
    'referral_earnings': referralEarnings,
  };

  String toJsonString() => jsonEncode(toJson());

  factory UserModel.fromJsonString(String jsonStr) {
    return UserModel.fromJson(jsonDecode(jsonStr));
  }

  UserModel copyWith({String? balance, double? referralEarnings}) {
    return UserModel(
      id: id,
      firstName: firstName,
      lastName: lastName,
      email: email,
      phone: phone,
      balance: balance ?? this.balance,
      role: role,
      referralCode: referralCode,
      referralEarnings: referralEarnings ?? this.referralEarnings,
    );
  }
}
