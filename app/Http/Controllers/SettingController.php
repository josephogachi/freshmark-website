<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    /** Setting that holds the homepage hero photos, one image address per line. */
    private const MOSAIC_KEY = 'hero_mosaic_images';

    /** The homepage shows at most this many CMS photos in the hero mosaic. */
    private const MOSAIC_MAX = 12;

    /** Settings whose names look like secrets are never exposed by the public endpoint. */
    private const PRIVATE_KEY_PATTERN = '/(secret|token|password|passkey|consumer|api[_-]?key|private)/i';

    /** Upload field => setting that stores its public URL. */
    private const FILE_MAP = [
        'logo_file'            => 'logo_url',
        'hero_media_file'      => 'hero_media_url',
        'promo_banner_file'    => 'promo_banner_image',
        'delivery_gif_file'    => 'delivery_gif',
        'why_image_file'       => 'why_image',
        'company_profile_file' => 'company_profile_url',
        'terms_document_file'  => 'terms_document_url',
        'about_gallery_file_1' => 'about_gallery_url_1',
        'about_gallery_file_2' => 'about_gallery_url_2',
        'about_gallery_file_3' => 'about_gallery_url_3',
        'about_gallery_file_4' => 'about_gallery_url_4',
    ];

    /**
     * Public endpoint: all settings as a simple key-value object.
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key')
            ->reject(fn ($value, $key) => preg_match(self::PRIVATE_KEY_PATTERN, (string) $key));

        return response()->json($settings);
    }

    /**
     * Admin endpoint: save text settings and handle image / document uploads.
     */
    public function update(Request $request)
    {
        // When a request is bigger than PHP's post_max_size, PHP throws the whole body away.
        // Say so clearly instead of reporting a "successful" save that changed nothing.
        if ($request->isMethod('post') && empty($request->all()) && (int) $request->server('CONTENT_LENGTH') > 0) {
            return response()->json([
                'message' => 'The upload is larger than the server allows. Try fewer or smaller photos.',
            ], 413);
        }

        // Validate BEFORE the try/catch so problems come back as normal 422 responses
        // (a ValidationException is an Exception and would otherwise be reported as a 500).
        $request->validate($this->rules(), $this->messages());

        try {
            // Keys handled separately below: never save these as plain text settings
            $skipKeys = array_merge(array_keys(self::FILE_MAP), [
                'hero_mosaic_manifest',
                'hero_mosaic_files',
                self::MOSAIC_KEY,
                'hero_media_file',
            ]);

            // 1. Plain text / select / textarea fields
            foreach ($request->except($skipKeys) as $key => $value) {
                if (str_ends_with((string) $key, '_file') || ! is_scalar($value) && $value !== null) {
                    continue;
                }

                // Cleared / null values delete the record so the setting truly resets to its default
                if ($value === '' || $value === null || $value === 'null' || $value === 'undefined') {
                    Setting::where('key', $key)->delete();
                    continue;
                }

                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }

            // 2. Single-file uploads (logo, popup, gallery, documents, "why" photo ...)
            foreach (self::FILE_MAP as $fileKey => $dbKey) {
                if (! $request->hasFile($fileKey)) {
                    continue;
                }

                $file = $request->file($fileKey);
                if (is_array($file)) {
                    $file = $file[0];
                }

                if ($file->isValid()) {
                    $path = $file->store('settings', 'public');

                    Setting::updateOrCreate(['key' => $dbKey], ['value' => asset('storage/' . $path)]);
                }
            }

            // 3. Hero photo mosaic (ordered list built from the manifest the page sends)
            $mosaic = $this->buildMosaicList($request);
            if ($mosaic !== null) {
                $this->saveMosaic($mosaic);
            }

            return response()->json([
                'message' => 'Settings updated successfully',
                'mosaic'  => $mosaic,
            ]);
        } catch (\Throwable $e) {
            Log::error('Settings update failed: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'message' => 'Failed to update settings on server.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /* ------------------------------------------------------------------
     |  Hero mosaic
     | ------------------------------------------------------------------ */

    /**
     * The page sends the final order as JSON: [{"u": "<existing image address>"}, {"f": 0}, ...]
     * where {"f": n} points at the n-th uploaded file in hero_mosaic_files[].
     * Returns the final list of image addresses, or null when the field was not sent at all
     * (so a save from another tab can never wipe the photos).
     */
    private function buildMosaicList(Request $request): ?array
    {
        if (! $request->has('hero_mosaic_manifest')) {
            return null;
        }

        $manifest = json_decode((string) $request->input('hero_mosaic_manifest'), true);
        if (! is_array($manifest)) {
            return null;
        }

        $files = $request->file('hero_mosaic_files', []);
        if (! is_array($files)) {
            $files = [$files];
        }

        $final = [];

        foreach ($manifest as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (isset($item['u']) && is_string($item['u'])) {
                if ($this->isSafeImageRef($item['u'])) {
                    $final[] = $item['u'];
                }
                continue;
            }

            if (isset($item['f']) && isset($files[(int) $item['f']])) {
                $file = $files[(int) $item['f']];

                if ($file->isValid()) {
                    // Stored as a relative address so it keeps working if the domain ever changes
                    $final[] = '/storage/' . $file->store('settings/mosaic', 'public');
                }
            }
        }

        return array_slice(array_values(array_unique($final)), 0, self::MOSAIC_MAX);
    }

    private function saveMosaic(array $list): void
    {
        $old = Setting::where('key', self::MOSAIC_KEY)->value('value');
        $oldList = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $old) ?: [])));

        if (count($list) === 0) {
            Setting::where('key', self::MOSAIC_KEY)->delete();   // homepage falls back to the service photos
        } else {
            Setting::updateOrCreate(['key' => self::MOSAIC_KEY], ['value' => implode("\n", $list)]);
        }

        // Delete files that were taken out of the mosaic (only ones we stored, and only if nothing else uses them)
        foreach (array_diff($oldList, $list) as $removed) {
            $this->deleteStoredImage($removed);
        }
    }

    private function deleteStoredImage(string $ref): void
    {
        // Only ever touch files that live in our own settings folder
        if (! preg_match('#^/storage/(settings/[A-Za-z0-9._/\-]+)$#', $ref, $m) || str_contains($m[1], '..')) {
            return;
        }

        if (Setting::where('value', 'like', '%' . $ref . '%')->exists()) {
            return;   // still used by another setting
        }

        Storage::disk('public')->delete($m[1]);
    }

    /** Only real web addresses or files in our own storage folder may go into the mosaic list. */
    private function isSafeImageRef(string $ref): bool
    {
        if (str_contains($ref, '..') || preg_match('/[\s,]/', $ref)) {
            return false;
        }

        return (bool) preg_match('#^(https?://\S+|/storage/settings/[A-Za-z0-9._/\-]+)$#i', $ref);
    }

    /* ------------------------------------------------------------------
     |  Validation
     | ------------------------------------------------------------------ */

    private function rules(): array
    {
        $image = 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';   // up to 5 MB, no SVG (scripts can hide in SVGs)
        $doc   = 'nullable|file|mimes:pdf,doc,docx|max:10240';            // up to 10 MB

        $rules = [
            'hero_mosaic_manifest'  => 'nullable|string|max:20000',
            'hero_mosaic_files'     => 'nullable|array|max:' . self::MOSAIC_MAX,
            'hero_mosaic_files.*'   => 'image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'hero_media_file'       => $image,
        ];

        foreach (array_keys(self::FILE_MAP) as $field) {
            $rules[$field] = str_contains($field, 'profile') || str_contains($field, 'terms') ? $doc : $image;
        }

        return $rules;
    }

    private function messages(): array
    {
        $messages = [];

        $imageFields = array_merge(
            array_filter(array_keys(self::FILE_MAP), fn ($f) => ! str_contains($f, 'profile') && ! str_contains($f, 'terms')),
            ['hero_media_file', 'hero_mosaic_files.*']
        );

        foreach ($imageFields as $field) {
            $messages["{$field}.image"]    = 'Only image files (JPG, PNG, WebP or GIF) can be uploaded here.';
            $messages["{$field}.mimes"]    = 'Unsupported image type. Please use JPG, PNG, WebP or GIF.';
            $messages["{$field}.max"]      = 'That image is too large. Each image can be up to 5 MB.';
            $messages["{$field}.uploaded"] = 'The image could not be uploaded. It may be larger than your server allows (upload_max_filesize in php.ini).';
        }

        foreach (['company_profile_file', 'terms_document_file'] as $field) {
            $messages["{$field}.mimes"]    = 'Documents must be PDF, DOC or DOCX files.';
            $messages["{$field}.max"]      = 'That document is too large. Documents can be up to 10 MB.';
            $messages["{$field}.uploaded"] = 'The document could not be uploaded. It may be larger than your server allows (upload_max_filesize in php.ini).';
        }

        $messages['hero_mosaic_files.max'] = 'You can upload up to ' . self::MOSAIC_MAX . ' hero photos.';

        return $messages;
    }
}