<?php

namespace App\Services\Membership;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReferralService
{
    public static function forCustomer(int $customerId): ?array
    {
        $referral = \Illuminate\Support\Facades\DB::table('membership_referrals')->where('customer_id', $customerId)->first();
        if (! $referral) return null;
        $referrer = match ($referral->referrer_type) {
            'member', 'membership_agent' => Supplier::withTrashed()->find($referral->referrer_id),
            'agent' => User::withTrashed()->find($referral->referrer_id),
            default => null,
        };
        return ['type' => $referral->referrer_type, 'name' => $referrer?->name, 'code' => $referral->referral_code];
    }

    public static function resolve(string $type, string $code): int
    {
        $query = match ($type) {
            'member' => Supplier::where('type', 'Customer')->where('member_no', $code),
            'membership_agent' => Supplier::whereHas('membershipAgent', fn ($q) => $q->where('status', 'Active'))
                ->where(fn ($q) => $q->where('member_no', $code)->orWhereHas('membershipAgent', fn ($agent) => $agent->where('agent_code', $code))),
            'agent' => User::where('username', $code),
            default => self::invalid(),
        };
        $matches = $query->where('status', 1)->limit(2)->get();
        if ($matches->count() !== 1) self::invalid();
        return $matches->first()->id;
    }

    public static function ensureActive(string $type, int $id): void
    {
        $query = match ($type) {
            'member' => Supplier::where('type', 'Customer'),
            'membership_agent' => Supplier::whereHas('membershipAgent', fn ($q) => $q->where('status', 'Active')),
            'agent' => User::query(),
            default => self::invalid(),
        };
        if (! $query->whereKey($id)->where('status', 1)->lockForUpdate()->first()) self::invalid();
    }

    private static function invalid(): never
    {
        $message = request()->getPreferredLanguage(['en', 'bn']) === 'bn'
            ? 'নির্বাচিত ধরনের জন্য রেফারেল কোডটি ভুল, নিষ্ক্রিয় অথবা একাধিক ব্যক্তির সঙ্গে মিলে গেছে।'
            : 'Referral code is invalid, inactive or ambiguous for the selected referral type.';
        throw ValidationException::withMessages(['referral_code' => $message]);
    }
}
