import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../../core/constants/app_colors.dart';

class KycVerificationCard extends StatefulWidget {
  final bool compact;
  final bool gatewayInactive;
  final Future<void> Function(String idType, String idNumber) onSubmit;

  const KycVerificationCard({
    super.key,
    this.compact = false,
    this.gatewayInactive = false,
    required this.onSubmit,
  });

  @override
  State<KycVerificationCard> createState() => _KycVerificationCardState();
}

class _KycVerificationCardState extends State<KycVerificationCard> {
  final _formKey = GlobalKey<FormState>();
  final _idController = TextEditingController();
  String _idType = 'bvn';
  bool _consent = false;
  bool _submitting = false;

  @override
  void dispose() {
    _idController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || !_consent) {
      if (!_consent) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please confirm the ID belongs to you.')),
        );
      }
      return;
    }

    setState(() => _submitting = true);
    try {
      await widget.onSubmit(_idType, _idController.text.trim());
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE8ECF4)),
      ),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.verified_user_outlined, color: AppColors.primary),
                SizedBox(width: 10),
                Text(
                  'Identity verification',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              widget.compact
                  ? 'Required for Monnify. PaymentPoint accounts are created automatically.'
                  : 'Submit BVN or NIN (11 digits). Required only when using Monnify as your payment gateway.',
              style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
            ),
            if (widget.gatewayInactive) ...[
              const SizedBox(height: 12),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFF8E1),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFFFE082)),
                ),
                child: const Text(
                  'Your ID is saved immediately. Bank details appear once the payment gateway is activated.',
                  style: TextStyle(fontSize: 12, color: Color(0xFF856404)),
                ),
              ),
            ],
            const SizedBox(height: 16),
            Row(
              children: [
                _idTypeChip('bvn', 'BVN'),
                const SizedBox(width: 8),
                _idTypeChip('nin', 'NIN'),
              ],
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _idController,
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                LengthLimitingTextInputFormatter(11),
              ],
              decoration: InputDecoration(
                labelText: _idType == 'bvn' ? 'BVN number' : 'NIN number',
                hintText: '21234567890',
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
              validator: (value) {
                final digits = value?.trim() ?? '';
                if (digits.length != 11) {
                  return '${_idType.toUpperCase()} must be 11 digits';
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Checkbox(
                  value: _consent,
                  onChanged: (v) => setState(() => _consent = v ?? false),
                  activeColor: AppColors.primary,
                ),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      widget.compact
                          ? 'I confirm this ID is mine.'
                          : 'I confirm this ID belongs to me and is accurate.',
                      style: const TextStyle(fontSize: 13),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _submitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: _submitting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text('Verify & Get Account'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _idTypeChip(String value, String label) {
    final selected = _idType == value;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _idType = value),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: selected ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: AppColors.primary),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            style: TextStyle(
              fontWeight: FontWeight.w700,
              color: selected ? Colors.white : AppColors.primary,
            ),
          ),
        ),
      ),
    );
  }
}
