import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:vtu_app/main.dart';

void main() {
  testWidgets('App launches and shows splash branding', (tester) async {
    await tester.pumpWidget(const ProviderScope(child: VtuApp()));
    await tester.pump();

    expect(find.text('azamanisub'), findsOneWidget);

    // Allow splash timer to complete so the test can dispose cleanly.
    await tester.pump(const Duration(seconds: 3));
  });
}
