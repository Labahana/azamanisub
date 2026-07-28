import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_native_contact_picker/flutter_native_contact_picker.dart';
import 'package:flutter_native_contact_picker/model/contact.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';
import '../../../core/utils/phone_utils.dart';
import '../../../core/utils/purchase_messages.dart';
import '../../../shared/widgets/transaction_pin_sheet.dart';
import '../../../shared/widgets/confirm_purchase_sheet.dart';
import '../../auth/providers/auth_provider.dart';

class BuyDataScreen extends ConsumerStatefulWidget {
  const BuyDataScreen({super.key});

  @override
  ConsumerState<BuyDataScreen> createState() => _BuyDataScreenState();
}

class _BuyDataScreenState extends ConsumerState<BuyDataScreen> {
  final _phoneController = TextEditingController();
  int? _selectedNetworkIdx;
  String _transactionPin = '';

  // Plans from API
  List<Map<String, dynamic>> _allPlans = [];
  List<String> _planTypes = [];
  String? _selectedType;
  List<Map<String, dynamic>> _filteredPlans = [];
  Map<String, dynamic>? _selectedPlan;
  bool _loadingPlans = false;
  String? _phoneHint;
  Color _phoneHintColor = AppColors.textSecondary;

  final List<Map<String, dynamic>> _networks = [
    {'name': 'MTN', 'code': 'mtn', 'color': AppColors.mtn, 'image': 'assets/images/networks/mtn.jpg'},
    {'name': 'Glo', 'code': 'glo', 'color': AppColors.glo, 'image': 'assets/images/networks/glo.jpg'},
    {'name': 'Airtel', 'code': 'airtel', 'color': AppColors.airtel, 'image': 'assets/images/networks/airtel.jpg'},
    {'name': '9mobile', 'code': '9mobile', 'color': AppColors.nineMobile, 'image': 'assets/images/networks/9mobile.jpg'},
  ];

  @override
  void initState() {
    super.initState();
    _phoneController.addListener(_updatePhoneHint);
  }

  @override
  void dispose() {
    _phoneController.removeListener(_updatePhoneHint);
    _phoneController.dispose();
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
        // Get the first phone number
        String phone = contact!.phoneNumbers!.first
            .replaceAll(' ', '')
            .replaceAll('-', '')
            .replaceAll('(', '')
            .replaceAll(')', '');
        
        // Handle +234 or 234 prefix
        if (phone.startsWith('+234')) {
          phone = '0${phone.substring(4)}';
        } else if (phone.startsWith('234') && phone.length > 10) {
          phone = '0${phone.substring(3)}';
        }
        
        // Only use if it's a valid Nigerian number (11 digits starting with 0)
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
    } catch (e) {
      // User cancelled or error
    }
  }

  Future<void> _fetchPlans(String networkCode) async {
    setState(() {
      _loadingPlans = true;
      _allPlans = [];
      _planTypes = [];
      _selectedType = null;
      _filteredPlans = [];
      _selectedPlan = null;
    });

    try {
      final response = await ApiClient().dio.get(
        ApiConstants.dataPlans,
        queryParameters: {'network': networkCode},
      );
      final data = response.data;
      if (data['status'] == 'success') {
        final plans = List<Map<String, dynamic>>.from(
          data['data']['plans'] ?? [],
        );
        final types = plans
            .map((p) => (p['type'] ?? 'Default').toString())
            .toSet()
            .toList();
        setState(() {
          _allPlans = plans;
          _planTypes = types;
        });
      }
    } catch (_) {}

    setState(() => _loadingPlans = false);
  }

  void _onTypeSelected(String type) {
    setState(() {
      _selectedType = type;
      _filteredPlans = _allPlans
          .where((p) => (p['type'] ?? 'Default').toString() == type)
          .toList();
      _selectedPlan = null;
    });
  }

  Future<void> _handlePurchase() async {
    if (_selectedNetworkIdx == null || _selectedPlan == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select network and data plan')),
      );
      return;
    }
    if (_selectedNetworkIdx == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select a network')),
      );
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

    final pin = await TransactionPinSheet.show(context);
    if (pin == null) return;
    _transactionPin = pin;
    if (!mounted) return;

    final network = _networks[_selectedNetworkIdx!];
    final plan = _selectedPlan!;
    final price = plan['price'].toString();
    final normalizedPhone = phoneCheck.normalized ?? _phoneController.text;
    final dataSize = (plan['size'] ?? plan['name'] ?? '').toString();
    final planName = (plan['name'] ?? '').toString();

    await ConfirmPurchaseSheet.show(
      context: context,
      service: 'Data Purchase',
      showReferenceOnSuccess: false,
      details: {
        'Network': network['name'],
        'Plan': planName,
        'Phone': normalizedPhone,
        'Price': '₦$price',
      },
      totalAmount: price,
      onConfirm: () async {
        final response = await ApiClient().dio.post(
          ApiConstants.data,
          data: {
            'network': network['code'],
            'phone': normalizedPhone,
            'plan_id': plan['id'],
            'transaction_pin': _transactionPin,
          },
        );
        final data = response.data;
        if (data['status'] == 'success') {
          ref.read(authProvider.notifier).updateBalance();
          return {
            'success': true,
            'title': 'Transaction Successful!',
            'subtitle': 'Your data bundle is on its way.',
            'bodyMessage': PurchaseMessages.dataSuccess(
              dataSize: dataSize,
              planName: planName,
              phone: normalizedPhone,
            ),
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
        title: const Text('Buy Data'),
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
            // Network Selector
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
                      _fetchPlans(net['code']);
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
                            width: 36,
                            height: 36,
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
                            net['name'],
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

            // Plan Type
            if (_loadingPlans)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(20),
                  child: CircularProgressIndicator(),
                ),
              )
            else if (_planTypes.isNotEmpty) ...[
              const Text(
                'Plan Type',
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
                  child: DropdownButton<String>(
                    isExpanded: true,
                    hint: const Text('Select plan type'),
                    value: _selectedType,
                    items: _planTypes
                        .map((t) => DropdownMenuItem(value: t, child: Text(t)))
                        .toList(),
                    onChanged: (val) {
                      if (val != null) _onTypeSelected(val);
                    },
                  ),
                ),
              ),
              const SizedBox(height: 16),
            ],

            // Data Plan
            if (_filteredPlans.isNotEmpty) ...[
              const Text(
                'Data Plan',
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
                    hint: const Text('Select data plan'),
                    value: _selectedPlan?['id'],
                    items: _filteredPlans.map((p) {
                      return DropdownMenuItem(
                        value: p['id'] as int,
                        child: Text(
                          '${p['name']} - ₦${p['price']}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      );
                    }).toList(),
                    onChanged: (val) {
                      setState(() {
                        _selectedPlan = _filteredPlans.firstWhere(
                          (p) => p['id'] == val,
                        );
                      });
                    },
                  ),
                ),
              ),
              const SizedBox(height: 16),
            ],

            // Phone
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
                      'You Pay',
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
                  backgroundColor: AppColors.primary,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: const Text(
                  'Purchase Data',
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
