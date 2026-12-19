<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isPremium = $this->isPremium();
        $isTrial = $this->isOnTrial();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'is_premium' => $isPremium,
            'plan' => $isPremium ? 'premium' : 'free',
            'is_trial' => $isTrial,
            'trial_ends_at' => $isTrial ? $this->subscription?->trial_ends_at?->toIso8601String() : null,
            'two_factor_enabled' => (bool) $this->two_factor_enabled,
            'features' => [
                'on_call' => $this->canUseFeature('on_call'),
                'analytics' => $this->canUseFeature('analytics'),
                'multiple_projects' => $this->canUseFeature('multiple_projects'),
                'multiple_companies' => $this->canUseFeature('multiple_companies'),
            ],
        ];
    }
}
