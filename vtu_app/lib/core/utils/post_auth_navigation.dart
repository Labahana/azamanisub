import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../services/pin_service.dart';

/// Routes the user after login/register: setup prompt, app unlock, or dashboard.
Future<void> navigateAfterAuth(BuildContext context) async {
  final pinService = PinService();

  if (await pinService.shouldShowAppLockPrompt()) {
    if (context.mounted) context.go('/app-lock-prompt');
    return;
  }

  if (await pinService.isAppLockEnabled()) {
    if (context.mounted) context.go('/quick-pin');
    return;
  }

  if (context.mounted) context.go('/');
}
