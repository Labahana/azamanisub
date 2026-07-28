import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'biometric_service.dart';

/// Tracks whether the user unlocked during the current foreground session.
class AppLockSession {
  static bool isUnlocked = false;

  static void onUnlock() {
    isUnlocked = true;
  }

  static void onBackground() {
    isUnlocked = false;
  }

  static void reset() {
    isUnlocked = false;
  }
}

class PinService {
  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );
  static const _pinKey = 'quick_unlock_pin';
  static const _pinEnabledKey = 'quick_pin_enabled';
  static const _lastAppCloseKey = 'last_app_close_time';
  static const _lastUnlockKey = 'last_unlock_time';
  static const _autoLockMinutesKey = 'auto_lock_minutes';
  static const _biometricEnabledPrefKey = 'biometric_enabled';
  static const _appLockPromptSeenKey = 'app_lock_prompt_seen';

  /// Check if quick PIN is enabled
  Future<bool> isPinEnabled() async {
    final value = await _storage.read(key: _pinEnabledKey);
    if (value == 'true') return true;
    if (value == 'false') return false;
    return hasPin();
  }

  /// True when PIN or biometric app lock is enabled.
  Future<bool> isAppLockEnabled() async {
    if (await isPinEnabled()) return true;
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_biometricEnabledPrefKey) ?? false;
  }

  Future<bool> isBiometricEnabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_biometricEnabledPrefKey) ?? false;
  }

  Future<void> setBiometricEnabled(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_biometricEnabledPrefKey, enabled);
  }

  /// Prompt for biometric and persist enabled flag on success.
  Future<bool> enableBiometricWithAuth(BiometricService biometric) async {
    if (!await biometric.isBiometricAvailable()) return false;
    final success = await biometric.authenticate(
      title: 'Enable Fingerprint',
      subtitle: 'Scan your fingerprint to enable quick unlock',
    );
    if (success) await setBiometricEnabled(true);
    return success;
  }

  /// Unlock with biometric; can enable fingerprint first when [allowEnableWhenDisabled].
  Future<bool> authenticateWithBiometric(
    BiometricService biometric, {
    bool allowEnableWhenDisabled = false,
  }) async {
    if (!await biometric.isBiometricAvailable()) return false;

    final enabled = await isBiometricEnabled();
    if (!enabled && !allowEnableWhenDisabled) return false;

    final success = await biometric.authenticate(
      title: enabled ? 'Unlock Account' : 'Enable Fingerprint',
      subtitle: enabled
          ? 'Scan your fingerprint to continue'
          : 'Scan your fingerprint to enable quick unlock',
    );
    if (success && !enabled) await setBiometricEnabled(true);
    return success;
  }

  /// Check if a PIN is set
  Future<bool> hasPin() async {
    final pin = await _storage.read(key: _pinKey);
    return pin != null && pin.isNotEmpty;
  }

  /// Set quick PIN
  Future<void> setPin(String pin) async {
    await _storage.write(key: _pinKey, value: pin);
    await _storage.write(key: _pinEnabledKey, value: 'true');
  }

  /// Verify quick PIN
  Future<bool> verifyPin(String pin) async {
    final storedPin = await _storage.read(key: _pinKey);
    return storedPin == pin;
  }

  /// Change PIN
  Future<void> changePin(String oldPin, String newPin) async {
    final storedPin = await _storage.read(key: _pinKey);
    if (storedPin != oldPin) {
      throw Exception('Incorrect old PIN');
    }
    await _storage.write(key: _pinKey, value: newPin);
  }

  /// Remove PIN
  Future<void> removePin() async {
    await _storage.delete(key: _pinKey);
    await _storage.delete(key: _pinEnabledKey);
  }

  /// Disable PIN (but keep it stored)
  Future<void> disablePin() async {
    await _storage.write(key: _pinEnabledKey, value: 'false');
  }

  /// Enable PIN
  Future<void> enablePin() async {
    await _storage.write(key: _pinEnabledKey, value: 'true');
  }

  /// Save last app close time
  Future<void> saveAppCloseTime() async {
    final now = DateTime.now().millisecondsSinceEpoch.toString();
    await _storage.write(key: _lastAppCloseKey, value: now);
  }

  /// Get last app close time
  Future<DateTime?> getLastAppCloseTime() async {
    final value = await _storage.read(key: _lastAppCloseKey);
    if (value != null) {
      return DateTime.fromMillisecondsSinceEpoch(int.parse(value));
    }
    return null;
  }

  /// Record a successful unlock (PIN or biometric).
  Future<void> markUnlocked() async {
    AppLockSession.onUnlock();
    final now = DateTime.now().millisecondsSinceEpoch.toString();
    await _storage.write(key: _lastUnlockKey, value: now);
  }

  /// Get auto-lock duration in minutes (0 = lock immediately on resume).
  Future<int> getAutoLockMinutes() async {
    final value = await _storage.read(key: _autoLockMinutesKey);
    if (value != null) {
      return int.parse(value);
    }
    return 0;
  }

  /// Set auto-lock duration
  Future<void> setAutoLockMinutes(int minutes) async {
    await _storage.write(key: _autoLockMinutesKey, value: minutes.toString());
  }

  /// Whether to show the optional app-lock setup prompt after login.
  Future<bool> shouldShowAppLockPrompt() async {
    if (await isAppLockEnabled()) return false;
    return !(await hasSeenAppLockPrompt());
  }

  Future<bool> hasSeenAppLockPrompt() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_appLockPromptSeenKey) ?? false;
  }

  Future<void> markAppLockPromptSeen() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_appLockPromptSeenKey, true);
  }

  Future<void> clearAppLockPromptSeen() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_appLockPromptSeenKey);
  }

  /// Whether the app should show the lock screen.
  Future<bool> shouldLock() async {
    if (!await isAppLockEnabled()) return false;

    // Still in an unlocked foreground session (has not gone to background).
    if (AppLockSession.isUnlocked) return false;

    final autoLockMinutes = await getAutoLockMinutes();
    // 0 = lock every time the app returns from background or cold-starts.
    if (autoLockMinutes <= 0) return true;

    final lastClose = await getLastAppCloseTime();
    if (lastClose == null) return true;

    return DateTime.now().difference(lastClose).inMinutes >= autoLockMinutes;
  }

  /// Call when the app leaves the foreground.
  Future<void> onAppBackgrounded() async {
    AppLockSession.onBackground();
    await saveAppCloseTime();
  }

  /// Clear app lock credentials on logout (keeps setup-prompt preference).
  Future<void> clearAppLock() async {
    await _storage.delete(key: _pinKey);
    await _storage.delete(key: _pinEnabledKey);
    await _storage.delete(key: _lastAppCloseKey);
    await _storage.delete(key: _lastUnlockKey);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_biometricEnabledPrefKey);
    AppLockSession.reset();
  }

  /// Clear all PIN data
  Future<void> clearAll() async {
    await _storage.delete(key: _pinKey);
    await _storage.delete(key: _pinEnabledKey);
    await _storage.delete(key: _lastAppCloseKey);
    await _storage.delete(key: _lastUnlockKey);
    await _storage.delete(key: _autoLockMinutesKey);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_biometricEnabledPrefKey);
    AppLockSession.reset();
  }
}
