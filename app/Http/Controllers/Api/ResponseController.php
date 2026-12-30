<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiResponseException;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ResponseController extends Controller
{
     public $errors;
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->errors = null;
        $this->validationService = $validationService;
    }
    public function directValidation(array $rules, array $messages = [], $data = null)
    {
        $data = $data ?? request()->all(); // Use null coalescing to get data.
        $validator = Validator::make($data, $rules, $messages);

        // Check if validation fails.
        //
        // This MUST throw, not return. 30 call sites invoke directValidation()
        // as a bare statement and relied on ResponseHelper's old die(0) to halt
        // the request. Returning here would let invalid input fall through into
        // the endpoint body. The thrown exception renders the identical
        // 412 + first-error payload the clients already expect.
        if ($validator->fails()) {
            $this->errors = $validator->errors(); // Capture all error messages

            // `message` stays the first error, as the apps already read it;
            // `errors` carries every one of them, field by field.
            throw new ApiResponseException(
                412,
                $this->errors->first(),
                [],
                ['errors' => $this->errors->toArray()]
            );
        }

        // Return validated data if successful.
        return $validator->validated();
    }

    public function sendError($message = null, $array = true)
    {
        // Use the captured errors if any
        $message = $this->errors ? $this->errors->first() : ($message ?: __('api.err_something_went_wrong'));

        // Send the response with the error messages
        return ResponseHelper::send(412, $message, ($array) ? [] : new \stdClass());
    }

    public function sendResponse($status, $message, $result = null, $extra = null)
    {
        return ResponseHelper::send($status, $message, $result, $extra);
    }



    public function get_user_data($token = null)
    {
        // Retrieve only the required fields (signup fields) from the user
        $user_data = User::where('id', Auth::id())->details()->first();
        return [
            'id' => $user_data->id,
            'name' => $user_data->name ?? '',
            'email' =>$user_data->email ??'',
            'profile_image' =>$user_data->profile_image ?? '',
        ];
    }

}
