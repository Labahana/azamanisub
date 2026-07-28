<?php
/**
 * Mobile App Registration Endpoint
 * POST /api/v1/app-register
 *
 * Registers a new user and returns JWT tokens for auto-login.
 * Returns same token structure as app-login for seamless UX.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleAppRegister($request) {
    try {
        // Extract fields
        $firstName       = trim($request['first_name'] ?? '');
        $lastName        = trim($request['last_name'] ?? '');
        $phone           = trim($request['phone'] ?? '');
        $email           = trim($request['email'] ?? '');
        $password        = $request['password'] ?? '';
        $confirmPassword = $request['confirm_password'] ?? '';
        $transactionPin  = $request['transaction_pin'] ?? '';
        $referralCode    = trim($request['referral_code'] ?? '');

        // --- Validation ---
        $errors = [];

        if (empty($firstName)) {
            $errors[] = 'First name is required.';
        }
        if (empty($lastName)) {
            $errors[] = 'Last name is required.';
        }
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        } elseif (!preg_match('/^0[7-9][01]\d{8}$/', $phone)) {
            $errors[] = 'Invalid Nigerian phone number. Must be 11 digits starting with 07x, 08x, or 09x.';
        }
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        if (empty($transactionPin)) {
            $errors[] = 'Transaction PIN is required.';
        } elseif (!preg_match('/^\d{4}$/', $transactionPin)) {
            $errors[] = 'Transaction PIN must be exactly 4 digits.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }

        if (!empty($errors)) {
            return ResellerAPI::error(implode(' ', $errors), 'VALIDATION_ERROR', 400);
        }

        // --- Check if phone already exists ---
        $auth = new Auth();
        if ($auth->findUserByPhone($phone)) {
            return ResellerAPI::error('Phone number is already registered.', 'PHONE_EXISTS', 409);
        }

        // --- Check if email already exists (if provided) ---
        if ($email !== '' && $auth->findUserByEmail($email)) {
            return ResellerAPI::error('Email address is already registered.', 'EMAIL_EXISTS', 409);
        }

        // --- Register user using existing Auth class ---
        $registrationData = [
            'first_name'      => $firstName,
            'last_name'       => $lastName,
            'phone'           => $phone,
            'email'           => $email !== '' ? $email : null,
            'password'        => $password,
            'transaction_pin' => $transactionPin,
            'referral_code'   => $referralCode !== '' ? $referralCode : null,
        ];

        $result = $auth->register($registrationData);

        if (!$result['success']) {
            return ResellerAPI::error($result['message'], 'REGISTRATION_FAILED', 400);
        }

        // --- Auto-login: Generate JWT tokens ---
        $pdo = Database::getInstance()->getConnection();
        $user = fetch_user_app_auth_row($pdo, (int) $result['user_id']);

        if (!$user) {
            return ResellerAPI::error('Registration succeeded but could not retrieve user data.', 'REGISTRATION_FAILED', 500);
        }

        $accessToken = JWT::createAccessToken($user);
        $refreshToken = JWT::createRefreshToken($user);

        // Build response
        $responseData = [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type'    => 'Bearer',
            'expires_in'    => 86400,
            'user'          => format_app_auth_user_payload($user),
        ];

        // Include referee welcome bonus only (not referrer signup bonus)
        if (!empty($result['referral_bonus']) && $result['referral_bonus'] > 0) {
            $responseData['referral_bonus'] = number_format((float) $result['referral_bonus'], 2, '.', '');
            $currency = defined('CURRENCY') ? CURRENCY : '₦';
            $message = 'Registration successful! You received a welcome bonus of ' . $currency . $responseData['referral_bonus'];
        } elseif (!empty($result['referrer_bonus']) && $result['referrer_bonus'] > 0) {
            $message = 'Registration successful! Your referrer has been credited.';
        } else {
            $message = 'Registration successful';
        }

        http_response_code(201);
        return ResellerAPI::success($message, $responseData);
    } catch (Throwable $e) {
        error_log('app-register failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        return ResellerAPI::error(
            'Registration failed due to a server error. Please try again or contact support.',
            'REGISTRATION_FAILED',
            500
        );
    }
}
