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

enum _SmilePurchaseType { bundle, airtime }

enum _SmileAccountType { phoneNumber, accountNumber }

class SmileScreen extends ConsumerStatefulWidget {
  const SmileScreen({super.key});

  @override
  ConsumerState<SmileScreen> createState() => _SmileScreenState();
}

class _SmileScreenState extends ConsumerState<SmileScreen> {
  final _phoneController = TextEditingController();
  final _airtimeAmountController = TextEditingController();
  String _transactionPin = '';

  _SmilePurchaseType _purchaseType = _SmilePurchaseType.bundle;
  _SmileAccountType _accountType = _SmileAccountType.phoneNumber;

  List<Map<String, dynamic>> _plans = [];
  Map<String, dynamic>? _selectedPlan;
  bool _loadingPlans = false;

  @override
  void initState() {
    super.initState();
    _fetchPlans();
    _airtimeAmountController.addListener(() {
      if (_purchaseType == _SmilePurchaseType.airtime) setState(() {});
    });
  }

  @override
  void dispose() {
    _phoneController.dispose();
    _airtimeAmountController.dispose();
    super.dispose();
  }

  String get _phoneFieldLabel =>
      _accountType == _SmileAccountType.phoneNumber ? 'Phone Number' : 'Account Number';

  String get _phoneFieldHint => _accountType == _SmileAccountType.phoneNumber
      ? 'Enter Phone Number'
      : 'Enter Account Number';

  double get _displayAmount {
    if (_purchaseType == _SmilePurchaseType.airtime) {
      return double.tryParse(_airtimeAmountController.text.trim()) ?? 0;
    }
    return double.tryParse((_selectedPlan?['price'] ?? 0).toString()) ?? 0;
  }

  Future<void> _fetchPlans() async {
    setState(() => _loadingPlans = true);
    try {
      final response = await ApiClient().dio.get(ApiConstants.smilePlans);
      final data = response.data;
      if (data['status'] == 'success') {
        setState(
          () => _plans = List<Map<String, dynamic>>.from(
            data['data']['plans'] ?? data['data'] ?? [],
          ),
        );
      } else if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(data['message']?.toString() ?? 'Could not load plans'),
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not load Smile plans')),
        );
      }
    }
    if (mounted) setState(() => _loadingPlans = false);
  }

  void _onProductTypeChanged(_SmilePurchaseType type) {
    setState(() {
      _purchaseType = type;
      if (type == _SmilePurchaseType.bundle) {
        _selectedPlan = null;
      } else {
        _airtimeAmountController.clear();
      }
    });
  }

  Future<void> _handlePurchase() async {
    if (_purchaseType == _SmilePurchaseType.bundle && _selectedPlan == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select a plan.')),
      );
      return;
    }

    if (_purchaseType == _SmilePurchaseType.airtime) {
      final airtimeAmount = double.tryParse(_airtimeAmountController.text.trim());
      if (airtimeAmount == null ||
          airtimeAmount < InternetServiceUtils.smileMinAirtime ||
          airtimeAmount > InternetServiceUtils.smileMaxAirtime) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              'Airtime amount must be between ₦${InternetServiceUtils.smileMinAirtime} and ₦${InternetServiceUtils.smileMaxAirtime}.',
            ),
            backgroundColor: AppColors.error,
          ),
        );
        return;
      }
    }

    final phoneError = InternetServiceUtils.smileLocalError(_phoneController.text);
    if (phoneError != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(phoneError), backgroundColor: AppColors.error),
      );
      return;
    }

    final accountNumber = InternetServiceUtils.smileLocalNumber(_phoneController.text);

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;
    if (!mounted) return;

    final isAirtime = _purchaseType == _SmilePurchaseType.airtime;
    final plan = _selectedPlan;
    final planName = isAirtime ? 'Smile Airtime' : (plan?['name'] ?? '').toString();
    final dataAmount = isAirtime
        ? '₦${_displayAmount.toStringAsFixed(0)}'
        : (plan?['data_amount'] ?? '').toString();
    final amount = _displayAmount;

    await ConfirmPurchaseSheet.show(
      context: context,
      service: isAirtime ? 'Smile Airtime' : 'Smile Bundle',
      showReferenceOnSuccess: false,
      details: {
        'Account Type': _accountType == _SmileAccountType.phoneNumber
            ? 'Phone Number'
            : 'Account Number',
        'Product Type': isAirtime ? 'Airtime' : 'Bundle',
        if (!isAirtime)
          'Plan': '$planName${dataAmount.isNotEmpty ? ' ($dataAmount)' : ''}',
        if (isAirtime) 'Airtime': '₦${amount.toStringAsFixed(0)}',
        _phoneFieldLabel: accountNumber,
        'Amount': '₦${amount.toStringAsFixed(2)}',
      },
      totalAmount: amount.toStringAsFixed(2),
      onConfirm: () async {
        final Map<String, dynamic> payload = {
          'account_number': accountNumber,
          'account_type': _accountType == _SmileAccountType.phoneNumber
              ? 'phone_number'
              : 'account_number',
          'transaction_pin': _transactionPin,
        };

        if (isAirtime) {
          payload['purchase_type'] = 'airtime';
          payload['amount'] = amount.toStringAsFixed(0);
        } else {
          payload['plan_id'] = InternetServiceUtils.parsePlanId(plan!['id']);
        }

        final response = await ApiClient().dio.post(
          ApiConstants.smile,
          data: payload,
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          return {
            'success': true,
            'title': 'Transaction Successful!',
            'message': data['message']?.toString() ??
                (isAirtime ? 'Smile airtime purchase successful' : 'Smile purchase successful'),
            'subtitle': isAirtime
                ? PurchaseMessages.smileAirtimeSuccessSubtitle
                : PurchaseMessages.smileBundleSuccessSubtitle,
            'bodyMessage': isAirtime
                ? PurchaseMessages.smileAirtimeSuccess(
                    amount: amount,
                    accountNumber: accountNumber,
                  )
                : PurchaseMessages.dataSuccess(
                    dataSize: dataAmount,
                    planName: planName,
                    phone: accountNumber,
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
    _airtimeAmountController.clear();
    setState(() {
      _selectedPlan = null;
      _purchaseType = _SmilePurchaseType.bundle;
      _accountType = _SmileAccountType.phoneNumber;
    });
  }

  @override
  Widget build(BuildContext context) {
    final isBundle = _purchaseType == _SmilePurchaseType.bundle;
    final selectedId = InternetServiceUtils.parsePlanId(_selectedPlan?['id']);
    final canProceed = isBundle ? _plans.isNotEmpty : true;

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: internetPurchaseAppBar(title: 'Smile', context: context),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 32),
        child: Column(
          children: [
            InternetPurchaseBrandIcon(
              gradientColors: const [Color(0xFF22C55E), Color(0xFF16A34A)],
              shadowColor: const Color(0xFF22C55E),
              child: const Icon(
                Icons.sentiment_very_satisfied_rounded,
                color: Colors.white,
                size: 40,
              ),
            ),
            const SizedBox(height: 28),
            InternetPurchaseField(
              label: 'Account Type',
              child: InternetPurchasePurpleDropdown<_SmileAccountType>(
                value: _accountType,
                items: const [
                  DropdownMenuItem(
                    value: _SmileAccountType.phoneNumber,
                    child: Text('Phone Number'),
                  ),
                  DropdownMenuItem(
                    value: _SmileAccountType.accountNumber,
                    child: Text('Account Number'),
                  ),
                ],
                onChanged: (v) {
                  if (v == null) return;
                  setState(() => _accountType = v);
                },
              ),
            ),
            const SizedBox(height: 18),
            InternetPurchaseField(
              label: 'Product Type',
              child: InternetPurchasePurpleDropdown<_SmilePurchaseType>(
                value: _purchaseType,
                items: const [
                  DropdownMenuItem(
                    value: _SmilePurchaseType.bundle,
                    child: Text('Bundle'),
                  ),
                  DropdownMenuItem(
                    value: _SmilePurchaseType.airtime,
                    child: Text('Airtime'),
                  ),
                ],
                onChanged: (v) {
                  if (v == null) return;
                  _onProductTypeChanged(v);
                },
              ),
            ),
            const SizedBox(height: 18),
            InternetPurchaseField(
              label: _phoneFieldLabel,
              child: TextFormField(
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                maxLength: 11,
                decoration: internetPurchaseInputDecoration(
                  hintText: _phoneFieldHint,
                ).copyWith(counterText: ''),
              ),
            ),
            const SizedBox(height: 18),
            if (isBundle) ...[
              InternetPurchaseField(
                label: 'Plan',
                child: _loadingPlans
                    ? const Center(child: CircularProgressIndicator())
                    : _plans.isEmpty
                        ? Text(
                            'No Smile plans available right now.',
                            style: TextStyle(color: AppColors.textSecondary),
                          )
                        : InternetPurchasePurpleDropdown<int>(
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
                                  (p) =>
                                      InternetServiceUtils.parsePlanId(p['id']) == val,
                                ),
                              );
                            },
                          ),
              ),
            ] else ...[
              InternetPurchaseField(
                label: 'Amount (₦)',
                child: TextFormField(
                  controller: _airtimeAmountController,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: internetPurchaseInputDecoration(
                    hintText: 'Enter amount',
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(
                  'Min ₦${InternetServiceUtils.smileMinAirtime}, max ₦${InternetServiceUtils.smileMaxAirtime}',
                  style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
                ),
              ),
            ],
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
