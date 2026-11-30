<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'email_verified' => $this->hasVerifiedEmail(),
            'phone' => $this->phone,
            'company_name' => $this->company_name,
            'timezone' => $this->timezone,
            'language' => $this->language,
            'theme' => $this->theme,
            'last_login_at' => $this->last_login_at,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('slug')->values()),
            'permissions' => $this->when($this->relationLoaded('roles'), fn () => $this->roles->loadMissing('permissions')->flatMap(fn ($role) => $role->permissions->pluck('slug'))->unique()->values()),
        ];
    }
}
