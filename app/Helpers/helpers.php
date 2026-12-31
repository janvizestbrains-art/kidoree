<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;


if (!function_exists('get_constants')) {
    function get_constants($name)
    {
        return config('constants.' . $name);
    }
}

if (!function_exists('upload_file')) {
    function upload_file($file_name = "", $path = "")
    {
        $file = "";
        $request = \request();

        // Check if file exists and path is provided
        if ($request->hasFile($file_name) && $path) {
            $path = config('constants.upload_paths.' . $path, 'default/path'); // Fallback in case config is not set
            $file = $request->file($file_name)->store($path, config('constants.upload_type', 'public'));
        } else {
            echo 'Provide Valid Const from web controller';
            die();
        }
        return $file;
    }
}

if (!function_exists('un_link_file')) {
    function un_link_file($image_name = "")
    {
        $result = true; // Default to success
        if (!empty($image_name)) {
            try {
                // Get base URL and default images
                $default_url = URL::to('/');
                $default_images = config('constants.default');
                $file_name = str_replace($default_url, '', $image_name);
                $default_image_list = is_array($default_images) ? str_replace($default_url, '', array_values($default_images)) : [];
                if (!in_array($file_name, $default_image_list)) {
                    Storage::disk(get_constants('upload_type'))->delete($file_name);
                }
            } catch (Exception $exception) {
                // Log the exception for debugging
                Log::error('File Deletion Error: ' . $exception->getMessage());

                // Set result to false on failure
                $result = false;
            }
        } else {
            // If image name is empty, log and return a failure message
            Log::warning('Empty file name provided to un_link_file function');
            $result = false;
        }

        return $result;
    }

}
if (!function_exists('generate_child_slug')) {
    function generate_child_slug($name)
    {
        $slug = \Illuminate\Support\Str::slug($name);

        $originalSlug = $slug;
        $count = 1;

        while (\App\Models\Children::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}

