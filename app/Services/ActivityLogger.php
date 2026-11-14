<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records audit entries. Sensitive values are always stripped before storage.
 */
class ActivityLogger
{
    /**
     * Attribute names that must never be written to the activity log.
     */
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'remember_token_hash',
        'token', 'token_hash', 'remember_token', 'storage_path', 'document', 'file',
    ];

    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(string $action, ?Model $subject = null, array $oldValues = [], array $newValues = [], ?Admin $admin = null, ?Member $member = null): ActivityLog
    {
        if ($member === null) {
            $admin ??= $this->request->user('admin');
        }

        return ActivityLog::query()->create([
            'admin_id' => $admin?->getKey(),
            'member_id' => $member?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'old_values' => $this->clean($oldValues) ?: null,
            'new_values' => $this->clean($newValues) ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function clean(array $values): array
    {
        return array_filter(
            $values,
            fn (string $key) => ! in_array($key, self::SENSITIVE_KEYS, true),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
