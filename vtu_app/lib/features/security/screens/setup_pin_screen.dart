import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/services/biometric_service.dart';
import '../../../core/services/pin_service.dart';
import '../../../shared/widgets/pin_keypad.dart';

class SetupPinScreen extends StatefulWidget {
  final bool popOnComplete;
  final bool fromPrompt;

  const SetupPinScreen({
    super.key,
    this.popOnComplete = false,
    this.fromPrompt = false,
  });

  @override
  State<SetupPinScreen> createState() => _SetupPinScreenState();
}

class _SetupPinScreenState extends State<SetupPinScreen> {
  final _pinService = PinService();
  final _biometricService = BiometricService();
  String _pin = '';
  String _confirmPin = '';
  bool _isConfirming = false;
  bool _busy = false;
  bool _bioEnabled = false;

  void _onDigitPressed(String digit) {
    if (_isConfirming) {
      if (_confirmPin.length >= 4) return;
      setState(() => _confirmPin += digit);
      if (_confirmPin.length == 4) _verifyAndSave();
    } else {
      if (_pin.length >= 4) return;
      setState(() => _pin += digit);
      if (_pin.length == 4) {
        Future.delayed(const Duration(milliseconds: 300), () {
          if (mounted) setState(() => _isConfirming = true);
        });
      }
    }
  }

  void _onBackspace() {
    setState(() {
      if (_isConfirming && _confirmPin.isNotEmpty) {
        _confirmPin = _confirmPin.substring(0, _confirmPin.length - 1);
      } else if (!_isConfirming && _pin.isNotEmpty) {
        _pin = _pin.substring(0, _pin.length - 1);
      }
    });
  }

  Future<void> _verifyAndSave() async {
    if (_pin != _confirmPin) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('PINs do not match. Please try again.'),
            backgroundColor: AppColors.error,
          ),
        );
        setState(() {
          _pin = '';
          _confirmPin = '';
          _isConfirming = false;
        });
      }
      return;
    }

    await _pinService.setPin(_pin);
    await _pinService.markUnlocked();
    if (widget.fromPrompt) {
      await _pinService.markAppLockPromptSeen();
    }

    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('App lock PIN set successfully'),
        backgroundColor: AppColors.success,
      ),
    );
    if (widget.popOnComplete) {
      context.pop(true);
    } else {
      context.go('/');
    }
  }

  Future<void> _enableFingerprint() async {
    if (_busy) return;
    setState(() => _busy = true);
    final success = await _pinService.enableBiometricWithAuth(_biometricService);
    if (mounted) {
      if (success) {
        setState(() => _bioEnabled = true);
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Fingerprint enabled'),
            backgroundColor: AppColors.success,
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Fingerprint setup cancelled or failed'),
            backgroundColor: AppColors.error,
          ),
        );
      }
      setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final currentPin = _isConfirming ? _confirmPin : _pin;

    return PopScope(
      canPop: widget.popOnComplete,
      child: Scaffold(
        appBar: AppBar(
          leading: widget.popOnComplete
              ? IconButton(
                  icon: const Icon(Icons.arrow_back_rounded),
                  onPressed: () => context.pop(),
                )
              : null,
          title: Text(_isConfirming ? 'Confirm PIN' : 'Set App Lock PIN'),
        ),
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              children: [
                const SizedBox(height: 32),
                PinDots(filledCount: currentPin.length),
                const SizedBox(height: 16),
                Text(
                  _isConfirming
                      ? 'Re-enter your 4-digit PIN'
                      : 'Enter a 4-digit PIN',
                  style: const TextStyle(
                    fontSize: 16,
                    color: AppColors.textSecondary,
                  ),
                ),
                const Spacer(),
                PinKeypad(
                  enabled: !_busy,
                  onDigit: _onDigitPressed,
                  onBackspace: _onBackspace,
                ),
                const SizedBox(height: 24),
                TextButton.icon(
                  onPressed: _busy ? null : _enableFingerprint,
                  icon: Icon(
                    Icons.fingerprint_rounded,
                    color: _bioEnabled ? AppColors.success : AppColors.primary,
                  ),
                  label: Text(
                    _bioEnabled ? 'Fingerprint Enabled' : 'Enable Fingerprint',
                  ),
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
