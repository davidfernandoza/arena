<?php

namespace App\Http\Resources;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Company
 */
class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'logo' => $this->logoUrl(),
            'onboarded' => $this->onboarded_at !== null,
            'users_count' => $this->whenCounted('users'),
            'teams_count' => $this->whenCounted('teams'),
        ];
    }
}
