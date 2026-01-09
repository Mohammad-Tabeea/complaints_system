<?php

namespace App\Services;

use App\Models\User;

class UserService
{
    /**
     * جلب كل المستخدمين وتصنيفهم حسب الرول
     *
     * @return array
     */
    public function getUsersGroupedByRole(): array
    {
        // جلب كل المستخدمين
        $users = User::all();

        // تصنيفهم حسب role
        $grouped = $users->groupBy('role')->map(function ($group) {
            return $group->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'last_name' => $user->last_name,
                    'father_name' => $user->father_name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ];
            })->values();
        });

        return $grouped->toArray();
    }
}
