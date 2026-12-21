@php
    $initialToasts = [];

    foreach ([
        ['success', 'success', 'Success'],
        ['error', 'error', 'Error'],
        ['warning', 'warning', 'Warning'],
        ['info', 'info', 'Information'],
    ] as [$sessionKey, $type, $title]) {
        $message = session($sessionKey);

        if (is_string($message) && trim($message) !== '') {
            $initialToasts[] = [
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ];
        }
    }

    $status = session('status');
    $statusToasts = [
        'profile-updated' => ['success', 'Profile updated', 'Your profile was updated.'],
        'password-updated' => ['success', 'Password updated', 'Your password was updated.'],
        'profile-image-updated' => ['success', 'Profile image updated', 'Profile image updated successfully.'],
        'profile-image-removed' => ['success', 'Profile image removed', 'Profile image removed successfully.'],
        'account-deactivated' => ['success', 'Account deactivated', 'Your account has been deactivated.'],
        'verification-link-sent' => ['success', 'Verification email sent', 'A new verification link has been sent to your email address.'],
    ];

    if (is_string($status) && trim($status) !== '') {
        [$type, $title, $message] = $statusToasts[$status] ?? ['info', 'Update', $status];
        $initialToasts[] = compact('type', 'title', 'message');
    }
@endphp

<div
    id="estate-luxe-toasts"
    aria-live="polite"
    aria-relevant="additions"
    aria-atomic="false"
    aria-label="Notifications"
    data-initial-toasts="{{ json_encode($initialToasts, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
></div>
