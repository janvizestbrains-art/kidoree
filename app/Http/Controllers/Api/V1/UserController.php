<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Services\DeviceRegistry;
use Illuminate\Http\Request;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use OpenApi\Attributes as OA;

class UserController extends ResponseController
{
    #[OA\Post(
        path: '/logout',
        summary: 'Log out the authenticated account',
        description: 'Revokes every access and refresh token issued to this account (all devices/sessions). Always answers 200 — with an expired, revoked or missing token too — so the app can always clear its session.',
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Logged out', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),
        ]
    )]
    public function logout(Request $request)
    {

        $token = $request->bearerToken()
            ?: preg_replace('/^Bearer\s+/i', '', trim((string) $request->header('VAuthorization', '')));
        $token = trim((string) $token);

        $userId = strlen($token) >= 40
            ? Token::query()->whereKey(substr($token, 0, 40))->value('user_id')
            : null;

        if ($userId) {
            $tokens = Token::query()->where('user_id', $userId)->pluck('id');

            Token::whereIn('id', $tokens)->update(['revoked' => true]);
            RefreshToken::whereIn('access_token_id', $tokens)->update(['revoked' => true]);

            // Signed out everywhere, so no phone of this account gets its
            // pushes any more — including one somebody else now holds.
            app(DeviceRegistry::class)->forget($userId);
        }

        return ResponseHelper::send(200, __('api.success_logout'));
    }

    #[OA\Get(
        path: '/profile',
        summary: 'Get authenticated user profile',
        description: 'Returns the profile details of the currently authenticated user, including personal information and account details. Requires a valid Bearer access token.',
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Profile Data', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]

    )]
    public function getProfile(Request $request)
    {

        $user_data = User::where("id", Auth::id())->select("id", "name", "email", "profile_image")->first();
        return ResponseHelper::send(200, __('api.success'), $user_data);
    }

    #[OA\Post(
        path: '/profile/update',
        summary: 'Update authenticated user profile',
        description: 'Updates the profile details of the currently authenticated user, including their full name. Requires a valid Bearer access token.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(
                        property: 'name',
                        type: 'string',


                    ),

                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Profile Updated Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]
    )]

    public function updateProfile(Request $request)
    {
        $this->directValidation(
            [
                "name" => ['required', 'max:100'],
            ]
        );
        $user = User::where("id", auth::id())->select("id", "name", "email", "profile_image")->first();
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
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(
                            property: 'profile_image',
                            type: 'string',
                            format: 'binary',
                            description: 'Upload profile photo'
                        ),
                    ]
                )
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Profile Updated Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]
    )]
    public function uploadProfilePhoto(Request $request)
    {
        $this->directValidation([
            'profile_image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
            [
                'profile_image.mimes' => __('api.error_file_type'),
                'profile_image.max' => __('api.error_image_max_size'),
            ]
        ]);

        $user = Auth::user();

        if ($request->hasFile('profile_image')) {
            $user->profile_image = upload_file('profile_image', 'profile_images');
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
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Profile Image Remove Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]

    )]

    public function removeProfilePhoto()
    {
        $user = User::where("id", Auth::id())->first();
        if ($user) {
            un_link_file($user->profile_image);
            $user->profile_image = "";
            $user->save();
            return ResponseHelper::send(
                200,
                __('api.success_remove_photo'),
                $user,

            );
        }
        return ResponseHelper::send(
            412,
            __('api.error_remove_photo'),
        );
    }
}
