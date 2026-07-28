import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_colors.dart';
import '../../auth/providers/auth_provider.dart';
import '../../wallet/data/wallet_repository.dart';
import '../../wallet/models/wallet_details_model.dart';

class DashboardScreen extends ConsumerStatefulWidget {
  const DashboardScreen({super.key});

  @override
  ConsumerState<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends ConsumerState<DashboardScreen> {
  bool _balanceVisible = true;
  WalletDetails? _walletDetails;
  int _selectedBankIdx = 0;
  final _walletRepo = WalletRepository();

  @override
  void initState() {
    super.initState();
    _loadInitialData();
  }

  Future<void> _loadInitialData() async {
    await _loadWalletDetails();
    if (mounted) {
      await ref.read(authProvider.notifier).updateBalance();
    }
  }

  Future<void> _loadWalletDetails() async {
    try {
      final details = await _walletRepo.getWalletDetails();
      if (!mounted) return;

      ref.read(authProvider.notifier).updateLocalWallet(
            balance: details.balance,
            referralEarnings: double.tryParse(details.referralEarnings) ?? 0.0,
          );

      setState(() => _walletDetails = details);
    } catch (_) {}
  }

  List<Map<String, dynamic>> get _accounts =>
      _walletDetails?.accounts.map((a) => a.toMap()).toList() ?? [];

  Future<void> _refresh() async {
    await ref.read(authProvider.notifier).updateBalance();
    await _loadWalletDetails();
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _refresh,
        color: AppColors.primary,
        child: SafeArea(
          child: SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const SizedBox(height: 16),
                // App bar
                Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      decoration: const BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        image: DecorationImage(
                          image: AssetImage('assets/images/logo.jpg'),
                          fit: BoxFit.contain,
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'azamanisub',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              color: AppColors.textPrimary,
                            ),
                          ),
                          Text(
                            'Welcome, ${user?.firstName ?? 'User'}! ðŸ‘‹',
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFFF0F4FF),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: IconButton(
                        icon: const Icon(
                          Icons.notifications_outlined,
                          color: AppColors.primary,
                        ),
                        onPressed: () {},
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 24),

                // Balance Card
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    gradient: AppColors.balanceGradient,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.primary.withValues(alpha: 0.3),
                        blurRadius: 20,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            'Main Balance',
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.8),
                              fontSize: 14,
                            ),
                          ),
                          GestureDetector(
                            onTap: () => setState(
                              () => _balanceVisible = !_balanceVisible,
                            ),
                            child: Icon(
                              _balanceVisible
                                  ? Icons.visibility_rounded
                                  : Icons.visibility_off_rounded,
                              color: Colors.white.withValues(alpha: 0.8),
                              size: 22,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        _balanceVisible
                            ? '₦${user?.balance ?? '0.00'}'
                            : '₦ ****',
                        style: const TextStyle(
                          fontSize: 32,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                          letterSpacing: -0.5,
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(
                        'Total Referral Earnings',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.75),
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.3,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        _balanceVisible
                            ? '₦${(user?.referralEarnings ?? 0).toStringAsFixed(2)}'
                            : '₦ ****',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: Colors.white.withValues(alpha: 0.95),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        'Credited to your main wallet',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.65),
                          fontSize: 11,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),

                // Premium Funding Details Carousel
                if (_accounts.isNotEmpty) ...[
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Funding Accounts',
                        style: TextStyle(
                            fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                      if (_accounts.length > 1)
                        Row(
                          children: List.generate(
                            _accounts.length,
                            (index) => Container(
                              margin: const EdgeInsets.symmetric(horizontal: 2),
                              width: _selectedBankIdx == index ? 16 : 6,
                              height: 6,
                              decoration: BoxDecoration(
                                color: _selectedBankIdx == index
                                    ? AppColors.primary
                                    : AppColors.primary.withValues(alpha: 0.2),
                                borderRadius: BorderRadius.circular(3),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    height: 190,
                    child: PageView.builder(
                      itemCount: _accounts.length,
                      controller: PageController(viewportFraction: 0.95),
                      onPageChanged: (index) {
                        setState(() => _selectedBankIdx = index);
                      },
                      itemBuilder: (context, index) {
                        final account = _accounts[index];
                        return Container(
                          margin: const EdgeInsets.only(right: 12),
                          padding: const EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            color: const Color(0xFF1E293B), // Premium dark theme
                            borderRadius: BorderRadius.circular(24),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.1),
                                blurRadius: 10,
                                offset: const Offset(0, 4),
                              ),
                            ],
                            image: const DecorationImage(
                              image: AssetImage('assets/images/logo.jpg'),
                              fit: BoxFit.cover,
                              opacity: 0.03, // Subtle watermark
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(8),
                                        decoration: BoxDecoration(
                                          color: Colors.white.withValues(
                                              alpha: 0.1),
                                          borderRadius:
                                              BorderRadius.circular(10),
                                        ),
                                        child: const Icon(
                                          Icons.account_balance_rounded,
                                          color: Colors.white,
                                          size: 20,
                                        ),
                                      ),
                                      const SizedBox(width: 12),
                                      Text(
                                        account['bank_name'] ?? 'Bank',
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 16,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const Icon(
                                    Icons.contactless_rounded,
                                    color: Colors.white54,
                                  ),
                                ],
                              ),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        account['account_name'] ?? 'Account Name',
                                        style: TextStyle(
                                          color: Colors.white.withValues(
                                              alpha: 0.7),
                                          fontSize: 12,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        account['account_number'] ?? '0000000000',
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 22,
                                          letterSpacing: 2,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ],
                                  ),
                                  GestureDetector(
                                    onTap: () {
                                      final number = account['account_number'] ?? '';
                                      Clipboard.setData(
                                          ClipboardData(text: number));
                                      ScaffoldMessenger.of(context).showSnackBar(
                                        const SnackBar(
                                          content: Text('Account number copied!'),
                                          behavior: SnackBarBehavior.floating,
                                          duration: Duration(seconds: 2),
                                        ),
                                      );
                                    },
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 12, vertical: 8),
                                      decoration: BoxDecoration(
                                        color: AppColors.primary,
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: const Text(
                                        'Copy',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontWeight: FontWeight.w600,
                                          fontSize: 12,
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                  ),
                  const SizedBox(height: 28),
                ] else if (_walletDetails != null &&
                    _accounts.isEmpty &&
                    _walletDetails!.showFundingBanner) ...[
                  _fundingStatusBanner(_walletDetails!),
                  const SizedBox(height: 28),
                ],

                // Services
                const Text(
                  'Our Services',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Choose a service to get started',
                  style: TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 16),
                GridView.count(
                  crossAxisCount: 3,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 12,
                  crossAxisSpacing: 12,
                  childAspectRatio: 0.95,
                  children: [
                    _ServiceCard(
                      icon: Icons.phone_android_rounded,
                      label: 'Airtime',
                      color: AppColors.accent,
                      onTap: () => context.push('/buy-airtime'),
                    ),
                    _ServiceCard(
                      icon: Icons.wifi_rounded,
                      label: 'Data',
                      color: AppColors.primary,
                      onTap: () => context.push('/buy-data'),
                    ),
                    _ServiceCard(
                      icon: Icons.tv_rounded,
                      label: 'Cable TV',
                      color: const Color(0xFF9C27B0),
                      onTap: () => context.push('/cable-tv'),
                    ),
                    _ServiceCard(
                      icon: Icons.bolt_rounded,
                      label: 'Electricity',
                      color: AppColors.warning,
                      onTap: () => context.push('/electricity'),
                    ),
                    _ServiceCard(
                      icon: Icons.school_rounded,
                      label: 'Exam PINs',
                      color: const Color(0xFF00BCD4),
                      onTap: () => context.push('/exam-pins'),
                    ),
                    _ServiceCard(
                      icon: Icons.account_balance_wallet_rounded,
                      label: 'Fund Wallet',
                      color: AppColors.secondary,
                      onTap: () => context.push('/fund-wallet'),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _fundingStatusBanner(WalletDetails wallet) {
    final IconData icon;
    final String title;
    final String message;

    if (wallet.kycRequired) {
      icon = Icons.verified_user_outlined;
      title = 'Verify to fund wallet';
      message =
          'Submit your BVN or NIN to get a dedicated bank account for wallet funding.';
    } else if (wallet.vaPending) {
      icon = Icons.hourglass_top_rounded;
      title = 'Setting up funding account';
      message =
          'Your PalmPay / Opay account is being created automatically. Tap to refresh.';
    } else if (wallet.vaFailed) {
      icon = Icons.error_outline_rounded;
      title = 'Funding account pending';
      message = wallet.message ??
          'Your bank account could not be issued yet. Tap to retry.';
    } else {
      icon = Icons.hourglass_top_rounded;
      title = 'Funding account pending';
      message =
          'Your identity is on file. Bank details will appear once the payment gateway is active.';
    }

    return GestureDetector(
      onTap: () => context.push('/fund-wallet'),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: [
              AppColors.primary.withValues(alpha: 0.12),
              AppColors.secondary.withValues(alpha: 0.08),
            ],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.primary.withValues(alpha: 0.2)),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: AppColors.primary),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    message,
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: AppColors.primary),
          ],
        ),
      ),
    );
  }

  // Removed unused _fundingRow
}

class _ServiceCard extends StatelessWidget {
  final IconData? icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _ServiceCard({
    this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  Widget _buildIcon() {
    return Icon(icon, size: 26, color: color);
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFEEF2F6)),
          boxShadow: [
            BoxShadow(
              color: color.withValues(alpha: 0.06),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(14),
              ),
              child: _buildIcon(),
            ),
            const SizedBox(height: 10),
            Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppColors.textPrimary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
