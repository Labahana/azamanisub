import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'core/auth/session_expired_handler.dart';
import 'core/constants/app_constants.dart';
import 'core/constants/app_theme.dart';
import 'core/router/app_router.dart';
import 'features/auth/providers/auth_provider.dart';
import 'core/services/pin_service.dart';
import 'core/storage/secure_storage.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
    ),
  );
  runApp(const ProviderScope(child: VtuApp()));
}

class VtuApp extends ConsumerWidget {
  const VtuApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);
    return MaterialApp.router(
      title: AppConstants.appName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      routerConfig: router,
      builder: (context, child) {
        return _SessionExpiredBridge(
          child: _AppLifecycleHandler(child: child ?? const SizedBox.shrink()),
        );
      },
    );
  }
}

class _SessionExpiredBridge extends ConsumerStatefulWidget {
  final Widget child;
  const _SessionExpiredBridge({required this.child});

  @override
  ConsumerState<_SessionExpiredBridge> createState() =>
      _SessionExpiredBridgeState();
}

class _SessionExpiredBridgeState extends ConsumerState<_SessionExpiredBridge> {
  @override
  void initState() {
    super.initState();
    SessionExpiredHandler.register(_handleSessionExpired);
  }

  @override
  void dispose() {
    SessionExpiredHandler.register(null);
    super.dispose();
  }

  void _handleSessionExpired() {
    if (!mounted) return;
    ref.read(authProvider.notifier).onSessionExpired();
    ref.read(routerProvider).go('/login');
  }

  @override
  Widget build(BuildContext context) => widget.child;
}

class _AppLifecycleHandler extends StatefulWidget {
  final Widget child;
  const _AppLifecycleHandler({required this.child});

  @override
  State<_AppLifecycleHandler> createState() => _AppLifecycleHandlerState();
}

class _AppLifecycleHandlerState extends State<_AppLifecycleHandler>
    with WidgetsBindingObserver {
  final _pinService = PinService();
  bool _isCheckingLock = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.hidden ||
        state == AppLifecycleState.detached) {
      _pinService.onAppBackgrounded();
    } else if (state == AppLifecycleState.resumed) {
      _checkAndLock();
    }
  }

  Future<void> _checkAndLock() async {
    if (_isCheckingLock || !mounted) return;

    final token = await SecureStorage.getAccessToken();
    if (token == null) return;

    final appLockEnabled = await _pinService.isAppLockEnabled();
    if (!appLockEnabled) return;

    final shouldLock = await _pinService.shouldLock();
    if (!shouldLock || !mounted) return;

    final router = GoRouter.of(context);
    final location = router.state.matchedLocation;
    if (location == '/quick-pin' ||
        location == '/setup-pin' ||
        location == '/app-lock-prompt' ||
        location == '/splash' ||
        location == '/login' ||
        location == '/register') {
      return;
    }

    _isCheckingLock = true;
    try {
      router.go('/quick-pin');
    } finally {
      _isCheckingLock = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return widget.child;
  }
}
