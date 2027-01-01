<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserEmailLog;
use App\Services\DeviceRegistry;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Illuminate\Validation\Rule;

use OpenApi\Attributes as OA;


class UserController extends ResponseController
{

     protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }


    #[OA\Post(
        path: '/logout',
        summary: 'Log out the authenticated account',
        description: 'Revokes every access and refresh token issued to this account. Always answers 200 so the app can clear its session.',
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged out successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiResponse'
                )
            ),
        ]
    )]
    public function logout(Request $request)
    {
        $token = $request->bearerToken()
            ?: preg_replace(
                '/^Bearer\s+/i',
                '',
                trim((string) $request->header('VAuthorization', ''))
            );

        $token = trim((string) $token);

        $userId = strlen($token) >= 40
            ? Token::query()
                ->whereKey(substr($token, 0, 40))
                ->value('user_id')
            : null;

        if ($userId) {
            $tokens = Token::query()
                ->where('user_id', $userId)
                ->pluck('id');

            Token::whereIn('id', $tokens)
                ->update(['revoked' => true]);

            RefreshToken::whereIn('access_token_id', $tokens)
                ->update(['revoked' => true]);

            app(DeviceRegistry::class)->forget($userId);
        }

        return ResponseHelper::send(
            200,
            __('api.success_logout')
        );
    }



    #[OA\Get(
        path: '/profile',
        summary: 'Get authenticated user profile',
        description: 'Returns the profile details of the currently authenticated user, including personal information and account details. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile Data',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiResponse'
                )
            ),
        ]
    )]
    public function getProfile(Request $request)
    {
        $userData = User::where('id', Auth::id())
            ->select('id', 'name', 'email', 'profile_image')
            ->first();

        return ResponseHelper::send(
            200,
            __('api.success'),
            $userData
        );
    }



    #[OA\Post(
        path: '/profile/update',
        summary: 'Update authenticated user profile',
        description: 'Updates the profile details of the currently authenticated user, including their full name. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['name'],
                properties: [
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        example: 'Janvi Patel'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile updated successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.'
            ),
        ]
    )]
    public function updateProfile(Request $request)
    {
        $this->directValidation([
            'name' => ['required', 'max:100'],
        ]);

        $user = User::where('id', Auth::id())
            ->select('id', 'name', 'email', 'profile_image')
            ->first();

        if (!$user) {
            return ResponseHelper::send(
                401,
                __('api.error_unauthenticated')
            );
        }

        $user->name = $request->name;
        $user->save();

        return ResponseHelper::send(
            200,
            __('api.success_profile_updated'),
            $user
        );
    }



    #[OA\Post(
        path: '/profile/upload-photo',
        summary: 'Upload user profile photo',
        description: 'Uploads or updates the profile photo of the currently authenticated user. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    type: 'object',
                    required: ['profile_image'],
                    properties: [
                        new OA\Property(
                            property: 'profile_image',
                            type: 'string',
                            format: 'binary',
                            description: 'Upload profile photo.'
                        ),
                    ]
                )
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile photo uploaded successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid profile photo.'
            ),
        ]
    )]
    public function uploadProfilePhoto(Request $request)
    {
        $this->directValidation(
            [
                'profile_image' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png',
                    'max:2048',
                ],
            ],
            [
                'profile_image.mimes' => __('api.error_file_type'),
                'profile_image.max' => __('api.error_image_max_size'),
            ]
        );

        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::send(
                401,
                __('api.error_unauthenticated')
            );
        }

        if ($request->hasFile('profile_image')) {
            $user->profile_image = upload_file(
                'profile_image',
                'profile_images'
            );

            $user->save();
        }

        return ResponseHelper::send(
            200,
            __('api.success_upload_profile_image'),
            $user
        );
    }



    #[OA\Delete(
        path: '/profile/remove-photo',
        summary: 'Remove user profile photo',
        description: 'Removes the profile photo of the currently authenticated user. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile photo removed successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiResponse'
                )
            ),
            new OA\Response(
                response: 412,
                description: 'Unable to remove profile photo.'
            ),
        ]
    )]
    public function removeProfilePhoto()
    {
        $user = User::where('id', Auth::id())->first();

        if ($user) {
            if ($user->profile_image) {
                un_link_file($user->profile_image);
            }

            $user->profile_image = '';
            $user->save();

            return ResponseHelper::send(
                200,
                __('api.success_remove_photo'),
                $user
            );
        }

        return ResponseHelper::send(
            412,
            __('api.error_remove_photo')
        );
    }



    #[OA\Post(
        path: '/profile/change-password',
        summary: 'Change User Password',
        description: 'Allows the authenticated user to change their account password by providing their current password, new password, and password confirmation. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: [
                    'old_password',
                    'new_password',
                    'confirm_new_password'
                ],
                properties: [
                    new OA\Property(
                        property: 'old_password',
                        type: 'string',
                        example: 'OldPassword@123',
                        description: 'Enter your current password.'
                    ),
                    new OA\Property(
                        property: 'new_password',
                        type: 'string',
                        example: 'NewPassword@123',
                        description: 'Enter your new password.'
                    ),
                    new OA\Property(
                        property: 'confirm_new_password',
                        type: 'string',
                        example: 'NewPassword@123',
                        description: 'Enter your new password again for confirmation.'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password updated successfully.'
            ),
            new OA\Response(
                response: 412,
                description: 'Current password is incorrect.'
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.'
            ),
        ]
    )]
    public function changePassword(Request $request)
    {
        $this->directValidation([
            'old_password' => ['required', 'string'],
            'new_password' => $this->validationService->passwordRules(),
            'confirm_new_password' => [
                'required',
                'same:new_password'
            ],
        ]);

        $user = User::find(Auth::id());

        if (!$user) {
            return ResponseHelper::send(
                401,
                __('api.error_unauthenticated')
            );
        }

        if (!Hash::check($request->old_password, $user->password)) {
            return ResponseHelper::send(
                412,
                __('api.error_invalid_old_password')
            );
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return ResponseHelper::send(
            200,
            __('api.success_change_password')
        );
    }

    #[OA\Post(
        path: '/profile/send-otp',
        summary: 'Send OTP',
        description: 'Sends a one-time password (OTP) to the provided new email address for verification before changing the registered email address. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['email'],
                properties: [
                    new OA\Property(
                        property: 'email',
                        type: 'string',
                        format: 'email',
                        example: 'janvi1@gmail.com',
                        description: 'New email address to verify.'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'OTP sent successfully.'
            ),
            new OA\Response(
                response: 422,
                description: 'Email already registered or validation error.'
            ),
        ]
    )]
    public function sendOtp(Request $request)
    {
        $this->directValidation([
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->where('type', 'user')
                    ->ignore(Auth::id()),
            ],
        ]);

        $otp = random_int(1000, 9999);

        UserEmailLog::updateOrCreate(
            [
                'email' => $request->email,
            ],
            [
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]
        );

        Mail::raw(
            "Your OTP is: {$otp}. This OTP is valid for 10 minutes.",
            function ($message) use ($request) {
                $message->to($request->email)
                    ->subject('Email Verification OTP');
            }
        );

        return ResponseHelper::send(
            200,
            __('api.success_send_otp')
        );
    }



    #[OA\Post(
        path: '/profile/change-email',
        summary: 'Change Email Address',
        description: 'Allows the authenticated user to update their registered email address after verifying the new email address using an OTP. Requires a valid Bearer access token.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['email', 'otp'],
                properties: [
                    new OA\Property(
                        property: 'email',
                        type: 'string',
                        format: 'email',
                        example: 'janvi1@gmail.com'
                    ),
                    new OA\Property(
                        property: 'otp',
                        type: 'string',
                        example: '1234',
                        minLength: 4,
                        maxLength: 4
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Email changed successfully.'
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid or expired OTP.'
            ),
            new OA\Response(
                response: 412,
                description: 'Please use another email address.'
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.'
            ),
        ]
    )]
    public function changeEmail(Request $request)
    {
        $this->directValidation([
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->where('type', 'user')
                    ->ignore(Auth::id()),
            ],
            'otp' => [
                'required',
                'digits:4'
            ],
        ]);

        $emailLog = UserEmailLog::where(
            'email',
            $request->email
        )->first();

        if (
            !$emailLog ||
            (string) $emailLog->otp !== (string) $request->otp
        ) {
            return ResponseHelper::send(
                400,
                __('api.error_invalid_otp')
            );
        }

        if (
            !$emailLog->otp_expires_at ||
            now()->greaterThan($emailLog->otp_expires_at)
        ) {
            return ResponseHelper::send(
                400,
                __('api.error_otp_expired')
            );
        }

        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::send(
                401,
                __('api.error_unauthenticated')
            );
        }

        $user->email = $request->email;
        $user->save();

        // Delete OTP after successful email verification.
        $emailLog->delete();

        return ResponseHelper::send(
            200,
            __('api.success_change_email'),
            $user,
        );
    }

}
