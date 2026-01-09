<?php

namespace App\Http\Controllers;

use App\Services\UserService;

class UserController extends Controller
{
    protected $service;

    public function __construct(UserService $service)
    {
        $this->service = $service;
    }

    public function getUsersByRole()
    {
        try {
            $groupedUsers = $this->service->getUsersGroupedByRole();

            return response()->json([
                'data' => $groupedUsers,
                'message' => 'تم جلب المستخدمين وتصنيفهم حسب الدور'
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Failed to get users by role: " . $e->getMessage());

            return response()->json([
                'data' => null,
                'message' => 'فشل جلب المستخدمين'
            ], 500);
        }
    }
}
