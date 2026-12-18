<?php

return [
    'password_confirm' => [
        'heading' => 'Confirm password',
        'description' => 'Please confirm your password to complete this action.',
        'current_password' => 'Current password',
    ],
    'two_factor' => [
        'heading' => 'Two-Factor Challenge',
        'description' => 'Please confirm access to your account by entering the code provided by your authenticator application.',
        'code_placeholder' => 'XXX-XXX',
        'recovery' => [
            'heading' => 'Two-Factor Challenge',
            'description' => 'Please confirm access to your account by entering one of your emergency recovery codes.',
        ],
        'recovery_code_placeholder' => 'abcdef-98765',
        'recovery_code_text' => 'Lost device?',
        'recovery_code_link' => 'Use a recovery code',
        'back_to_login_link' => 'Back to login',
    ],

    'setup_two_factor' => [
        'title' => 'Set up two-factor authentication',
        'heading' => 'Protect your account',
        'lead' => 'Security policy requires you to enable two-factor authentication before continuing.',
        'step' => 'Step :number',
        'install_title' => 'Install :app',
        'install_text' => 'Download the app on your phone. It is free and generates one-time codes for sign-in.',
        'app_store' => 'Download on the App Store',
        'play_store' => 'Get it on Google Play',
        'continue' => 'I installed it — continue',
        'scan_title' => 'Scan the QR code',
        'scan_text' => 'Open :app, add an account and scan this code. If you cannot scan, enter the key manually.',
        'code_title' => 'Enter the 6-digit code',
        'code_text' => 'The app shows a code that changes every few seconds. Enter it to confirm.',
        'code_label' => 'Verification code',
        'verify' => 'Verify and enable',
        'logout' => 'Sign out',
        'success' => 'Two-factor authentication enabled',
        'throttled' => 'Too many attempts. Wait :seconds seconds.',
        'authenticator_fallback' => 'your authenticator app',
    ],
    'passkeys' => [
        'authenticate_using_passkey' => [
            'label' => 'Authenticate using Passkey',
        ],
        'invalid' => 'Could not login using the given passkey.',
    ],
    'profile' => [
        'account' => 'Account',
        'profile' => 'Profile',
        'my_profile' => 'My Profile',
        'subheading' => 'Manage your user profile here.',
        'personal_info' => [
            'heading' => 'Personal Information',
            'subheading' => 'Manage your personal information.',
            'submit' => [
                'label' => 'Update',
            ],
            'notify' => 'Profile updated successfully!',
        ],
        'password' => [
            'heading' => 'Password',
            'subheading' => 'Must be at least 8 characters long.',
            'submit' => [
                'label' => 'Update',
            ],
            'notify' => 'Password updated successfully!',
        ],
        '2fa' => [
            'title' => 'Two-Factor Authentication',
            'description' => 'Manage two-factor authentication for your account (recommended).',
            'actions' => [
                'enable' => 'Enable',
                'regenerate_codes' => 'Regenerate Recovery Codes',
                'disable' => 'Disable',
                'confirm_finish' => 'Confirm & finish',
                'cancel_setup' => 'Cancel setup',
                'confirm' => 'Confirm',
            ],
            'setup_key' => 'Setup key',
            'must_enable' => 'You must enable Two-Factor Authentication to use this application.',
            'not_enabled' => [
                'title' => 'You have not enabled two-factor authentication.',
                'description' => "When two-factor authentication is enabled, you will be prompted for a secure, random token during authentication. You may retrieve this token using your phone's authenticator application (e.g. Microsoft Authenticator, Google Authenticator).",
            ],
            'finish_enabling' => [
                'title' => 'Finish enabling two-factor authentication.',
                'description' => "To finish enabling two-factor authentication, scan the following QR code using your phone's authenticator application or enter the setup key and provide the generated One-Time Password (OTP) code.",
            ],
            'enabled' => [
                'notify' => 'Two-factor authentication enabled.',
                'title' => 'You have enabled two-factor authentication!',
                'description' => 'Two-factor authentication is now enabled. This helps make your account more secure.',
                'store_codes' => 'These codes can be used to recover access to your account if your device is lost. Warning! These codes will only be shown once.',
            ],
            'disabling' => [
                'notify' => 'Two-factor authentication has been disabled.',
            ],
            'regenerate_codes' => [
                'notify' => 'New recovery codes have been generated.',
            ],
            'confirmation' => [
                'success_notification' => 'Code verified. Two-factor authentication enabled.',
                'invalid_code' => 'The code you have entered is invalid.',
            ],
        ],
        'sanctum' => [
            'title' => 'API Tokens',
            'description' => 'Manage API tokens that allow third-party services to access this application on your behalf.',
            'create' => [
                'notify' => 'Token created successfully!',
                'message' => 'Your token is only shown once upon creation. If you lose your token, you will need to delete it and create a new one.',
                'submit' => [
                    'label' => 'Create',
                ],
            ],
            'update' => [
                'notify' => 'Token updated successfully!',
                'submit' => [
                    'label' => 'Update',
                ],
            ],
            'copied' => [
                'label' => 'I have copied my token',
            ],
        ],
        'browser_sessions' => [
            'heading' => 'Browser Sessions',
            'subheading' => 'Manage your active sessions.',
            'label' => 'Browser Sessions',
            'content' => 'If necessary, you may log out of all of your other browser sessions across all of your devices. Some of your recent sessions are listed below; however, this list may not be exhaustive. If you feel your account has been compromised, you should also update your password.',
            'device' => 'This device',
            'last_active' => 'Last active',
            'logout_other_sessions' => 'Log Out Other Browser Sessions',
            'logout_heading' => 'Log Out Other Browser Sessions',
            'logout_description' => 'Please enter your password to confirm you would like to log out of your other browser sessions across all of your devices.',
            'logout_action' => 'Log Out Other Browser Sessions',
            'incorrect_password' => 'The password you entered was incorrect. Please try again.',
            'logout_success' => 'All other browser sessions have been logged out successfully.',
        ],
        'passkeys' => [
            'heading' => 'Passkeys',
            'description' => 'Manage passkeys for passwordless and secure access to your account across devices.',
            'create' => [
                'submit' => [
                    'label' => 'Create',
                    'submit_label' => 'Create & authenticate',
                ],
                'error_message' => 'Something went wrong generating the passkey.',
                'success_message' => 'Passkey created successfully.',
            ],
            'update' => [
                'submit' => [
                    'label' => 'Update',
                ],
            ],
        ],
    ],
    'clipboard' => [
        'link' => 'Copy to clipboard',
        'tooltip' => 'Copied!',
    ],
    'fields' => [
        'avatar' => 'Avatar',
        'email' => 'Email',
        'login' => 'Login',
        'name' => 'Name',
        'password' => 'Password',
        'password_confirm' => 'Password confirm',
        'new_password' => 'New password',
        'new_password_confirmation' => 'Confirm password',
        'token_name' => 'Token name',
        'token_expiry' => 'Token expiry',
        'abilities' => 'Abilities',
        '2fa_code' => 'Code',
        '2fa_recovery_code' => 'Recovery Code',
        'created' => 'Created',
        'expires' => 'Expires',
        'passkey_name' => 'Passkey name',
        'last_used_at' => 'Last used at',
    ],
    'permissions' => [
        'create' => 'Create',
        'view' => 'View',
        'update' => 'Update',
        'delete' => 'Delete',
    ],
    'or' => 'Or',
    'cancel' => 'Cancel',
    'login' => [
        'username_or_email' => 'Username or Email',
        'forgot_password_link' => 'Forgot Your Password?',
        'create_an_account' => 'Create an Account',
    ],
    'registration' => [
        'title' => 'Register',
        'heading' => 'Create a New Account',
        'submit' => [
            'label' => 'Register',
        ],
        'notification_unique' => 'An account with this email already exists. Please sign in.',
    ],
    'reset_password' => [
        'title' => 'Forgot Your Password?',
        'heading' => 'Reset Your Password',
        'submit' => [
            'label' => 'Send',
        ],
        'notification_error' => 'Error: Please try again later.',
        'notification_error_link_text' => 'Try Again',
        'notification_success' => 'Check your email for further instructions!',
    ],
    'verification' => [
        'title' => 'Verify Your Email',
        'heading' => 'Email Verification Required',
        'submit' => [
            'label' => 'Log Out',
        ],
        'notification_success' => 'Check your email for further instructions!',
        'notification_resend' => 'A new verification email has been sent.',
        'before_proceeding' => 'Before proceeding, please check your email for a verification link.',
        'not_receive' => 'If you did not receive the email,',
        'request_another' => 'Click here to request another',
    ],
    'admin' => [
        'reset_2fa' => [
            'label' => 'Reset / remove 2FA',
            'heading' => 'Reset two-factor authentication',
            'description' => 'Removes the user\'s 2FA. Use it when they lost access to their authenticator app or left the organization. They will have to set it up again.',
            'notify' => '2FA reset',
        ],
        'terminate_sessions' => [
            'label' => 'Log out all sessions',
            'heading' => 'Log out all sessions',
            'description' => 'The user will be logged out of all their devices.',
            'notify' => 'Sessions closed',
            'count' => '{0} There were no open sessions.|{1} 1 session was closed.|[2,*] :count sessions were closed.',
        ],
        'status' => [
            'label' => 'Two-factor authentication status',
            'confirmed' => 'Enabled and confirmed.',
            'pending' => 'Started but not confirmed.',
            'none' => 'Not set up.',
        ],
        'sessions' => [
            'label' => 'Active sessions',
            'none' => 'The user has no active sessions.',
            'unknown_browser' => 'Unknown browser',
            'unknown_platform' => 'Unknown platform',
            'unknown_ip' => 'Unknown IP',
        ],
    ],
];
