<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\DTOs\EmployeeDTO;
use App\Services\EmployeeService;
use App\ResponseTrait;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    use ResponseTrait;

    protected EmployeeService $service;

    public function __construct(EmployeeService $service)
    {
        $this->service = $service;
    }

    public function register(StoreEmployeeRequest $request)
    {
        $dto = new EmployeeDTO(
            name: $request->input('name'),
            last_name: $request->input('last_name'),
            father_name: $request->input('father_name'),
            email: $request->input('email'),
            phone: $request->input('phone'),
            password: $request->input('password'),
            role: $request->input('role'),
            
        );

        try {
            $user = $this->service->register($dto, $request->user());

            $token = $user->createToken('employee_token')->plainTextToken;

            return $this->Success([
                'user' => $user,
                'token' => $token,
            ], 'Employee registered successfully');
        } catch (\Exception $e) {
            \Log::error("Employee registration failed: " . $e->getMessage());
            return $this->Error(null, $e->getMessage(), 403);
        }
    }
}
