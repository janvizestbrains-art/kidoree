<?php

namespace App\Services;

use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The phones a user is signed in on, and the push token of each.
 *
 * A device is one install of an app (`device_id`, which the app makes up once
 * and keeps). Signing in on a phone claims that row for the account — a phone
 * handed from one person to another must stop getting the first person's
 * pushes. Signing out clears it.
 */
class DeviceRegistry
{
    /** Values an app sends when it has no push token yet: not a token. */
    public const PLACEHOLDERS = ['', '--', 'null', 'undefined'];

    /**
     * Record the device a request came from, if it says which one.
     *
     * Reads `device_id`, `device_type` (android / ios), `app_type`, and the
     * token as `device_token` or `push_token` — the signup and social calls
     * name it differently. A missing token keeps the one already stored.
     */
    public function register(User $user, Request $request): ?Device
    {
        $deviceId = trim((string) $request->input('device_id'));

        if ($deviceId === '') {
            return null;
        }

        $token = $request->exists('device_token') || $request->exists('push_token')
            ? self::token($request->input('device_token', $request->input('push_token')))
            : false;

        $device = Device::query()->firstOrNew(['device_id' => $deviceId]);

        $device->fill(array_filter([
            'user_id' => $user->id,
            'type' => in_array($request->input('device_type'), ['android', 'ios'], true) ? $request->input('device_type') : null,
            'app_type' => $request->input('app_type') ?: ($user->type === 'seller' ? 'seller' : 'user'),
            'os' => $request->input('os'),
            'version' => $request->input('version') ? substr((string) $request->input('version'), 0, 10) : null,
            'time_zone' => $request->input('time_zone'),
            'language' => $request->input('language'),
        ], fn ($value) => $value !== null));

        if ($token !== false) {
            $device->device_token = $token;
        }

        // The same push token on another device row is this phone under an
        // old device_id (reinstall): it must not get two of every push.
        if (filled($device->device_token)) {
            Device::query()->where('device_token', $device->device_token)
                ->where('device_id', '!=', $deviceId)
                ->update(['device_token' => null]);
        }

        $device->save();

        return $device;
    }

    /** Signing out everywhere: no phone of this account gets pushes any more. */
    public function forget(User|string $user): void
    {
        Device::query()->where('user_id', $user instanceof User ? $user->id : $user)->delete();
    }

    public static function token(mixed $value): ?string
    {
        $value = trim((string) $value);

        return in_array(strtolower($value), self::PLACEHOLDERS, true) ? null : $value;
    }
}
