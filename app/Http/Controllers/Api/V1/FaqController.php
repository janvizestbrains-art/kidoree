<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use App\Models\Faq;

class FaqController extends ResponseController
{
    #[OA\Post(
        path: '/content/faqs',
        summary: 'Get FAQs by Type',
        description: 'Retrieves a list of active FAQs based on the selected type. Supported types are General, Hosting, and Attending.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['type'],
                properties: [
                    new OA\Property(
                        property: 'type',
                        type: 'string',
                        enum: ['Hosting', 'Attending', 'General'],
                        example: 'Hosting'
                    ),
                ]
            )
        ),
        tags: ['Content'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Faq Details Fetch Successfully.'
            ),
        ]
    )]

    public function faqs(Request $request)
    {

        $this->directValidation([
            "type" => ['required', 'in:Hosting,Attending,General']

        ]);

        $faqs = Faq::Active()->where("type", $request->type)->select('id','question','answer')->get();
        if ($faqs->count() > 0) {
            return ResponseHelper::send(
                200,
                __("api.success_faqs"),
                $faqs
            );
        }

        return ResponseHelper::send(
            200,
            __('api.success_faq_not_found'),

        );
    }
}
