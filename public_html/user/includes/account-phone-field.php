<?php
/**
 * Phone / account number field (local Nigerian format, leading 0).
 *
 * @var string $phoneFieldLabel  Label text
 * @var string $phoneFieldName   Form field name (default account_number)
 */
$phoneFieldLabel = $phoneFieldLabel ?? 'Phone Number';
$phoneFieldName = $phoneFieldName ?? 'account_number';
?>
<div class="form-group">
    <label for="<?php echo e($phoneFieldName); ?>"><?php echo e($phoneFieldLabel); ?></label>
    <input
        type="tel"
        id="<?php echo e($phoneFieldName); ?>"
        name="<?php echo e($phoneFieldName); ?>"
        class="form-control"
        inputmode="numeric"
        autocomplete="tel-national"
        maxlength="11"
        placeholder="08012345678"
        required
        aria-describedby="<?php echo e($phoneFieldName); ?>_hint"
    >
    <small id="<?php echo e($phoneFieldName); ?>_hint" class="form-hint">Enter local format starting with 0 (e.g. 08012345678).</small>
</div>
