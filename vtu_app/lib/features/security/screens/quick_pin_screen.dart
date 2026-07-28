import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/services/biometric_service.dart';
import '../../../core/services/pin_service.dart';
import '../../../shared/widgets/pin_keypad.dart';

class QuickPinScreen extends StatefulWidget {
  const QuickPinScreen({super.key});

  @override
  State<QuickPinScreen> createState() => _QuickPinScreenState();
}

class _QuickPinScreenState extends State<QuickPinScreen> {
  final _pinService = PinService();
  final _biometricService = BiometricService();
  String _pin = '';
  bool _isLoading = false;
  bool _biometricEnabled = false;
  bool _biometricAvailable = false;
  bool _autoBiometricTriggered = false;
  bool _pinUnlockAvailable = false;

  @override
  void initState() {
    super.initState();
    _loadSecurityState();
  }

  Future<void> _loadSecurityState() async {
    final available = await _biometricService.isBiometricAvailable();
    final enabled = await _pinService.isBiometricEnabled();
    final pinEnabled = await _pinService.isPinEnabled();
    if (!mounted) return;

    setState(() {
      _biometricAvailable = available;
      _biometricEnabled = enabled;
      _pinUnlockAvailable = pinEnabled;
    });

    if (enabled && available && !_autoBiometricTriggered) {
      _autoBiometricTriggered = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) _tryBiometricUnlock(silentOnCancel: true);
      });
    }
  }

  Future<void> _tryBiometricUnlock({bool silentOnCancel = false}) async {
    if (_isLoading || !_biometricAvailable) return;

    if (!_biometricEnabled) {
      if (!silentOnCancel && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Fingerprint is not enabled. Enable it in Settings.'),
            backgroundColor: AppColors.error,
          ),
        );
      }
      return;
    }

    setState(() => _isLoading = true);
    final success = await _pinService.authenticateWithBiometric(
      _biometricService,
      allowEnableWhenDisabled: false,
    );

    if (success && mounted) {
      await _pinService.markUnlocked();
      await _routeAfterUnlock();
    }

    if (mounted) setState(() => _isLoading = false);
  }

  Future<void> _authenticateWithBiometric() async {
    if (!_biometricAvailable) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Fingerprint is not available on this device'),
            backgroundColor: AppColors.error,
          ),
        );
      }
      return;
    }

    if (_biometricEnabled) {
      await _tryBiometricUnlock();
      return;
    }

    setState(() => _isLoading = true);
    final success = await _pinService.authenticateWithBiometric(
      _biometricService,
      allowEnableWhenDisabled: true,
    );

    if (success && mounted) {
      setState(() => _biometricEnabled = true);
      await _pinService.markUnlocked();
      await _routeAfterUnlock();
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Fingerprint setup cancelled or failed'),
          backgroundColor: AppColors.error,
        ),
      );
    }

    if (mounted) setState(() => _isLoading = false);
  }

  void _onDigitPressed(String digit) {
    if (_pin.length >= 4 || _isLoading) return;
    setState(() => _pin += digit);
    if (_pin.length == 4) _verifyPin();
  }

  void _onBackspace() {
    setState(() {
      if (_pin.isNotEmpty) {
        _pin = _pin.substring(0, _pin.length - 1);
      }
    });
  }

  Future<void> _verifyPin() async {
    setState(() => _isLoading = true);
    final isValid = await _pinService.verifyPin(_pin);

    if (isValid) {
      await _pinService.markUnlocked();
      await _routeAfterUnlock();
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Incorrect PIN. Please try again.'),
          backgroundColor: AppColors.error,
        ),
      );
      setState(() => _pin = '');
    }

    if (mounted) setState(() => _isLoading = false);
  }

  Future<void> _routeAfterUnlock() async {
    if (!mounted) return;
    context.go('/');
  }

  @override
  Widget build(BuildContext context) {
    final fingerprintReady = _biometricEnabled && _biometricAvailable;

    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const SizedBox(height: 48),
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.lock_rounded,
                  size: 64,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(height: 24),
              const Text(
                'Unlock App',
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  color: AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 20),
              if (_biometricAvailable)
                TextButton.icon(
                  onPressed: _isLoading ? null : _authenticateWithBiometric,
                  icon: Icon(
                    Icons.fingerprint_rounded,
                    size: 22,
                    color: fingerprintReady
                        ? AppColors.primary
                        : AppColors.textSecondary,
                  ),
                  label: Text(
                    _biometricEnabled
                        ? 'Use Fingerprint'
                        : 'Enable Fingerprint',
                    style: TextStyle(
                      fontWeight: fingerprintReady
                          ? FontWeight.w700
                          : FontWeight.w600,
                    ),
                  ),
                  style: TextButton.styleFrom(
                    foregroundColor: fingerprintReady
                        ? AppColors.primary
                        : AppColors.textSecondary,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 20,
                      vertical: 12,
                    ),
                  ),
                ),
              if (_pinUnlockAvailable) ...[
                const SizedBox(height: 28),
                PinDots(filledCount: _pin.length, animated: true),
              ] else if (_biometricEnabled) ...[
                const SizedBox(height: 28),
                Text(
                  _isLoading
                      ? 'Waiting for fingerprint...'
                      : 'Use your fingerprint to unlock',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 14,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
              const Spacer(),
              if (_pinUnlockAvailable)
                PinKeypad(
                  enabled: !_isLoading,
                  emptyCellWidth: 96,
                  onDigit: _onDigitPressed,
                  onBackspace: _onBackspace,
                ),
              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
    );
  }
}
