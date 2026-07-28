import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../data/referral_repository.dart';
import '../models/referral_stats_model.dart';
import '../models/referral_model.dart';

enum ReferralStatus { initial, loading, success, error }

class ReferralState {
  final ReferralStatus status;
  final ReferralStatsModel? stats;
  final List<ReferralModel> referrals;
  final int currentPage;
  final int totalPages;
  final int totalReferrals;
  final String? errorMessage;

  const ReferralState({
    this.status = ReferralStatus.initial,
    this.stats,
    this.referrals = const [],
    this.currentPage = 1,
    this.totalPages = 1,
    this.totalReferrals = 0,
    this.errorMessage,
  });

  ReferralState copyWith({
    ReferralStatus? status,
    ReferralStatsModel? stats,
    List<ReferralModel>? referrals,
    int? currentPage,
    int? totalPages,
    int? totalReferrals,
    String? errorMessage,
  }) {
    return ReferralState(
      status: status ?? this.status,
      stats: stats ?? this.stats,
      referrals: referrals ?? this.referrals,
      currentPage: currentPage ?? this.currentPage,
      totalPages: totalPages ?? this.totalPages,
      totalReferrals: totalReferrals ?? this.totalReferrals,
      errorMessage: errorMessage,
    );
  }
}

class ReferralNotifier extends StateNotifier<ReferralState> {
  final ReferralRepository _repo = ReferralRepository();

  ReferralNotifier() : super(const ReferralState());

  Future<void> loadReferralStats() async {
    state = state.copyWith(status: ReferralStatus.loading, errorMessage: null);
    try {
      final stats = await _repo.getReferralStats();
      state = state.copyWith(
        status: ReferralStatus.success,
        stats: stats,
      );
    } catch (e) {
      state = state.copyWith(
        status: ReferralStatus.error,
        errorMessage: e.toString(),
      );
    }
  }

  Future<void> loadReferrals({int page = 1}) async {
    state = state.copyWith(status: ReferralStatus.loading, errorMessage: null);
    try {
      final data = await _repo.getReferrals(page: page);
      state = state.copyWith(
        status: ReferralStatus.success,
        referrals: data['referrals'],
        currentPage: data['current_page'],
        totalPages: data['pages'],
        totalReferrals: data['total'],
      );
    } catch (e) {
      state = state.copyWith(
        status: ReferralStatus.error,
        errorMessage: e.toString(),
      );
    }
  }

  Future<Map<String, dynamic>> validateReferralCode(String code) async {
    try {
      return await _repo.validateReferralCode(code);
    } catch (e) {
      return {'valid': false, 'message': e.toString()};
    }
  }

  void clearError() {
    if (state.status == ReferralStatus.error) {
      state = ReferralState(
        status: ReferralStatus.initial,
        stats: state.stats,
        referrals: state.referrals,
      );
    }
  }
}

// Provider
final referralProvider = StateNotifierProvider<ReferralNotifier, ReferralState>((ref) {
  return ReferralNotifier();
});
