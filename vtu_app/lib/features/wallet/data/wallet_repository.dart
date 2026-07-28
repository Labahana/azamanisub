import 'package:dio/dio.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../models/wallet_details_model.dart';

class WalletRepository {
  final Dio _dio = ApiClient().dio;

  Future<WalletDetails> getWalletDetails() async {
    final response = await _dio.get(ApiConstants.wallet);
    final data = response.data;

    if (data is Map && data['status'] == 'success' && data['data'] != null) {
      return WalletDetails.fromJson(
        Map<String, dynamic>.from(data['data'] as Map),
      );
    }

    throw ApiException(
      data is Map ? (data['message']?.toString() ?? 'Failed to load wallet') : 'Failed to load wallet',
      errorCode: data is Map ? data['error_code']?.toString() : null,
      statusCode: response.statusCode,
    );
  }

  Future<WalletDetails> submitKyc({
    required String idType,
    required String idNumber,
  }) async {
    final response = await _dio.post(
      ApiConstants.walletKyc,
      data: {
        'id_type': idType,
        'id_number': idNumber,
        'consent': true,
      },
    );

    final data = response.data;
    if (data is Map && data['status'] == 'success' && data['data'] != null) {
      return WalletDetails.fromJson(
        Map<String, dynamic>.from(data['data'] as Map),
      );
    }

    throw ApiException(
      data is Map ? (data['message']?.toString() ?? 'KYC verification failed') : 'KYC verification failed',
      errorCode: data is Map ? data['error_code']?.toString() : null,
      statusCode: response.statusCode,
    );
  }
}
