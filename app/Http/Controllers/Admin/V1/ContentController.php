<?php

namespace App\Http\Controllers\Admin\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\GeneralSetting;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ContentController extends ResponseController
{
    #[
        OA\Post(
            path: '/content/',
            summary: 'Get Content Page Details',
            description: 'Retrieves the details of a specific CMS content page using its slug, including title, slug, and page content.',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\JsonContent(
                    required: ['slug'],
                    properties: [
                        new OA\Property(
                            property: 'slug',
                            type: 'string',
                            enum: [
                                'about-us',
                                'terms-and-conditions',
                                'privacy-policy',
                                'help-and-support',
                            ],
                            example: 'about-us',
                            description: 'Select a CMS page slug. Available pages: About Us, Terms & Conditions, Privacy Policy, Help & Support.'

                        ),
                    ]
                )
            ),
            tags: ['Content'],
            responses: [
                new OA\Response(
                    response: 200,
                    description: 'Content Page Details Fetched Successfully.',
                    content: new OA\JsonContent(
                        ref: '#/components/schemas/ApiResponse'
                    )
                ),
            ]
        )
    ]

    public function content(Request $request)
    {
        $this->directValidation(
            [
                "slug" => ["required", "exists:contents,slug"]
            ]
        );

        $content = Content::where("slug", $request->slug)->first();
        return ResponseHelper::send(
            200,
            __('api.success_content'),
            $content
        );
    }



    #[
        OA\Post(
            path: '/content/social-links',
            summary: 'Get Social Media Links',
            description: 'Retrieves the social media links configured in the application, including Instagram and Facebook URLs.',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\JsonContent(
                    required: ['label'],
                    properties: [
                        new OA\Property(
                            property: 'label',
                            type: 'string',
                            enum: [
                                'Instagram Link',
                                'Facebook Link',

                            ],
                            example: 'Instagram Link',
                            description: 'Select or provide a social media platform link. Available platforms: Instagram, Facebook.',
                        ),
                    ]
                )
            ),
            tags: ['Content'],
            responses: [
                new OA\Response(
                    response: 200,
                    description: 'Social Link Fetched Successfully.',
                    content: new OA\JsonContent(
                        ref: '#/components/schemas/ApiResponse'
                    )
                ),
            ]
        )
    ]

    public function socialLinks(Request $request)
    {
        $this->directValidation([
            "label" => ['required', "exists:general_settings,label"]
        ]);
        $link = GeneralSetting::where("label", $request->label)->select('value')->first();
        if ($link) {
            return ResponseHelper::send(
                200,
                __('api.success_social_links'),
                $link
            );
        }
    }
}
