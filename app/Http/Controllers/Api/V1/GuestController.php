<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\PassportTokenService;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;
use App\Models\User;

class GuestController extends ResponseController
{

    protected $validationService;
    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }
    #[OA\Post(
        path: '/signup',
        summary: 'Register new user',
        description: 'Creates an account for either `role=hosting` or `role=attending`. Users must provide the required registration details, including name, email, and password. The selected role determines whether the user can organize events as a host or participate in events as an attendee. Each account is registered with its selected role, which is used to manage role-based access and application features.',
        security: [],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['fullname', 'email', 'password', 'device_id', 'device_token', 'device_type', 'role'],
                properties: [
                    new OA\Property(property: 'fullname', type: 'string', maxLength: 100),
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'role', type: 'string', enum: ['hosting', 'attending']),
                    new OA\Property(property: 'password', type: 'string', format: 'password'),
                    new OA\Property(property: 'device_id', type: 'string'),
                    new OA\Property(property: 'device_token', type: 'string'),
                    new OA\Property(property: 'device_type', type: 'string', enum: ['android', 'ios']),


                ]
            )
        ),
        tags: ['Guest'],
        responses: [
            new OA\Response(response: 200, description: 'Account created and logged in', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'integer', example: 200),
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/UserProfile'),
                ]
            )),
            new OA\Response(response: 412, description: 'duplicate email', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),
        ]


    )]


    public function signup(Request $request, PassportTokenService $tokenService)
    {


        $this->directValidation(
            [
                'fullname' => ['required', 'max:100'],
                'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->where('type', 'user')],
                'role' => ['required', 'in:hosting,attending'],
                'password' => $this->validationService->passwordRules(),
                'device_id' => ['required', 'max:255'],
                'device_token' => ['required', 'max:255'],
                'device_type' => ['required', 'in:android,ios'],
            ],
            [
                'email.unique' => __('api.error_already_taken'),
                'password.regex' => __('api.error_password'),
            ]
        );


        $user = User::create([
            "name" => $request->fullname,
            "email" => $request->email,
            "password" => $request->password,
            "role" => $request->role,
            "type" => "user",
            "status" => "active"
        ]);


        if ($user) {
            // Log in the user after signup (Authenticate user)
            Auth::login($user);
            User::AddTokenToUser();
            // Generate token
            $token = $user->createCustomToken('API Token', 60);
            return ResponseHelper::send(201, __('api.success_register'), $this->get_user_data($token));
        }
        return ResponseHelper::send(412, __('api.error_something_wrong'));
    }




}
