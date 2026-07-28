import 'package:dio/dio.dart';
import '../auth/session_expired_handler.dart';
import '../constants/api_constants.dart';
import '../storage/secure_storage.dart';

class ApiClient {
  static final ApiClient _instance = ApiClient._internal();
  factory ApiClient() => _instance;

  late final Dio dio;

  ApiClient._internal() {
    dio = Dio(
      BaseOptions(
        baseUrl: ApiConstants.baseUrl,
        connectTimeout: const Duration(seconds: 15),
        receiveTimeout: const Duration(seconds: 30),
        validateStatus: (status) => status! < 500, // Handle 400-level errors gracefully
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
      ),
    );

    dio.interceptors.add(_TokenInterceptor());
    dio.interceptors.add(
      LogInterceptor(requestBody: true, responseBody: true, error: true),
    );
  }
}

class _TokenInterceptor extends Interceptor {
  bool _isRefreshing = false;

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Skip auth header for login/register/refresh
    final noAuthPaths = [
      ApiConstants.login,
      ApiConstants.register,
      ApiConstants.refresh,
      ApiConstants.validateReferral,
    ];

    if (!noAuthPaths.contains(options.path)) {
      final token = await SecureStorage.getAccessToken();
      if (token != null) {
        options.headers['Authorization'] = 'Bearer $token';
      }
    }

    handler.next(options);
  }

  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) async {
    // Handle 401 here because validateStatus allows 4xx through as non-errors,
    // which means onError never fires for expired JWT tokens.
    if (response.statusCode == 401 && !_isRefreshing) {
      _isRefreshing = true;

      final refreshed = await _tryRefreshToken();
      if (refreshed) {
        response.requestOptions.headers['Authorization'] =
            'Bearer ${await SecureStorage.getAccessToken()}';
        final retryResponse = await ApiClient().dio.fetch(
          response.requestOptions,
        );
        _isRefreshing = false;
        return handler.next(retryResponse);
      }

      await _invalidateSession();
      _isRefreshing = false;
    }

    handler.next(response);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Fallback: handle 401 if it comes through as an error (e.g. from 5xx validateStatus change)
    if (err.response?.statusCode == 401 && !_isRefreshing) {
      _isRefreshing = true;

      final refreshed = await _tryRefreshToken();
      if (refreshed) {
        err.requestOptions.headers['Authorization'] =
            'Bearer ${await SecureStorage.getAccessToken()}';
        final retryResponse = await ApiClient().dio.fetch(
          err.requestOptions,
        );
        _isRefreshing = false;
        return handler.resolve(retryResponse);
      }

      await _invalidateSession();
      _isRefreshing = false;
    }

    handler.next(err);
  }

  Future<bool> _tryRefreshToken() async {
    try {
      final refreshToken = await SecureStorage.getRefreshToken();
      if (refreshToken == null) return false;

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

      if (response.data['status'] == 'success') {
        final newToken = response.data['data']['access_token'];
        await SecureStorage.saveAccessToken(newToken);
        return true;
      }
    } catch (_) {}

    return false;
  }

  Future<void> _invalidateSession() async {
    await SecureStorage.clearAll();
    SessionExpiredHandler.notify();
  }
}

// Typed API exceptions
class ApiException implements Exception {
  final String message;
  final String? errorCode;
  final int? statusCode;

  ApiException(this.message, {this.errorCode, this.statusCode});

  factory ApiException.fromResponse(Response response) {
    final data = response.data;
    return ApiException(
      data['message'] ?? 'An error occurred',
      errorCode: data['error_code'] ?? data['code'],
      statusCode: response.statusCode,
    );
  }

  factory ApiException.fromDio(DioException error) {
    final response = error.response;
    final data = response?.data;
    if (data is Map) {
      return ApiException(
        data['message']?.toString() ?? 'Request failed',
        errorCode: data['error_code']?.toString() ?? data['code']?.toString(),
        statusCode: response?.statusCode,
      );
    }

    if (response?.statusCode == 500) {
      return ApiException(
        'Server error. Please try again later or contact support.',
        statusCode: 500,
      );
    }

    return ApiException(
      error.message ?? 'Network error. Check your connection and try again.',
      statusCode: response?.statusCode,
    );
  }

  @override
  String toString() => message;
}
