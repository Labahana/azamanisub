import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../features/auth/providers/auth_provider.dart';
import '../../features/auth/screens/splash_screen.dart';
import '../../features/auth/screens/login_screen.dart';
import '../../features/auth/screens/register_screen.dart';
import '../../features/dashboard/screens/main_shell.dart';
import '../../features/dashboard/screens/dashboard_screen.dart';
import '../../features/airtime/screens/buy_airtime_screen.dart';
import '../../features/data_bundle/screens/buy_data_screen.dart';
import '../../features/cable_tv/screens/cable_tv_screen.dart';
import '../../features/electricity/screens/electricity_screen.dart';
import '../../features/exam/screens/exam_screen.dart';
import '../../features/wallet/screens/wallet_screen.dart';
import '../../features/transactions/screens/transactions_screen.dart';
import '../../features/transactions/screens/transaction_detail_screen.dart';
import '../../features/profile/screens/profile_screen.dart';
import '../../features/profile/screens/settings_screen.dart';
import '../../features/referrals/screens/referrals_screen.dart';
import '../../features/security/screens/setup_pin_screen.dart';
import '../../features/security/screens/quick_pin_screen.dart';
import '../../features/security/screens/app_lock_prompt_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  return GoRouter(
    initialLocation: '/splash',
    redirect: (context, state) {
      final authState = ref.read(authProvider);
      final isAuthenticated = authState.status == AuthStatus.authenticated;
      final location = state.matchedLocation;
      final isSplash = location == '/splash';
      final isSecurityRoute = location == '/quick-pin' ||
          location == '/setup-pin' ||
          location == '/app-lock-prompt';
      final isAuthRoute =
          location == '/login' || location == '/register';

      if (isSplash || isSecurityRoute) return null;

      if (!isAuthenticated && !isAuthRoute) return '/login';
      if (isAuthenticated && isAuthRoute) return '/';
      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (context, state) => const SplashScreen(),
      ),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(
        path: '/register',
        builder: (context, state) => const RegisterScreen(),
      ),
      ShellRoute(
        builder: (context, state, child) => MainShell(child: child),
        routes: [
          GoRoute(
            path: '/',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: DashboardScreen()),
          ),
          GoRoute(
            path: '/services',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: _ServicesTab()),
          ),
          GoRoute(
            path: '/transactions',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: TransactionsScreen()),
          ),
          GoRoute(
            path: '/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfileScreen()),
          ),
        ],
      ),
      // Service routes (pushed on top of shell)
      GoRoute(
        path: '/buy-airtime',
        builder: (context, state) => const BuyAirtimeScreen(),
      ),
      GoRoute(
        path: '/buy-data',
        builder: (context, state) => const BuyDataScreen(),
      ),
      GoRoute(
        path: '/cable-tv',
        builder: (context, state) => const CableTVScreen(),
      ),
      GoRoute(
        path: '/electricity',
        builder: (context, state) => const ElectricityScreen(),
      ),
      GoRoute(
        path: '/exam-pins',
        builder: (context, state) => const ExamScreen(),
      ),
      GoRoute(
        path: '/fund-wallet',
        builder: (context, state) => const WalletScreen(),
      ),
      GoRoute(
        path: '/transaction/:ref',
        builder: (context, state) =>
            TransactionDetailScreen(reference: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: '/settings',
        builder: (context, state) => const SettingsScreen(),
      ),
      GoRoute(
        path: '/referrals',
        builder: (context, state) => const ReferralsScreen(),
      ),
      GoRoute(
        path: '/setup-pin',
        builder: (context, state) {
          final popOnComplete = state.uri.queryParameters['pop'] == '1';
          final fromPrompt = state.uri.queryParameters['from'] == 'prompt';
          return SetupPinScreen(
            popOnComplete: popOnComplete,
            fromPrompt: fromPrompt,
          );
        },
      ),
      GoRoute(
        path: '/app-lock-prompt',
        builder: (context, state) => const AppLockPromptScreen(),
      ),
      GoRoute(
        path: '/quick-pin',
        builder: (context, state) => const QuickPinScreen(),
      ),
    ],
  );
});

// Placeholder services tab - shows a grid of available services
class _ServicesTab extends StatelessWidget {
  const _ServicesTab();
  @override
  Widget build(BuildContext context) => const DashboardScreen();
}
