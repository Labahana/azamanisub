import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/services/biometric_service.dart';
import '../../../core/services/pin_service.dart';

class AppLockPromptScreen extends StatefulWidget {
  const AppLockPromptScreen({super.key});

  @override
  State<AppLockPromptScreen> createState() => _AppLockPromptScreenState();
}

class _AppLockPromptScreenState extends State<AppLockPromptScreen> {
  final _pinService = PinService();
  final _biometricService = BiometricService();
  bool _biometricAvailable = false;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _loadBiometricAvailability();
  }

  Future<void> _loadBiometricAvailability() async {
    final available = await _biometricService.isBiometricAvailable();
    if (mounted) setState(() => _biometricAvailable = available);
  }

  Future<void> _skip() async {
    await _pinService.markAppLockPromptSeen();
    if (mounted) context.go('/');
  }

  Future<void> _enableBiometric() async {
    if (_busy) return;
    setState(() => _busy = true);
    final success =
        await _pinService.enableBiometricWithAuth(_biometricService);
    if (!mounted) return;
    if (success) {
      await _pinService.markUnlocked();
      await _pinService.markAppLockPromptSeen();
      if (mounted) context.go('/');
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Fingerprint setup cancelled or failed'),
          backgroundColor: AppColors.error,
        ),
      );
    }
    if (mounted) setState(() => _busy = false);
  }

  void _setupPin() {
    context.go('/setup-pin?from=prompt');
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      child: Scaffold(
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              children: [
                const Spacer(),
                Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.08),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.shield_rounded,
                    size: 72,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 32),
                const Text(
                  'Secure Your Account',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.w800,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 12),
                const Text(
                  'Add an extra layer of protection. When enabled, you\'ll need to unlock the app with your PIN or fingerprint each time you open it.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 15,
                    height: 1.5,
                    color: AppColors.textSecondary,
                  ),
                ),
                const Spacer(),
                SizedBox(
                  width: double.infinity,
                  height: 56,
                  child: ElevatedButton.icon(
                    onPressed: _busy ? null : _setupPin,
                    icon: const Icon(Icons.pin_rounded),
                    label: const Text(
                      'Set Up PIN',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
                if (_biometricAvailable) ...[
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    height: 56,
                    child: OutlinedButton.icon(
                      onPressed: _busy ? null : _enableBiometric,
                      icon: const Icon(Icons.fingerprint_rounded),
                      label: const Text(
                        'Enable Fingerprint',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.primary,
                        side: const BorderSide(color: AppColors.primary),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                TextButton(
                  onPressed: _busy ? null : _skip,
                  child: const Text(
                    'Skip for now',
                    style: TextStyle(
                      fontSize: 15,
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'You can enable this anytime in Settings',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary.withValues(alpha: 0.8),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
