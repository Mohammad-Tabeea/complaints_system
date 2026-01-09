<?php
namespace App\Services;

use App\DTOs\EmployeeDTO;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Complaint;

use Exception;

class AdminService
{
    public function register(EmployeeDTO $dto, ?User $currentUser): User
    {
        if (!$currentUser || !$currentUser->hasRole('admin')) {
            throw new Exception("Only admins can register employees.");
        }

        return DB::transaction(function () use ($dto) {
            $user = User::create([
                'name' => $dto->name,
                'last_name' => $dto->last_name,
                'father_name' => $dto->father_name,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'password' => Hash::make($dto->password),
                'role' => $dto->role,

            ]);

            $user->assignRole($dto->role);

            Log::info("Employee registered successfully: {$user->email}");
            return $user;
        });
    }

     public function getComplaintsByTokenRole()
    {
        $user = auth()->user(); // ناخد المستخدم من التوكن
        $query = Complaint::with('attachments', 'status', 'citizen', 'department')
            ->orderBy('created_at', 'desc');

        // 🔹 فلترة حسب الرول: الرول يطابق اسم القسم
        if ($user->role !== 'admin') { // لو مش أدمن
            $query->whereHas('department', function ($q) use ($user) {
                $q->where('name', $user->role);
            });
        }

        $complaints = $query->get();

        // تسجيل مراقبة النظام
        AuditService::log(
            action: 'fetch_complaints_by_token_role',
            userId: $user->id,
            role: $user->role,
            level: 'info',
            context: [
                'complaints_count' => $complaints->count(),
            ]
        );

        return response()->json([
            'data' => $complaints,
            'message' => 'Complaints fetched successfully'
        ]);
    }

}
