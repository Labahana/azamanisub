import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_native_contact_picker/flutter_native_contact_picker.dart';
import 'package:flutter_native_contact_picker/model/contact.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../../../core/utils/phone_utils.dart';
import '../../../shared/widgets/transaction_pin_sheet.dart';
import '../../../shared/widgets/confirm_purchase_sheet.dart';
import '../../auth/providers/auth_provider.dart';

class BuyAirtimeScreen extends ConsumerStatefulWidget {
  const BuyAirtimeScreen({super.key});

  @override
  ConsumerState<BuyAirtimeScreen> createState() => _BuyAirtimeScreenState();
}

class _BuyAirtimeScreenState extends ConsumerState<BuyAirtimeScreen> {
  final _phoneController = TextEditingController();
  final _amountController = TextEditingController();
  int? _selectedNetworkIdx;
  String _transactionPin = '';
  String? _phoneHint;
  Color _phoneHintColor = AppColors.textSecondary;
  bool _loadingDiscounts = true;

  final List<Map<String, dynamic>> _networks = [
    {
      'name': 'MTN',
      'code': 'mtn',
      'color': AppColors.mtn,
      'image': 'assets/images/networks/mtn.jpg',
      'airtime_discount': 0.0,
    },
    {
      'name': 'Glo',
      'code': 'glo',
      'color': AppColors.glo,
      'image': 'assets/images/networks/glo.jpg',
      'airtime_discount': 0.0,
    },
    {
      'name': 'Airtel',
      'code': 'airtel',
      'color': AppColors.airtel,
      'image': 'assets/images/networks/airtel.jpg',
      'airtime_discount': 0.0,
    },
    {
      'name': '9mobile',
      'code': '9mobile',
      'color': AppColors.nineMobile,
      'image': 'assets/images/networks/9mobile.jpg',
      'airtime_discount': 0.0,
    },
  ];

  final List<int> _quickAmounts = [100, 200, 500, 1000, 2000, 5000];

  @override
  void initState() {
    super.initState();
    _phoneController.addListener(_updatePhoneHint);
    _amountController.addListener(() {
      if (mounted) setState(() {});
    });
    _loadNetworkDiscounts();
  }

  Future<void> _loadNetworkDiscounts() async {
    try {
      final response = await ApiClient().dio.get(ApiConstants.networks);
      final data = response.data;
      if (data is Map && data['status'] == 'success') {
        final list = data['data']?['networks'] as List? ?? [];
        for (final item in list) {
          if (item is! Map) continue;
          final code = (item['code'] ?? '').toString().toLowerCase();
          final name = (item['name'] ?? '').toString().toLowerCase();
          final discount =
              double.tryParse(item['airtime_discount']?.toString() ?? '') ??
                  0.0;
          final idx = _networks.indexWhere(
            (n) =>
                (n['code'] as String).toLowerCase() == code ||
                (n['name'] as String).toLowerCase() == name,
          );
          if (idx >= 0) {
            _networks[idx]['airtime_discount'] = discount;
          }
        }
      }
    } catch (_) {
      // Keep zero discounts if the request fails.
    } finally {
      if (mounted) {
        setState(() => _loadingDiscounts = false);
      }
    }
  }

  double get _selectedDiscountPct {
    if (_selectedNetworkIdx == null) return 0;
    return (_networks[_selectedNetworkIdx!]['airtime_discount'] as num?)
            ?.toDouble() ??
        0;
  }

  double _discountAmount(double amount) =>
      amount * _selectedDiscountPct / 100;

  double _finalCost(double amount) => amount - _discountAmount(amount);

  String _formatMoney(double value) => '₦${value.toStringAsFixed(2)}';

  @override
  void dispose() {
    _phoneController.removeListener(_updatePhoneHint);
    _phoneController.dispose();
    _amountController.dispose();
    super.dispose();
  }

  void _updatePhoneHint() {
    final phone = _phoneController.text.trim();
    if (phone.isEmpty) {
      setState(() {
        _phoneHint = null;
        _phoneHintColor = AppColors.textSecondary;
      });
      return;
    }

    final result = PhoneUtils.validate(phone);
    setState(() {
      if (result.valid) {
        _phoneHint = 'Valid phone number ✓';
        _phoneHintColor = AppColors.success;
      } else {
        _phoneHint = result.message;
        _phoneHintColor = AppColors.error;
      }
    });
  }

  final FlutterNativeContactPicker _contactPicker = FlutterNativeContactPicker();

  Future<void> _pickContact() async {
    try {
      final Contact? contact = await _contactPicker.selectContact();
      if (contact?.phoneNumbers?.isNotEmpty ?? false) {
        String phone = contact!.phoneNumbers!.first
            .replaceAll(' ', '')
            .replaceAll('-', '')
            .replaceAll('(', '')
            .replaceAll(')', '');

        if (phone.startsWith('+234')) {
          phone = '0${phone.substring(4)}';
        } else if (phone.startsWith('234') && phone.length > 10) {
          phone = '0${phone.substring(3)}';
        }

        if (phone.length == 11 && phone.startsWith('0')) {
          setState(() => _phoneController.text = phone);
          _updatePhoneHint();
        } else {
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Please select a valid Nigerian phone number'),
              backgroundColor: AppColors.error,
            ),
          );
        }
      }
    } catch (_) {
      // User cancelled or error.
    }
  }

  Future<void> _handlePurchase() async {
    if (_selectedNetworkIdx == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Select a network')));
      return;
    }
    final phoneCheck = PhoneUtils.validate(_phoneController.text);
    if (!phoneCheck.valid) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(phoneCheck.message),
          backgroundColor: AppColors.error,
        ),
      );
      return;
    }
    final amount = double.tryParse(_amountController.text) ?? 0;
    if (amount < 50) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Minimum amount is ₦50')));
      return;
    }

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;

    if (!mounted) return;

    final network = _networks[_selectedNetworkIdx!];
    final normalizedPhone = phoneCheck.normalized ?? _phoneController.text;
    final discount = _discountAmount(amount);
    final total = _finalCost(amount);

    final details = <String, String>{
      'Network': network['name'] as String,
      'Phone': normalizedPhone,
      'Amount': _formatMoney(amount),
    };
    if (discount > 0) {
      details['Discount'] = _formatMoney(discount);
    }

    await ConfirmPurchaseSheet.show(
      context: context,
      service: 'Airtime Purchase',
      details: details,
      totalAmount: total.toStringAsFixed(2),
      onConfirm: () async {
        final response = await ApiClient().dio.post(
          ApiConstants.airtime,
          data: {
            'network': network['code'],
            'phone': normalizedPhone,
            'amount': amount,
            'transaction_pin': _transactionPin,
          },
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          return {
            'success': true,
            'message': data['message'] ?? 'Airtime purchased successfully!',
            'reference': data['data']?['reference'],
          };
        }
        return {
          'success': false,
          'message': data['message'] ?? 'Purchase failed',
        };
      },
    );

    _phoneController.clear();
    _amountController.clear();
    setState(() => _selectedNetworkIdx = null);
  }

  Widget _buildCostSummary(double amount) {
    final hasNetwork = _selectedNetworkIdx != null;
    final validAmount = amount >= 50;
    final discount = hasNetwork && validAmount ? _discountAmount(amount) : 0.0;
    final finalCost = hasNetwork && validAmount ? _finalCost(amount) : 0.0;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF8F9FA),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE8ECF4)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Discount:',
                style: TextStyle(
                  fontSize: 15,
                  color: AppColors.textSecondary,
                ),
              ),
              Text(
                validAmount && hasNetwork
                    ? _formatMoney(discount)
                    : '₦0.00',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                  color: discount > 0 ? AppColors.success : AppColors.textPrimary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'You Pay:',
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                ),
              ),
              Text(
                validAmount && hasNetwork
                    ? _formatMoney(finalCost)
                    : '₦0.00',
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
          if (_loadingDiscounts) ...[
            const SizedBox(height: 10),
            const Text(
              'Loading network discounts…',
              style: TextStyle(fontSize: 12, color: AppColors.textSecondary),
            ),
          ] else if (hasNetwork && _selectedDiscountPct > 0) ...[
            const SizedBox(height: 10),
            Text(
              '${_networks[_selectedNetworkIdx!]['name']} airtime discount: '
              '${_selectedDiscountPct % 1 == 0 ? _selectedDiscountPct.toInt() : _selectedDiscountPct.toStringAsFixed(1)}%',
              style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final amount = double.tryParse(_amountController.text) ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Buy Airtime'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Top up any mobile phone instantly.',
              style: TextStyle(
                fontSize: 14,
                color: AppColors.textSecondary.withValues(alpha: 0.95),
              ),
            ),
            const SizedBox(height: 20),
            const Text(
              'Select Network',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 12),
            Row(
              children: List.generate(4, (i) {
                final net = _networks[i];
                final selected = _selectedNetworkIdx == i;
                return Expanded(
                  child: GestureDetector(
                    onTap: () {
                      setState(() => _selectedNetworkIdx = i);
                      _updatePhoneHint();
                    },
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      margin: EdgeInsets.only(right: i < 3 ? 10 : 0),
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      decoration: BoxDecoration(
                        color: selected
                            ? (net['color'] as Color).withValues(alpha: 0.15)
                            : Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: selected
                              ? net['color'] as Color
                              : const Color(0xFFE0E0E0),
                          width: selected ? 2 : 1,
                        ),
                      ),
                      child: Column(
                        children: [
                          Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              image: DecorationImage(
                                image: AssetImage(net['image'] as String),
                                fit: BoxFit.cover,
                              ),
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            net['name'] as String,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: selected
                                  ? FontWeight.w700
                                  : FontWeight.w500,
                              color: selected
                                  ? net['color'] as Color
                                  : AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }),
            ),
            const SizedBox(height: 24),

            const Text(
              'Phone Number',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _phoneController,
              keyboardType: TextInputType.phone,
              maxLength: 11,
              decoration: InputDecoration(
                hintText: '08012345678',
                prefixIcon: const Icon(
                  Icons.phone_android_rounded,
                  color: AppColors.primary,
                ),
                counterText: '',
                suffixIcon: IconButton(
                  icon: const Icon(Icons.contacts_rounded, color: AppColors.primary),
                  onPressed: _pickContact,
                  tooltip: 'Pick from contacts',
                ),
              ),
            ),
            if (_phoneHint != null) ...[
              const SizedBox(height: 6),
              Text(
                _phoneHint!,
                style: TextStyle(fontSize: 13, color: _phoneHintColor),
              ),
            ],
            const SizedBox(height: 24),

            const Text(
              'Amount (₦)',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _amountController,
              keyboardType: TextInputType.number,
              onChanged: (_) => setState(() {}),
              decoration: const InputDecoration(
                hintText: '₦50 - ₦50,000',
                prefixIcon: Icon(
                  Icons.attach_money_rounded,
                  color: AppColors.primary,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: _quickAmounts.map((a) {
                return GestureDetector(
                  onTap: () {
                    _amountController.text = a.toString();
                    setState(() {});
                  },
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0F4FF),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: AppColors.primary.withValues(alpha: 0.2),
                      ),
                    ),
                    child: Text(
                      '₦$a',
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        color: AppColors.primary,
                        fontSize: 13,
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 24),
            _buildCostSummary(amount),
            const SizedBox(height: 32),

            SizedBox(
              width: double.infinity,
              height: 56,
              child: ElevatedButton(
                onPressed: _handlePurchase,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: const Text(
                  'Purchase Airtime',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
