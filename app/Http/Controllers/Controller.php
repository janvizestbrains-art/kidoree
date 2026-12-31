<?php

namespace App\Http\Controllers;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use OpenApi\Attributes as OA;

use function Laravel\Prompts\title;


#[OA\Info(
    version: '1.0.0',
    title: 'Kidoree API',
    description: 'REST API documentation for the Kidoree application, covering hosting, attending, user authentication, event management, and related features.'
)]

#[OA\Server(url: L5_SWAGGER_CONST_HOST . '/api/V1', description: 'API server')]
#[OA\Tag(name: 'Guest', description: 'Unauthenticated endpoints: signup, login, OTP, password reset, social auth.')]
#[OA\Tag(name: 'Profile', description: 'Authenticated account/profile management for user. Requires a bearer access token from login/signup.')]
#[OA\Tag(
    name: 'Children',
    description: 'Child management for authenticated parent accounts. Allows parents to add and manage their children. Requires a bearer access token from login.'
)]
#[
    OA\Tag(
        name: 'Content',
        description: 'APIs for managing and retrieving CMS pages, FAQs, About Us, Privacy Policy, Terms & Conditions, and other content.'
    )
]
#[OA\Schema(
    schema: 'AuthToken',
    type: 'object',
    properties: [
        new OA\Property(property: 'accessToken', type: 'string'),
        new OA\Property(property: 'refreshToken', type: 'string'),
        new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'UserProfile',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'token', ref: '#/components/schemas/AuthToken'),
    ]
)]
#[OA\Schema(
    schema: 'ApiResponse',
    description: 'Generic response envelope used by endpoints with no structured payload (data is an empty object on success).',
    type: 'object',
    properties: [
        new OA\Property(property: 'status', type: 'integer', example: 412),
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'data', type: 'object'),
    ]
)]

 class Controller extends BaseController
{
     use AuthorizesRequests, ValidatesRequests;
}
