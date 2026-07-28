import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/network/api_client.dart';

class TransactionDetailScreen extends StatefulWidget {
  final String reference;
  const TransactionDetailScreen({super.key, required this.reference});

  @override
  State<TransactionDetailScreen> createState() =>
      _TransactionDetailScreenState();
}

class _TransactionDetailScreenState extends State<TransactionDetailScreen> {
  Map<String, dynamic>? _transaction;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _fetchDetails();
  }

  Future<void> _fetchDetails() async {
    try {
      final response = await ApiClient().dio.get(
        '${ApiConstants.transaction}/${widget.reference}',
      );
      final data = response.data;
      if (data['status'] == 'success') {
        setState(() => _transaction = data['data']);
      }
    } catch (_) {}
    setState(() => _loading = false);
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'successful':
      case 'success':
        return AppColors.success;
      case 'failed':
        return AppColors.error;
      default:
        return AppColors.warning;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Transaction Details'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _transaction == null
          ? const Center(child: Text('Transaction not found'))
          : SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: Column(
                children: [
                  // Status indicator
                  Container(
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      color: _getStatusColor(
                        _transaction!['status'] ?? '',
                      ).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Column(
                      children: [
                        Icon(
                          (_transaction!['status'] ?? '')
                                  .toString()
                                  .toLowerCase()
                                  .contains('success')
                              ? Icons.check_circle_rounded
                              : Icons.error_rounded,
                          size: 52,
                          color: _getStatusColor(_transaction!['status'] ?? ''),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          '₦${_transaction!['amount'] ?? '0.00'}',
                          style: const TextStyle(
                            fontSize: 28,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: _getStatusColor(
                              _transaction!['status'] ?? '',
                            ),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            (_transaction!['status'] ?? 'Unknown')
                                .toString()
                                .toUpperCase(),
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Details
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE8ECF4)),
                    ),
                    child: Column(
                      children: [
                        _detailRow(
                          'Reference',
                          _transaction!['reference'] ?? '',
                          copyable: true,
                        ),
                        const Divider(height: 1, indent: 16, endIndent: 16),
                        _detailRow(
                          'Type',
                          (_transaction!['type'] ?? '')
                              .toString()
                              .toUpperCase(),
                        ),
                        const Divider(height: 1, indent: 16, endIndent: 16),
                        _detailRow('Service', _transaction!['service'] ?? ''),
                        const Divider(height: 1, indent: 16, endIndent: 16),
                        _detailRow(
                          'Description',
                          _transaction!['description'] ?? '',
                        ),
                        const Divider(height: 1, indent: 16, endIndent: 16),
                        _detailRow('Date', _transaction!['date'] ?? ''),
                        if (_transaction!['balance_before'] != null) ...[
                          const Divider(height: 1, indent: 16, endIndent: 16),
                          _detailRow(
                            'Balance Before',
                            '₦${_transaction!['balance_before']}',
                          ),
                        ],
                        if (_transaction!['balance_after'] != null) ...[
                          const Divider(height: 1, indent: 16, endIndent: 16),
                          _detailRow(
                            'Balance After',
                            '₦${_transaction!['balance_after']}',
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Share
                  SizedBox(
                    width: double.infinity,
                    height: 52,
                    child: OutlinedButton.icon(
                      onPressed: () {
                        final text =
                            'Transaction Receipt\n'
                            'Ref: ${_transaction!['reference']}\n'
                            'Type: ${_transaction!['type']}\n'
                            'Amount: ₦${_transaction!['amount']}\n'
                            'Status: ${_transaction!['status']}\n'
                            'Date: ${_transaction!['date']}\n'
                            '— azamanisub';
                        Clipboard.setData(ClipboardData(text: text));
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('Receipt copied to clipboard!'),
                          ),
                        );
                      },
                      icon: const Icon(Icons.share_rounded),
                      label: const Text('Share Receipt'),
                      style: OutlinedButton.styleFrom(
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _detailRow(String label, String value, {bool copyable = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: const TextStyle(
                color: AppColors.textSecondary,
                fontSize: 13,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
            ),
          ),
          if (copyable)
            GestureDetector(
              onTap: () {
                Clipboard.setData(ClipboardData(text: value));
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Copied!'),
                    duration: Duration(seconds: 1),
                  ),
                );
              },
              child: const Icon(
                Icons.copy_rounded,
                size: 16,
                color: AppColors.primary,
              ),
            ),
        ],
      ),
    );
  }
}
