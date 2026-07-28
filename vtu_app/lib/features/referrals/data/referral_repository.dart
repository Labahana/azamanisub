import '../../../core/network/api_client.dart';
import '../../../core/constants/api_constants.dart';
import '../models/referral_stats_model.dart';
import '../models/referral_model.dart';

class ReferralRepository {
  final _dio = ApiClient().dio;

  Future<ReferralStatsModel> getReferralStats() async {
    final response = await _dio.get(ApiConstants.referralStats);
    final data = response.data;
    
    if (data['status'] == 'success') {
      return ReferralStatsModel.fromJson(data['data']);
    }
    throw Exception(data['message'] ?? 'Failed to load referral stats');
  }

  Future<Map<String, dynamic>> getReferrals({int page = 1, int perPage = 10}) async {
    final response = await _dio.get(
      ApiConstants.referrals,
      queryParameters: {'page': page, 'per_page': perPage},
    );
    final data = response.data;
    
    if (data['status'] == 'success') {
      final referralsData = data['data'];
      final referrals = (referralsData['referrals'] as List)
          .map((r) => ReferralModel.fromJson(r))
          .toList();
      return {
        'referrals': referrals,
        'total': referralsData['total'] ?? 0,
        'pages': referralsData['pages'] ?? 1,
        'current_page': referralsData['current_page'] ?? 1,
      };
    }
    throw Exception(data['message'] ?? 'Failed to load referrals');
  }

  Future<Map<String, dynamic>> validateReferralCode(String code) async {
    final response = await _dio.post(
      ApiConstants.validateReferral,
      data: {'referral_code': code},
    );
    final data = response.data;
    
    if (data['status'] == 'success') {
      return {
        'valid': true,
        'referrerName': data['data']?['referrer_name'] ?? '',
      };
    }
    return {'valid': false, 'message': data['message'] ?? 'Invalid code'};
  }
}
