<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

class AuditLogService
{
    private const REDACTED = '[REDACTED]';

    private const SENSITIVE_FIELD_FRAGMENTS = [
        'password',
        'passwd',
        'passphrase',
        'token',
        'secret',
        'apikey',
        'accesskey',
        'privatekey',
        'signingkey',
        'encryptionkey',
        'authorization',
        'cookie',
        'credential',
        'recoverycode',
        'onetimepassword',
        'pwd',
        'jwt',
        'otp',
        'bearer',
        'csrf',
        'sessionid',
        'sessionkey',
    ];

    public function record(
        string $action,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): AuditLog {
        if (! $auditable->exists || $auditable->getKey() === null) {
            throw new InvalidArgumentException('Audit logs require a persisted auditable model.');
        }

        if (trim($action) === '') {
            throw new InvalidArgumentException('Audit actions must not be empty.');
        }

        $authenticatedUser = Auth::user();
        $actor ??= $authenticatedUser instanceof User ? $authenticatedUser : null;

        if ($actor !== null && (! $actor->exists || $actor->getKey() === null)) {
            throw new InvalidArgumentException('Audit actors must be persisted users.');
        }

        $oldValues = $this->normalizeValues($oldValues);
        $newValues = $this->normalizeValues($newValues);
        [$oldValues, $newValues] = $this->removeUnchangedValues($oldValues, $newValues);

        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress ?? $request?->ip(),
            'user_agent' => $userAgent ?? $request?->userAgent(),
        ]);
    }

    private function normalizeValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $normalized = $this->normalizeValue($values);
        json_encode($normalized, JSON_THROW_ON_ERROR);

        return $normalized;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = is_string($key) && $this->isSensitiveField($key)
                    ? self::REDACTED
                    : $this->normalizeValue($item);
            }

            return $normalized;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_float($value) && ! is_finite($value)) {
            throw new InvalidArgumentException('Audit values must be JSON-serializable.');
        }

        if ($value === null || is_scalar($value)) {
            return $value;
        }

        throw new InvalidArgumentException('Audit values must contain only arrays and JSON-compatible values.');
    }

    private function isSensitiveField(string $field): bool
    {
        $normalizedField = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $field));

        foreach (self::SENSITIVE_FIELD_FRAGMENTS as $fragment) {
            if (str_contains($normalizedField, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remove equal fields shared by both snapshots to avoid storing unchanged values twice.
     *
     * @return array{0: ?array, 1: ?array}
     */
    private function removeUnchangedValues(?array $oldValues, ?array $newValues): array
    {
        if ($oldValues === null || $newValues === null) {
            return [$oldValues, $newValues];
        }

        foreach (array_keys($oldValues) as $key) {
            if (! array_key_exists($key, $newValues)) {
                continue;
            }

            if ($oldValues[$key] === $newValues[$key]) {
                unset($oldValues[$key], $newValues[$key]);

                continue;
            }

            if (is_array($oldValues[$key]) && is_array($newValues[$key])) {
                [$oldNested, $newNested] = $this->removeUnchangedValues(
                    $oldValues[$key],
                    $newValues[$key]
                );

                if ($oldNested === [] && $newNested === []) {
                    unset($oldValues[$key], $newValues[$key]);

                    continue;
                }

                $oldValues[$key] = $oldNested;
                $newValues[$key] = $newNested;
            }
        }

        return [$oldValues, $newValues];
    }
}
