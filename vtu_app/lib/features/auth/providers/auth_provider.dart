import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import '../../../core/services/pin_service.dart';
import '../../../core/storage/secure_storage.dart';
import '../data/auth_repository.dart';
import '../models/user_model.dart';
import '../../wallet/data/wallet_repository.dart';

// Auth State
enum AuthStatus { initial, loading, authenticated, unauthenticated, error }

class AuthState {
  final AuthStatus status;
  final UserModel? user;
  final String? errorMessage;

  const AuthState({
    this.status = AuthStatus.initial,
    this.user,
    this.errorMessage,
  });

  AuthState copyWith({
    AuthStatus? status,
    UserModel? user,
    String? errorMessage,
  }) {
    return AuthState(
      status: status ?? this.status,
      user: user ?? this.user,
      errorMessage: errorMessage,
    );
  }
}

// Auth Notifier
class AuthNotifier extends StateNotifier<AuthState> {
  final AuthRepository _repo = AuthRepository();

  AuthNotifier() : super(const AuthState());

  /// Restore logged-in user from local storage (fast, no network).
  Future<bool> restoreSessionFromCache() async {
    final token = await SecureStorage.getAccessToken();
    final userData = await SecureStorage.getUserData();
    if (token == null || userData == null) {
      state = const AuthState(status: AuthStatus.unauthenticated);
      return false;
    }
    try {
      final user = UserModel.fromJsonString(userData);
      state = AuthState(status: AuthStatus.authenticated, user: user);
      return true;
    } catch (_) {
      state = const AuthState(status: AuthStatus.unauthenticated);
      return false;
    }
  }

  /// Refresh token and balance after UI is already visible.
  Future<void> refreshSessionInBackground() async {
    try {
      final user = await _repo.tryAutoLogin();
      if (user != null) {
        state = AuthState(status: AuthStatus.authenticated, user: user);
        await updateBalance();
      }
    } catch (_) {}
  }

  Future<void> tryAutoLogin() async {
    state = state.copyWith(status: AuthStatus.loading);
    try {
      final user = await _repo.tryAutoLogin();
      if (user != null) {
        state = AuthState(status: AuthStatus.authenticated, user: user);
      } else {
        state = const AuthState(status: AuthStatus.unauthenticated);
      }
    } catch (e) {
      state = const AuthState(status: AuthStatus.unauthenticated);
    }
  }

  Future<void> login({required String phone, required String password}) async {
    state = state.copyWith(status: AuthStatus.loading);
    try {
      final user = await _repo.login(phone: phone, password: password);
      state = AuthState(status: AuthStatus.authenticated, user: user);
      await _prefetchWalletDetails();
    } catch (e) {
      state = AuthState(
        status: AuthStatus.error,
        errorMessage: e is ApiException ? e.message : e.toString(),
      );
    }
  }

  Future<void> register({
    required String firstName,
    required String lastName,
    required String phone,
    required String email,
    required String password,
    required String confirmPassword,
    required String transactionPin,
    String? referralCode,
  }) async {
    state = state.copyWith(status: AuthStatus.loading);
    try {
      final user = await _repo.register(
        firstName: firstName,
        lastName: lastName,
        phone: phone,
        email: email,
        password: password,
        confirmPassword: confirmPassword,
        transactionPin: transactionPin,
        referralCode: referralCode,
      );
      state = AuthState(status: AuthStatus.authenticated, user: user);
      await _prefetchWalletDetails();
    } catch (e) {
      state = AuthState(
        status: AuthStatus.error,
        errorMessage: e is ApiException ? e.message : e.toString(),
      );
    }
  }

  Future<void> _prefetchWalletDetails() async {
    try {
      final details = await WalletRepository().getWalletDetails();
      updateLocalWallet(
        balance: details.balance,
        referralEarnings: double.tryParse(details.referralEarnings) ?? 0.0,
      );
    } catch (_) {}
  }

  Future<void> refreshProfile() async {
    try {
      final user = await _repo.getProfile();
      state = state.copyWith(user: user);
    } catch (_) {}
  }

  Future<void> updateBalance() async {
    try {
      final walletData = await _repo.getBalance();
      if (state.user != null) {
        state = state.copyWith(
          user: state.user!.copyWith(
            balance: walletData['balance'],
            referralEarnings: double.tryParse(walletData['referral_earnings'] ?? '0') ?? 0.0,
          ),
        );
      }
    } catch (_) {}
  }

  void updateLocalWallet({String? balance, double? referralEarnings}) {
    if (state.user != null) {
      state = state.copyWith(
        user: state.user!.copyWith(
          balance: balance,
          referralEarnings: referralEarnings,
        ),
      );
    }
  }

  void updateLocalBalance(String balance) {
    updateLocalWallet(balance: balance);
  }

  Future<void> logout() async {
    await _repo.logout();
    await PinService().clearAppLock();
    AppLockSession.reset();
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  /// Called when tokens are cleared after a failed refresh (storage already empty).
  void onSessionExpired() {
    AppLockSession.reset();
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  void clearError() {
    if (state.status == AuthStatus.error) {
      state = const AuthState(status: AuthStatus.unauthenticated);
    }
  }
}

// Provider
final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  return AuthNotifier();
});
