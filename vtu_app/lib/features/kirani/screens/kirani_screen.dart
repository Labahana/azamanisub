import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../../../core/utils/internet_service_utils.dart';
import '../../../core/utils/purchase_messages.dart';
import '../../../shared/widgets/transaction_pin_sheet.dart';
import '../../../shared/widgets/confirm_purchase_sheet.dart';
import '../../../shared/widgets/internet_purchase_field.dart';
import '../../auth/providers/auth_provider.dart';

class KiraniScreen extends ConsumerStatefulWidget {
  const KiraniScreen({super.key});

  @override
  ConsumerState<KiraniScreen> createState() => _KiraniScreenState();
}

class _KiraniScreenState extends ConsumerState<KiraniScreen> {
  final _phoneController = TextEditingController();
  String _transactionPin = '';

  List<Map<String, dynamic>> _plans = [];
  Map<String, dynamic>? _selectedPlan;
  bool _loadingPlans = false;

  @override
  void initState() {
    super.initState();
    _fetchPlans();
  }

  @override
  void dispose() {
    _phoneController.dispose();
    super.dispose();
  }

  Future<void> _fetchPlans() async {
    setState(() => _loadingPlans = true);
    try {
      final response = await ApiClient().dio.get(ApiConstants.kiraniPlans);
      final data = response.data;
      if (data['status'] == 'success') {
        setState(
          () => _plans = List<Map<String, dynamic>>.from(
            data['data']['plans'] ?? data['data'] ?? [],
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not load Kirani plans')),
        );
      }
    }
    if (mounted) setState(() => _loadingPlans = false);
  }

  Future<void> _handlePurchase() async {
    if (_selectedPlan == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select a plan.')),
      );
      return;
    }

    final phoneError = InternetServiceUtils.kiraniNumberError(_phoneController.text);
    if (phoneError != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(phoneError), backgroundColor: AppColors.error),
      );
      return;
    }

    final phoneNumber = InternetServiceUtils.kiraniProviderNumber(_phoneController.text);

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;
    if (!mounted) return;

    final plan = _selectedPlan!;
    final planName = (plan['name'] ?? '').toString();
    final dataAmount = (plan['data_amount'] ?? '').toString();
    final amount = double.tryParse(plan['price'].toString()) ?? 0;
    final planId = InternetServiceUtils.parsePlanId(plan['id']);

    await ConfirmPurchaseSheet.show(
      context: context,
      service: 'Kirani Internet',
      showReferenceOnSuccess: false,
      details: {
        'Plan': '$planName${dataAmount.isNotEmpty ? ' ($dataAmount)' : ''}',
        'Phone Number': phoneNumber,
        'Amount': '₦${amount.toStringAsFixed(2)}',
      },
      totalAmount: amount.toStringAsFixed(2),
      onConfirm: () async {
        final response = await ApiClient().dio.post(
          ApiConstants.kirani,
          data: {
            'plan_id': planId,
            'account_number': phoneNumber,
            'transaction_pin': _transactionPin,
          },
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          return {
            'success': true,
            'title': 'Transaction Successful!',
            'message': data['message']?.toString() ?? 'Kirani purchase successful',
            'subtitle': PurchaseMessages.kiraniSuccessSubtitle,
            'bodyMessage': PurchaseMessages.dataSuccess(
              dataSize: dataAmount,
              planName: planName,
              phone: phoneNumber,
            ),
          };
        }
        return {
          'success': false,
          'message': data['message'] ?? 'Subscription failed',
        };
      },
    );

    if (!mounted) return;
    _phoneController.clear();
    setState(() => _selectedPlan = null);
  }

  Widget _buildPlanField(int? selectedId) {
    if (_loadingPlans) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_plans.isEmpty) {
      return Text(
        'No Kirani plans available right now.',
        style: TextStyle(color: AppColors.textSecondary),
      );
    }
    return InternetPurchasePurpleDropdown<int>(
      value: selectedId,
      hint: 'Select Plan',
      items: _plans.map((p) {
        final id = InternetServiceUtils.parsePlanId(p['id'])!;
        return DropdownMenuItem(
          value: id,
          child: Text(
            '${p['name']} - ₦${p['price']}',
            overflow: TextOverflow.ellipsis,
          ),
        );
      }).toList(),
      onChanged: (val) {
        if (val == null) return;
        setState(
          () => _selectedPlan = _plans.firstWhere(
            (p) => InternetServiceUtils.parsePlanId(p['id']) == val,
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final selectedId = InternetServiceUtils.parsePlanId(_selectedPlan?['id']);
    final canProceed = !_loadingPlans && _plans.isNotEmpty;

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: internetPurchaseAppBar(title: 'Kirani', context: context),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 32),
        child: Column(
          children: [
            InternetPurchaseBrandIcon(
              gradientColors: const [Color(0xFF22D3EE), Color(0xFF0891B2)],
              shadowColor: const Color(0xFF22D3EE),
              child: const Icon(
                Icons.cell_tower_rounded,
                color: Colors.white,
                size: 40,
              ),
            ),
            const SizedBox(height: 28),
            InternetPurchaseField(
              label: 'Phone Number',
              child: TextFormField(
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                maxLength: 11,
                decoration: internetPurchaseInputDecoration(
                  hintText: 'Enter Phone Number',
                ).copyWith(counterText: ''),
              ),
            ),
            const SizedBox(height: 18),
            InternetPurchaseField(
              label: 'Plan',
              child: _buildPlanField(selectedId),
            ),
            const SizedBox(height: 32),
            InternetPurchaseProceedButton(
              onPressed: canProceed ? _handlePurchase : null,
            ),
          ],
        ),
      ),
    );
  }
}
