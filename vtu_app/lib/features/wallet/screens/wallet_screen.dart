import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/widgets/kyc_verification_card.dart';
import '../../auth/providers/auth_provider.dart';
import '../data/wallet_repository.dart';
import '../models/wallet_details_model.dart';

class WalletScreen extends ConsumerStatefulWidget {
  const WalletScreen({super.key});

  @override
  ConsumerState<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends ConsumerState<WalletScreen> {
  final _repo = WalletRepository();
  WalletDetails? _wallet;
  int _selectedIdx = 0;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetchWallet();
  }

  Future<void> _fetchWallet() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final details = await _repo.getWalletDetails();
      if (!mounted) return;

      ref.read(authProvider.notifier).updateLocalWallet(
            balance: details.balance,
            referralEarnings: double.tryParse(details.referralEarnings) ?? 0.0,
          );

      setState(() {
        _wallet = details;
        _selectedIdx = 0;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _error = 'Could not load wallet details.';
          _loading = false;
        });
      }
    }
  }

  Future<void> _submitKyc(String idType, String idNumber) async {
    try {
      final details = await _repo.submitKyc(idType: idType, idNumber: idNumber);
      if (!mounted) return;

      ref.read(authProvider.notifier).updateLocalWallet(
            balance: details.balance,
            referralEarnings: double.tryParse(details.referralEarnings) ?? 0.0,
          );

      setState(() {
        _wallet = details;
        _selectedIdx = 0;
      });

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            details.hasVirtualAccount
                ? 'Your funding account is ready.'
                : 'Identity saved. Funding account will appear when the gateway is active.',
          ),
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message)),
      );
      rethrow;
    }
  }

  void _copyToClipboard(String text) {
    Clipboard.setData(ClipboardData(text: text));
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Copied to clipboard!'),
        duration: Duration(seconds: 1),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;
    final wallet = _wallet;
    final accounts = wallet?.accounts ?? [];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Fund Wallet'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _loading ? null : _fetchWallet,
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _fetchWallet,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        gradient: AppColors.balanceGradient,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Column(
                        children: [
                          Text(
                            'Current Balance',
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.8),
                              fontSize: 14,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            '₦${user?.balance ?? wallet?.balance ?? '0.00'}',
                            style: const TextStyle(
                              fontSize: 32,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),
                    if (_error != null)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 16),
                        child: Text(
                          _error!,
                          style: const TextStyle(color: AppColors.error),
                        ),
                      ),
                    if (wallet != null && wallet.kycRequired && !wallet.hasVirtualAccount)
                      KycVerificationCard(
                        gatewayInactive: wallet.gatewayInactive,
                        onSubmit: _submitKyc,
                      )
                    else if (wallet != null && wallet.vaPending)
                      _statusCard(
                        icon: Icons.hourglass_top_rounded,
                        title: 'Setting up your account',
                        message:
                            'Your PalmPay / Opay funding details are being created. Pull down to refresh in a few seconds.',
                        color: const Color(0xFFE8F4FD),
                      )
                    else if (wallet != null && wallet.vaFailed)
                      _statusCard(
                        icon: Icons.error_outline_rounded,
                        title: 'Funding account pending',
                        message: wallet.message ??
                            'Your bank account could not be issued yet. Pull down to retry.',
                        color: const Color(0xFFFFF3E0),
                      )
                    else if (wallet != null && wallet.kycPending)
                      _statusCard(
                        icon: Icons.hourglass_top_rounded,
                        title: 'Identity verified',
                        message:
                            'Your ID is on file. Bank details will appear once the payment gateway is activated.',
                        color: const Color(0xFFFFF8E1),
                      )
                    else if (wallet != null && wallet.gatewayInactive && accounts.isEmpty)
                      _statusCard(
                        icon: Icons.info_outline_rounded,
                        title: 'Funding coming soon',
                        message: 'Wallet funding will be available once a payment gateway is activated.',
                      )
                    else
                      _bankTransferCard(accounts),
                    const SizedBox(height: 16),
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: AppColors.info.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Row(
                        children: [
                          Icon(
                            Icons.info_outline_rounded,
                            color: AppColors.info,
                            size: 20,
                          ),
                          SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Transfer to your dedicated account. A stamp duty of ₦50 may apply.',
                              style: TextStyle(
                                fontSize: 12,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _statusCard({
    required IconData icon,
    required String title,
    required String message,
    Color color = const Color(0xFFF8F9FA),
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE8ECF4)),
      ),
      child: Column(
        children: [
          Icon(icon, color: AppColors.primary, size: 28),
          const SizedBox(height: 10),
          Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
          const SizedBox(height: 6),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
          ),
        ],
      ),
    );
  }

  Widget _bankTransferCard(List<WalletAccount> accounts) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE8ECF4)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.account_balance_rounded, color: AppColors.primary),
              SizedBox(width: 10),
              Text(
                'Bank Transfer',
                style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16),
              ),
            ],
          ),
          const SizedBox(height: 4),
          const Text(
            'Transfer to any of the accounts below to fund your wallet instantly.',
            style: TextStyle(color: AppColors.textSecondary, fontSize: 13),
          ),
          if (accounts.length > 1) ...[
            const SizedBox(height: 14),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: List.generate(accounts.length, (i) {
                  return Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: GestureDetector(
                      onTap: () => setState(() => _selectedIdx = i),
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 8,
                        ),
                        decoration: BoxDecoration(
                          color: _selectedIdx == i
                              ? AppColors.primary
                              : Colors.transparent,
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: AppColors.primary),
                        ),
                        child: Text(
                          accounts[i].bankName,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: _selectedIdx == i
                                ? Colors.white
                                : AppColors.primary,
                          ),
                        ),
                      ),
                    ),
                  );
                }),
              ),
            ),
          ],
          const SizedBox(height: 16),
          if (accounts.isNotEmpty)
            ..._buildAccountDetails(accounts[_selectedIdx])
          else
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: const Color(0xFFF8F9FA),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Center(
                child: Text(
                  _wallet?.vaPending == true
                      ? 'Your funding account is being set up.\nPull down to refresh shortly.'
                      : 'No virtual accounts available yet.\nPull down to refresh or contact support.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppColors.textSecondary),
                ),
              ),
            ),
        ],
      ),
    );
  }

  List<Widget> _buildAccountDetails(WalletAccount account) {
    return [
      _accountRow('Bank', account.bankName),
      const Divider(height: 1),
      _accountRow('Account Number', account.accountNumber, copyable: true),
      const Divider(height: 1),
      _accountRow('Account Name', account.accountName),
    ];
  }

  Widget _accountRow(String label, String value, {bool copyable = false}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: const BoxDecoration(color: Color(0xFFF8F9FA)),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
          ),
          Row(
            children: [
              Text(
                value,
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
              ),
              if (copyable) ...[
                const SizedBox(width: 10),
                GestureDetector(
                  onTap: () => _copyToClipboard(value),
                  child: Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: AppColors.primary,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: const Icon(
                      Icons.copy_rounded,
                      size: 14,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}
