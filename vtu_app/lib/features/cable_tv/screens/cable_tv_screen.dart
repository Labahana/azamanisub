import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/widgets/transaction_pin_sheet.dart';
import '../../../shared/widgets/confirm_purchase_sheet.dart';
import '../../auth/providers/auth_provider.dart';

class CableTVScreen extends ConsumerStatefulWidget {
  const CableTVScreen({super.key});

  @override
  ConsumerState<CableTVScreen> createState() => _CableTVScreenState();
}

class _CableTVScreenState extends ConsumerState<CableTVScreen> {
  final _smartcardController = TextEditingController();
  String _transactionPin = '';

  List<Map<String, dynamic>> _plans = [];
  List<Map<String, dynamic>> _providers = [];
  Map<String, dynamic>? _selectedPlan;
  String? _selectedProvider;
  String? _verifiedName;
  bool _loadingPlans = false;
  bool _loadingProviders = false;
  bool _verifying = false;

  @override
  void initState() {
    super.initState();
    _fetchProviders();
  }

  @override
  void dispose() {
    _smartcardController.dispose();
    super.dispose();
  }

  Future<void> _fetchProviders() async {
    setState(() => _loadingProviders = true);
    try {
      final response = await ApiClient().dio.get(ApiConstants.cableProviders);
      final data = response.data;
      if (data['status'] == 'success') {
        setState(
          () => _providers = List<Map<String, dynamic>>.from(
            data['data']['providers'] ?? [],
          ),
        );
      } else if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Could not load providers')),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not load cable providers')),
        );
      }
    }
    setState(() => _loadingProviders = false);
  }

  Future<void> _fetchPlans(String provider) async {
    setState(() {
      _loadingPlans = true;
      _plans = [];
      _selectedPlan = null;
    });
    try {
      final response = await ApiClient().dio.get(
        ApiConstants.cablePlans,
        queryParameters: {'provider': provider},
      );
      final data = response.data;
      if (data['status'] == 'success') {
        setState(
          () => _plans = List<Map<String, dynamic>>.from(
            data['data']['plans'] ?? [],
          ),
        );
        if (_plans.isEmpty && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('No plans found for this provider. Ask admin to add plans.'),
            ),
          );
        }
      } else if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Could not load plans')),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not load cable plans')),
        );
      }
    }
    setState(() => _loadingPlans = false);
  }

  Future<void> _verifySmartcard() async {
    if (_selectedProvider == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select a cable provider first')),
      );
      return;
    }
    if (_smartcardController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Enter smartcard/IUC number')),
      );
      return;
    }

    setState(() {
      _verifying = true;
      _verifiedName = null;
    });

    try {
      final response = await ApiClient().dio.post(
        ApiConstants.cableVerify,
        data: {
          'provider': _selectedProvider,
          'smartcard_number': _smartcardController.text,
        },
      );
      final data = response.data;
      if (!mounted) return;
      if (data['status'] == 'success') {
        setState(
          () => _verifiedName =
              data['data']?['customer_name']?.toString() ?? 'Verified',
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Verification failed')),
        );
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not verify smartcard')),
      );
    } finally {
      if (mounted) setState(() => _verifying = false);
    }
  }

  Future<void> _handlePurchase() async {
    if (_selectedProvider == null || _selectedPlan == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Select provider and plan')));
      return;
    }
    if (_smartcardController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Enter smartcard/IUC number')),
      );
      return;
    }

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;
    if (!mounted) return;

    final plan = _selectedPlan!;
    final price = plan['price'].toString();

    await ConfirmPurchaseSheet.show(
      context: context,
      service: 'Cable TV',
      details: {
        'Provider': _selectedProvider!.toUpperCase(),
        'Plan': plan['name'] ?? '',
        'Smartcard': _smartcardController.text,
        if (_verifiedName != null) 'Customer': _verifiedName!,
        'Price': '₦$price',
      },
      totalAmount: price,
      onConfirm: () async {
        final response = await ApiClient().dio.post(
          ApiConstants.cable,
          data: {
            'provider': _selectedProvider,
            'smartcard_number': _smartcardController.text,
            'plan_id': plan['id'],
            'transaction_pin': _transactionPin,
          },
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          return {
            'success': true,
            'message': data['message'],
            'reference': data['data']?['reference'],
          };
        }
        return {
          'success': false,
          'message': data['message'] ?? 'Purchase failed',
        };
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Cable TV'),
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
            const Text(
              'Select Provider',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            if (_loadingProviders)
              const Center(child: CircularProgressIndicator())
            else if (_providers.isEmpty)
              const Text(
                'No cable providers available. Contact admin.',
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
                  child: DropdownButton<String>(
                    isExpanded: true,
                    hint: const Text('Choose cable provider'),
                    value: _selectedProvider,
                    items: _providers
                        .map(
                          (p) => DropdownMenuItem(
                            value: p['code']?.toString() ?? p['name']?.toString(),
                            child: Text(
                              (p['name'] ?? '').toString().toUpperCase(),
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: (val) {
                      setState(() {
                        _selectedProvider = val;
                        _verifiedName = null;
                      });
                      if (val != null) _fetchPlans(val);
                    },
                  ),
                ),
              ),
            const SizedBox(height: 20),

            // Smartcard
            const Text(
              'Smartcard/IUC Number',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _smartcardController,
              keyboardType: TextInputType.number,
              onChanged: (_) => setState(() => _verifiedName = null),
              decoration: const InputDecoration(
                hintText: 'Enter smartcard number',
                prefixIcon: Icon(
                  Icons.credit_card_rounded,
                  color: AppColors.primary,
                ),
              ),
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton(
                onPressed: _verifying ? null : _verifySmartcard,
                child: _verifying
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Verify Smartcard'),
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
                    Text(
                      _verifiedName!,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        color: AppColors.success,
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 20),

            // Plan
            if (_loadingPlans)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(20),
                  child: CircularProgressIndicator(),
                ),
              )
            else if (_plans.isNotEmpty) ...[
              const Text(
                'Select Plan',
                style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
              ),
              const SizedBox(height: 8),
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
                    hint: const Text('Select cable plan'),
                    value: _selectedPlan != null
                        ? (_selectedPlan!['id'] as num).toInt()
                        : null,
                    items: _plans.map((p) {
                      final planId = (p['id'] as num).toInt();
                      return DropdownMenuItem(
                        value: planId,
                        child: Text(
                          '${p['name']} - ₦${p['price']}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      );
                    }).toList(),
                    onChanged: (val) {
                      setState(
                        () => _selectedPlan = _plans.firstWhere(
                          (p) => (p['id'] as num).toInt() == val,
                        ),
                      );
                    },
                  ),
                ),
              ),
            ],
            const SizedBox(height: 24),

            // Summary
            if (_selectedPlan != null)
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
                      '₦${_selectedPlan!['price']}',
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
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
                  backgroundColor: const Color(0xFF9C27B0),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: const Text(
                  'Subscribe Now',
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
