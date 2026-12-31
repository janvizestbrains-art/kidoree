<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use App\Models\Children;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Rule;

class ChildrenController extends ResponseController
{
    #[OA\POST(
        path: '/children/add',
        summary: 'Add a child under a parent account',
        description: 'Allows an authenticated parent to add a child to their account. The parent must provide the child’s name, birthdate, and gender. A profile image can also be uploaded. The child is automatically associated with the authenticated parent.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['profile_image', 'name', 'birthdate', 'gender'],
                    properties: [
                        new OA\Property(
                            property: 'profile_image',
                            type: 'string',
                            format: 'binary',
                            description: 'Child profile image'
                        ),
                        new OA\Property(
                            property: 'name',
                            type: 'string',
                            example: 'John'
                        ),
                        new OA\Property(
                            property: 'birthdate',
                            type: 'string',
                            format: 'date',
                            example: '2020-05-15'
                        ),
                        new OA\Property(
                            property: 'gender',
                            type: 'string',
                            enum: ['Male', 'Female'],
                            example: 'Male'
                        ),
                    ]
                )
            )
        ),
        tags: ['Children'],
        responses: [
            new OA\Response(response: 200, description: 'Children Added Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]
    )]

    public function addChildren(Request $request)
    {
        $this->directValidation([
            'profile_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'name' => ['required', 'string', 'max:50'],
            'birthdate' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:Male,Female'],
        ], [
            'profile_image.mimes' => __('api.error_file_type'),
            'profile_image.max' => __('api.error_image_max_size'),
        ]);
        $profile_image = upload_file('profile_image', "profile_images");
        $children = Children::create([
            "profile_image" => $profile_image,
            "name" => $request->name,
            "slug" => generate_child_slug($request->name),
            "birthday" => $request->birthdate,
            "gender" => $request->gender,
            "parent_id" => Auth::id(),
        ]);
        return ResponseHelper::send(
            200,
            __('api.success_children_added'),
            $children
        );
    }



    #[OA\Get(
        path: '/children/details',
        summary: 'All Children Details',
        description: 'Retrieves a list of all children with their details, including relevant information for each child.',
        security: [['bearerAuth' => []]],
        tags: ['Children'],
        responses: [
            new OA\Response(response: 200, description: 'Children Added Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]

    )]
    public function childrenDetails()
    {
        $childrens = Children::where("parent_id", auth::id())->get();
        if ($childrens->count() > 0) {
            return ResponseHelper::send(
                200,
                __('api.success_children_fetch'),
                $childrens
            );
        }
        return ResponseHelper::send(
            200,
            __('api.success_children_not_found'),
        );
    }


    #[OA\Post(
        path: '/child/detail',
        summary: 'Child Details',
        description: 'Retrieves the detailed information of a specific child.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['child_id'],
                properties: [
                    new OA\Property(
                        property: 'child_id',
                        type: 'integer',
                        example: 1,
                        description: 'ID of the child'
                    ),
                ]
            )
        ),
        tags: ['Children'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Child details retrieved successfully'
            ),
        ]
    )]

    public function childDetail(Request $request)
    {
        $this->directValidation([
            "child_id" => ['required', 'exists:childrens,id'],
        ]);
        $child_detail = Children::where("id", $request->child_id)->first();
        return ResponseHelper::send(
            200,
            __('api.success_child_fetch'),
            $child_detail
        );
    }

    #[OA\Post(
        path: '/child/update',
        summary: 'Update Child Details',
        description: 'Updates the details of a specific child using the provided child ID.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['child_id', 'name', 'birthdate', 'gender'],
                properties: [
                    new OA\Property(
                        property: 'child_id',
                        type: 'integer',
                        example: 1,
                        description: 'ID of the child'
                    ),
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        example: 'John'
                    ),
                    new OA\Property(
                        property: 'birthdate',
                        type: 'string',
                        format: 'date',
                        example: '2020-05-15'
                    ),
                    new OA\Property(
                        property: 'gender',
                        type: 'string',
                        enum: ['Male', 'Female'],
                        example: 'Male'
                    ),
                ]
            )
        ),
        tags: ['Children'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Child details updated successfully'
            ),
        ]
    )]
    public function childUpdate(Request $request)
    {
        $this->directValidation([
            'child_id' => ['required', 'exists:childrens,id'],
            'name' => ['required', 'string', 'max:50'],
            'birthdate' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:Male,Female'],
        ]);

        $child = Children::where("id", $request->child_id)->first();
        $child->update([
            "name" => $request->name,

            "birthday" => $request->birthdate,
            "gender" => $request->gender
        ]);

        return ResponseHelper::send(
            200,
            __("api.success_child_updated"),
            $child
        );
    }


    #[OA\Post(
        path:'/child/update-image',
       summary: 'Update Child Profile Image',
description: 'Uploads or updates the profile image of a specific child using the provided child ID.',
     security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    type:'object',
                    required: ['profile_image', 'child_id'],
                    properties: [
                        new OA\Property(
                            property:'child_id',
                            type:'string',
                            example:'1',
                            description:'Child id'
                        ),
                        new OA\Property(
                            property: 'profile_image',
                            type: 'string',
                            format: 'binary',
                            description: 'Child profile image'
                        ),

                    ]
                )
            )
        ),
        tags:['Children'],
         responses: [
            new OA\Response(response: 200, description: 'Child image updated Successfully', content: new OA\JsonContent(ref: '#/components/schemas/ApiResponse')),

        ]

    )]

    public function updateChildImage(Request $request)
    {
            $this->directValidation(
                [
                    "child_id" =>['required','exists:childrens,id'],
                    "profile_image" =>['required','image','mimes:jpg,jpeg,png','max:2048'],
                ],
                [
                    "profile_image.mimes" =>__('api.error_file_type'),
                    "profile_image.image" =>__('api.error_image_max_size'),
                ]
            );

                $child=Children::where("id",$request->child_id)->first();
                if($child->profile_image)
                {
                un_link_file($child->profile_image);
                }
                $child->profile_image=upload_file("profile_image","profile_images");
                $child->save();
                return ResponseHelper::send(
                    200,
                    __('api.success_child_profile_image'),
                    $child
                );
    }
}
