import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/widgets/transaction_pin_sheet.dart';
import '../../../shared/widgets/confirm_purchase_sheet.dart';
import '../../auth/providers/auth_provider.dart';

class ElectricityScreen extends ConsumerStatefulWidget {
  const ElectricityScreen({super.key});

  @override
  ConsumerState<ElectricityScreen> createState() => _ElectricityScreenState();
}

class _ElectricityScreenState extends ConsumerState<ElectricityScreen> {
  final _meterController = TextEditingController();
  final _amountController = TextEditingController();
  String _transactionPin = '';

  List<Map<String, dynamic>> _discos = [];
  Map<String, dynamic>? _selectedDisco;
  String _meterType = 'prepaid';
  String? _verifiedName;
  String? _verifiedAddress;
  bool _loadingDiscos = false;
  bool _verifying = false;

  final List<int> _quickAmounts = [1000, 2000, 5000, 10000, 20000];

  @override
  void initState() {
    super.initState();
    _fetchDiscos();
  }

  @override
  void dispose() {
    _meterController.dispose();
    _amountController.dispose();
    super.dispose();
  }

  Future<void> _fetchDiscos() async {
    setState(() => _loadingDiscos = true);
    try {
      final response = await ApiClient().dio.get(ApiConstants.discos);
      final data = response.data;
      if (data['status'] == 'success') {
        setState(
          () => _discos = List<Map<String, dynamic>>.from(
            data['data']['discos'] ?? data['data'] ?? [],
          ),
        );
      } else if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Could not load discos')),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not load electricity discos')),
        );
      }
    }
    setState(() => _loadingDiscos = false);
  }

  Future<void> _verifyMeter() async {
    if (_selectedDisco == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select a distribution company first')),
      );
      return;
    }
    if (_meterController.text.isEmpty) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Enter meter number')));
      return;
    }

    setState(() {
      _verifying = true;
      _verifiedName = null;
      _verifiedAddress = null;
    });

    try {
      final discoCode =
          _selectedDisco!['code'] ?? _selectedDisco!['name'] ?? '';
      final response = await ApiClient().dio.post(
        ApiConstants.electricityVerify,
        data: {
          'disco': discoCode,
          'meter_number': _meterController.text,
          'meter_type': _meterType,
        },
      );
      final data = response.data;
      if (!mounted) return;
      if (data['status'] == 'success') {
        setState(() {
          _verifiedName =
              data['data']?['customer_name']?.toString() ?? 'Verified';
          _verifiedAddress = data['data']?['customer_address']?.toString();
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Verification failed')),
        );
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not verify meter')),
      );
    } finally {
      if (mounted) setState(() => _verifying = false);
    }
  }

  Future<void> _handlePurchase() async {
    if (_selectedDisco == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select a distribution company')),
      );
      return;
    }
    if (_meterController.text.isEmpty) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Enter meter number')));
      return;
    }
    final amount = double.tryParse(_amountController.text) ?? 0;
    if (amount < 100) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Minimum amount is ₦100')));
      return;
    }

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;
    if (!mounted) return;

    final discoCode = _selectedDisco!['code'] ?? _selectedDisco!['name'] ?? '';

    await ConfirmPurchaseSheet.show(
      context: context,
      service: 'Electricity',
      details: {
        'Disco': _selectedDisco!['name'] ?? '',
        'Meter No.': _meterController.text,
        'Meter Type': _meterType.toUpperCase(),
        if (_verifiedName != null) 'Customer': _verifiedName!,
        'Amount': '₦${amount.toStringAsFixed(2)}',
      },
      totalAmount: amount.toStringAsFixed(2),
      onConfirm: () async {
        final response = await ApiClient().dio.post(
          ApiConstants.electricity,
          data: {
            'disco': discoCode,
            'meter_number': _meterController.text,
            'amount': amount,
            'meter_type': _meterType,
            'transaction_pin': _transactionPin,
          },
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          final token = data['data']?['token'];
          return {
            'success': true,
            'message': token != null
                ? 'Electricity token: $token'
                : (data['message'] ?? 'Payment successful!'),
            'reference': data['data']?['reference'],
          };
        }
        return {
          'success': false,
          'message': data['message'] ?? 'Payment failed',
        };
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final amount = double.tryParse(_amountController.text) ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Electricity'),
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
            // Disco
            const Text(
              'Distribution Company',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            if (_loadingDiscos)
              const Center(child: CircularProgressIndicator())
            else if (_discos.isEmpty)
              const Text(
                'No electricity discos available. Contact admin.',
                style: TextStyle(color: AppColors.textSecondary),
              )
            else
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8F9FA),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE0E0E0)),
                ),
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<int>(
                    isExpanded: true,
                    hint: const Text('Select disco'),
                    value: _selectedDisco != null
                        ? (_selectedDisco!['id'] as num).toInt()
                        : null,
                    items: _discos.map((d) {
                      final discoId = (d['id'] as num).toInt();
                      return DropdownMenuItem(
                        value: discoId,
                        child: Text(
                          d['name'] ?? '',
                          overflow: TextOverflow.ellipsis,
                        ),
                      );
                    }).toList(),
                    onChanged: (val) {
                      setState(() {
                        _selectedDisco = _discos.firstWhere(
                          (d) => (d['id'] as num).toInt() == val,
                        );
                        _verifiedName = null;
                        _verifiedAddress = null;
                      });
                    },
                  ),
                ),
              ),
            const SizedBox(height: 20),

            // Meter Type
            const Text(
              'Meter Type',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            Row(
              children: ['prepaid', 'postpaid'].map((type) {
                final selected = _meterType == type;
                return Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() {
                      _meterType = type;
                      _verifiedName = null;
                      _verifiedAddress = null;
                    }),
                    child: Container(
                      margin: EdgeInsets.only(right: type == 'prepaid' ? 8 : 0),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      decoration: BoxDecoration(
                        color: selected
                            ? AppColors.primary.withValues(alpha: 0.1)
                            : const Color(0xFFF8F9FA),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: selected
                              ? AppColors.primary
                              : const Color(0xFFE0E0E0),
                          width: selected ? 2 : 1,
                        ),
                      ),
                      child: Center(
                        child: Text(
                          type[0].toUpperCase() + type.substring(1),
                          style: TextStyle(
                            fontWeight: selected
                                ? FontWeight.w700
                                : FontWeight.w500,
                            color: selected
                                ? AppColors.primary
                                : AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 20),

            // Meter Number
            const Text(
              'Meter Number',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _meterController,
              keyboardType: TextInputType.number,
              onChanged: (_) => setState(() {
                _verifiedName = null;
                _verifiedAddress = null;
              }),
              decoration: const InputDecoration(
                hintText: 'Enter meter number',
                prefixIcon: Icon(
                  Icons.electric_meter_rounded,
                  color: AppColors.primary,
                ),
              ),
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton(
                onPressed: _verifying ? null : _verifyMeter,
                child: _verifying
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Verify Meter'),
              ),
            ),
            if (_verifiedName != null) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.success.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.check_circle,
                      color: AppColors.success,
                      size: 18,
                    ),
                    const SizedBox(width: 8),
                    Flexible(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _verifiedName!,
                            style: const TextStyle(
                              fontWeight: FontWeight.w600,
                              color: AppColors.success,
                            ),
                          ),
                          if (_verifiedAddress != null &&
                              _verifiedAddress!.isNotEmpty)
                            Text(
                              _verifiedAddress!,
                              style: TextStyle(
                                fontSize: 12,
                                color: AppColors.success.withValues(alpha: 0.8),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 20),

            // Amount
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
                hintText: '₦100 minimum',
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
                      horizontal: 14,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF8E1),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: AppColors.warning.withValues(alpha: 0.3),
                      ),
                    ),
                    child: Text(
                      '₦$a',
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        color: AppColors.warning,
                        fontSize: 13,
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 24),

            if (amount >= 100)
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8F9FA),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE8ECF4)),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Total',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    Text(
                      '₦${amount.toStringAsFixed(2)}',
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        color: AppColors.warning,
                      ),
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 32),

            SizedBox(
              width: double.infinity,
              height: 56,
              child: ElevatedButton(
                onPressed: _handlePurchase,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.warning,
                  foregroundColor: AppColors.textPrimary,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: const Text(
                  'Pay Electricity Bill',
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
