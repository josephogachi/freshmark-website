<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    /**
     * Public endpoint to get all settings as a simple key-value object.
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key');
        return response()->json($settings);
    }

    /**
     * Admin endpoint to save text settings and securely handle file/banner uploads.
     */
    public function update(Request $request)
    {
        try {
            // Explicitly list all file keys to exclude from text processing loops
            $fileKeys = [
                'logo_file', 
                'hero_media_file', 
                'promo_banner_file', 
                'delivery_gif_file',
                'company_profile_file', 
                'terms_document_file', // <-- UPDATED HERE
                'about_gallery_file_1',
                'about_gallery_file_2',
                'about_gallery_file_3',
                'about_gallery_file_4',
            ];

            // 1. Save all standard text, select, and textarea fields (ignoring file keys)
            foreach ($request->except($fileKeys) as $key => $value) {
                // Safety check: skip any field ending with '_file'
                if (str_ends_with($key, '_file')) {
                    continue;
                }

                // If the value is cleared, null, 'null', or 'undefined', delete the setting record so it truly resets
                if ($value === '' || $value === null || $value === 'null' || $value === 'undefined') {
                    Setting::where('key', $key)->delete();
                    continue;
                }

                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }

            // 2. Explicitly map and handle file/banner uploads to their proper database keys
            $fileMappings = [
                'logo_file'            => 'logo_url',
                'hero_media_file'      => 'hero_media_url',
                'promo_banner_file'    => 'promo_banner_image',
                'delivery_gif_file'    => 'delivery_gif',
                'company_profile_file' => 'company_profile_url',
                'terms_document_file'  => 'terms_document_url', // <-- UPDATED HERE
                'about_gallery_file_1' => 'about_gallery_url_1',
                'about_gallery_file_2' => 'about_gallery_url_2',
                'about_gallery_file_3' => 'about_gallery_url_3',
                'about_gallery_file_4' => 'about_gallery_url_4',
            ];

            foreach ($fileMappings as $fileKey => $dbKey) {
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);

                    if (is_array($file)) {
                        $file = $file[0];
                    }

                    if ($file->isValid()) {
                        // Store in storage/app/public/settings
                        $path = $file->store('settings', 'public');
                        
                        // Generate asset public URL
                        $url = asset('storage/' . $path);

                        // Save public asset URL into the database
                        Setting::updateOrCreate(
                            ['key' => $dbKey],
                            ['value' => $url]
                        );
                    }
                }
            }

            return response()->json([
                'message' => 'Settings updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Settings update failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to update settings on server.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}