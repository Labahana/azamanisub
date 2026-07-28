import 'package:flutter/material.dart';
import '../../core/constants/app_colors.dart';

/// Four-dot PIN entry indicator.
class PinDots extends StatelessWidget {
  final int filledCount;
  final Color activeColor;
  final bool animated;

  const PinDots({
    super.key,
    required this.filledCount,
    this.activeColor = AppColors.primary,
    this.animated = false,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: List.generate(4, (index) {
        final filled = index < filledCount;
        final dot = Container(
          margin: const EdgeInsets.symmetric(horizontal: 8),
          width: 16,
          height: 16,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: filled ? activeColor : Colors.grey[300],
          ),
        );
        if (animated) {
          return AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            margin: const EdgeInsets.symmetric(horizontal: 8),
            width: 16,
            height: 16,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: filled ? activeColor : Colors.grey[300],
            ),
          );
        }
        return dot;
      }),
    );
  }
}

/// Shared numeric keypad for PIN entry screens.
class PinKeypad extends StatelessWidget {
  final ValueChanged<String> onDigit;
  final VoidCallback onBackspace;
  final bool enabled;
  final double emptyCellWidth;

  const PinKeypad({
    super.key,
    required this.onDigit,
    required this.onBackspace,
    this.enabled = true,
    this.emptyCellWidth = 80,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        _row(['1', '2', '3']),
        const SizedBox(height: 16),
        _row(['4', '5', '6']),
        const SizedBox(height: 16),
        _row(['7', '8', '9']),
        const SizedBox(height: 16),
        _row(['', '0', '⌫']),
      ],
    );
  }

  Widget _row(List<String> digits) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: digits.map((digit) {
        if (digit.isEmpty) {
          return SizedBox(width: emptyCellWidth);
        }
        if (digit == '⌫') {
          return Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: _backspaceKey(),
          );
        }
        return Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: _digitKey(digit),
        );
      }).toList(),
    );
  }

  Widget _digitKey(String digit) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: enabled ? () => onDigit(digit) : null,
        borderRadius: BorderRadius.circular(40),
        child: Container(
          width: 80,
          height: 80,
          alignment: Alignment.center,
          decoration: const BoxDecoration(
            shape: BoxShape.circle,
            color: Color(0xFFF0F4FF),
          ),
          child: Text(
            digit,
            style: const TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
        ),
      ),
    );
  }

  Widget _backspaceKey() {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: enabled ? onBackspace : null,
        borderRadius: BorderRadius.circular(40),
        child: Container(
          width: 80,
          height: 80,
          alignment: Alignment.center,
          child: const Icon(
            Icons.backspace_rounded,
            size: 32,
            color: AppColors.textPrimary,
          ),
        ),
      ),
    );
  }
}
