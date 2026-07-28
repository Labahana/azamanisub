import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:local_auth/local_auth.dart';

class BiometricService {
  final LocalAuthentication _localAuth = LocalAuthentication();

  Future<bool> isBiometricAvailable() async {
    try {
      final isDeviceSupported = await _localAuth.isDeviceSupported();
      final canCheckBiometrics = await _localAuth.canCheckBiometrics;
      return isDeviceSupported && canCheckBiometrics;
    } on PlatformException catch (e) {
      debugPrint('Biometric availability error: ${e.code} - ${e.message}');
      return false;
    }
  }

  Future<bool> authenticate({
    String title = 'Authenticate',
    String subtitle = '',
  }) async {
    try {
      if (!await isBiometricAvailable()) {
        debugPrint('Biometric not available for authentication');
        return false;
      }

      return await _localAuth.authenticate(
        localizedReason: subtitle.isNotEmpty
            ? subtitle
            : 'Authenticate to access your account',
        options: const AuthenticationOptions(
          stickyAuth: true,
          biometricOnly: true,
          useErrorDialogs: true,
          sensitiveTransaction: true,
        ),
      );
    } on PlatformException catch (e) {
      debugPrint('Biometric auth error: ${e.code} - ${e.message}');
      return false;
    } catch (e) {
      debugPrint('Unexpected biometric error: $e');
      return false;
    }
  }
}
