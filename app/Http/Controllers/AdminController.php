<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminLoginRequest;
use App\DTOs\AdminLoginDTO;
use App\Services\AuthService;
use App\Services\AuditService;
use App\Services\AdminService;

use App\ResponseTrait;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    use ResponseTrait;

    protected AuthService $authService;
    protected AdminService $adminservice;



    public function __construct(AuthService $authService,AdminService $adminservice)
    {
        $this->authService = $authService;
        $this->adminservice = $adminservice;

        
    }

    public function login(AdminLoginRequest $request): JsonResponse
    {
        $dto = new AdminLoginDTO(
            email: $request->input('email'),
            password: $request->input('password'),
        );

        $ip = $request->ip();
        $userAgent = $request->userAgent();

        try {
            $user = $this->authService->adminLogin($dto);

            if (!$user) {
                AuditService::log(
                    action: 'admin_login_failed',
                    complaintId: null,
                    userId: null,
                    role: 'admin',
                    level: 'warning',
                    context: [
                        'email' => $dto->email,
                        'ip' => $ip,
                        'user_agent' => $userAgent,
                        'reason' => 'invalid_credentials',
                    ]
                );

                return $this->Error(null, 'Invalid credentials or unauthorized.', 401);
            }

            $token = $user->createToken('token-web')->plainTextToken;

            AuditService::log(
                action: 'admin_login_success',
                complaintId: null,
                userId: $user->id,
                role: $user->role,
                level: 'info',
                context: [
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                ]
            );

            return $this->Success([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? null,
                ],
                'token' => $token,
            ], 'Logged in successfully', 200);

        } catch (\Exception $e) {
            AuditService::log(
                action: 'admin_login_exception',
                complaintId: null,
                userId: null,
                role: 'admin',
                level: 'critical',
                context: [
                    'email' => $dto->email,
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'error' => $e->getMessage(),
                ]
            );

            \Log::error("Admin login controller error: " . $e->getMessage());
            return $this->Error(null, 'Login failed. Please try again later.', 500);
        }
    }

    public function logout(\Illuminate\Http\Request $request): JsonResponse
    {
        $user = $request->user();
        $ip = $request->ip();
        $userAgent = $request->userAgent();

        try {
            if ($user && method_exists($user, 'currentAccessToken')) {
                $user->currentAccessToken()->delete();

                AuditService::log(
                    action: 'admin_logout',
                    complaintId: null,
                    userId: $user->id,
                    role: $user->role,
                    level: 'info',
                    context: [
                        'ip' => $ip,
                        'user_agent' => $userAgent,
                    ]
                );
            }

            return $this->Success(null, 'Logged out successfully', 200);

        } catch (\Exception $e) {
            AuditService::log(
                action: 'admin_logout_failed',
                complaintId: null,
                userId: $user?->id,
                role: $user?->role ?? 'admin',
                level: 'error',
                context: [
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'error' => $e->getMessage(),
                ]
            );

            \Log::error("Admin logout error: " . $e->getMessage());
            return $this->Error(null, 'Logout failed', 500);
        }
    }

    public function getComplaintsByRole(): JsonResponse
    {
        try {
            return $this->adminservice->getComplaintsByTokenRole();
        } catch (\Throwable $e) {
            \Log::error('Failed to fetch complaints by role: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'role' => optional(auth()->user())->role,
            ]);
            return $this->Error(null, 'Failed to fetch complaints. Please try again later.', 500);
        }

    }
}
