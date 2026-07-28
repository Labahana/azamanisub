import 'package:dio/dio.dart';
import '../../../core/auth/session_expired_handler.dart';
import '../../../core/network/api_client.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/storage/secure_storage.dart';
import '../models/user_model.dart';

class AuthRepository {
  final Dio _dio = ApiClient().dio;

  Future<UserModel> login({
    required String phone,
    required String password,
  }) async {
    try {
      final response = await _dio.post(
        ApiConstants.login,
        data: {'phone': phone, 'password': password},
      );

      final data = response.data;
      if (data['status'] != 'success') {
        throw ApiException(
          data['message'] ?? 'Login failed',
          errorCode: data['error_code'],
          statusCode: response.statusCode,
        );
      }

      final tokenData = data['data'];
      await SecureStorage.saveTokens(
        accessToken: tokenData['access_token'],
        refreshToken: tokenData['refresh_token'],
      );

      final user = UserModel.fromJson(tokenData['user']);
      await SecureStorage.saveUserData(user.toJsonString());
      return user;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<UserModel> register({
    required String firstName,
    required String lastName,
    required String phone,
    required String email,
    required String password,
    required String confirmPassword,
    required String transactionPin,
    String? referralCode,
  }) async {
    try {
      final response = await _dio.post(
        ApiConstants.register,
        data: {
          'first_name': firstName,
          'last_name': lastName,
          'phone': phone,
          'email': email,
          'password': password,
          'confirm_password': confirmPassword,
          'transaction_pin': transactionPin,
          if (referralCode != null && referralCode.isNotEmpty)
            'referral_code': referralCode,
        },
      );

      final data = response.data;
      if (data['status'] != 'success') {
        throw ApiException(
          data['message'] ?? 'Registration failed',
          errorCode: data['error_code'],
          statusCode: response.statusCode,
        );
      }

      final tokenData = data['data'];
      await SecureStorage.saveTokens(
        accessToken: tokenData['access_token'],
        refreshToken: tokenData['refresh_token'],
      );

      final user = UserModel.fromJson(tokenData['user']);
      await SecureStorage.saveUserData(user.toJsonString());
      return user;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<UserModel?> tryAutoLogin() async {
    final refreshToken = await SecureStorage.getRefreshToken();
    if (refreshToken == null) return null;

    try {
      final refreshDio = Dio(
        BaseOptions(
          baseUrl: ApiConstants.baseUrl,
          headers: {'Content-Type': 'application/json'},
        ),
      );

      final response = await refreshDio.post(
        ApiConstants.refresh,
        data: {'refresh_token': refreshToken},
      );

      final data = response.data;
      if (data['status'] == 'success') {
        await SecureStorage.saveAccessToken(data['data']['access_token']);
        final user = UserModel.fromJson(data['data']['user']);
        await SecureStorage.saveUserData(user.toJsonString());
        return user;
      }
    } catch (_) {}

    await SecureStorage.clearAll();
    SessionExpiredHandler.notify();
    return null;
  }

  Future<void> logout() async {
    await SecureStorage.clearAll();
  }

  Future<UserModel> getProfile() async {
    final response = await _dio.get(ApiConstants.profile);
    final data = response.data;
    if (data['status'] == 'success') {
      return UserModel.fromJson(data['data']);
    }
    throw ApiException(data['message'] ?? 'Failed to load profile');
  }

  Future<Map<String, String>> getBalance() async {
    final response = await _dio.get(ApiConstants.balance);
    final data = response.data;
    if (data['status'] == 'success') {
      return {
        'balance': data['data']['balance'].toString(),
        'referral_earnings': data['data']['referral_earnings']?.toString() ?? '0.00',
      };
    }
    throw ApiException(data['message'] ?? 'Failed to load balance');
  }

  Future<void> changePassword({
    required String oldPassword,
    required String newPassword,
  }) async {
    final response = await _dio.post(
      ApiConstants.profile,
      data: {
        'action': 'change_password',
        'old_password': oldPassword,
        'new_password': newPassword,
      },
    );
    final data = response.data;
    if (data['status'] != 'success') {
      throw ApiException(data['message'] ?? 'Failed to change password');
    }
  }

  Future<void> changePin({
    required String password,
    required String newPin,
  }) async {
    final response = await _dio.post(
      ApiConstants.profile,
      data: {'action': 'change_pin', 'password': password, 'new_pin': newPin},
    );
    final data = response.data;
    if (data['status'] != 'success') {
      throw ApiException(data['message'] ?? 'Failed to change PIN');
    }
  }

  Future<String> deleteAccount({required String password}) async {
    final response = await _dio.post(
      ApiConstants.profile,
      data: {'action': 'delete_account', 'password': password},
    );
    final data = response.data;
    if (data['status'] != 'success') {
      throw ApiException(
        data['message'] ?? 'Could not delete account',
        errorCode: data['error_code'],
        statusCode: response.statusCode,
      );
    }
    await SecureStorage.clearAll();
    return data['message'] as String? ??
        'Your account has been deleted. You can no longer sign in.';
  }
}
