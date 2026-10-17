<?php

namespace App\Http\Controllers;

use App\Models\ServiceType;
use App\Models\PricingRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ServicePricingController extends Controller
{
    // Fetches all services with their dynamic pricing
    public function index()
    {
        $services = ServiceType::with('pricingRules')->get();
        return response()->json($services);
    }

    // Fetches a single service by ID (Required for the dedicated Next.js service page)
    public function show($id)
    {
        $service = ServiceType::with('pricingRules')->findOrFail($id);
        return response()->json($service);
    }

    public function storeService(Request $request)
    {
        // 1. Validate incoming form data (including multi-image gallery & long description)
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'long_description' => 'nullable|string',
            'turnaround_time' => 'required|string|max:255',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // Main Image (Max 5MB)
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // Multiple Gallery Images
        ]);

        $data = $request->only(['name', 'description', 'long_description', 'turnaround_time']);

        // 2. Handle the Main Cover Image Upload
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $path = $request->file('image_file')->store('services', 'public');
            $data['image_url'] = asset('storage/' . $path);
        }

        // 3. Handle Multiple Gallery Images Upload
        $galleryUrls = [];
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                if ($file->isValid()) {
                    $galleryPath = $file->store('services/gallery', 'public');
                    $galleryUrls[] = asset('storage/' . $galleryPath);
                }
            }
            $data['gallery'] = $galleryUrls;
        }

        // 4. Save to database
        $service = ServiceType::create($data);
        
        return response()->json([
            'message' => 'Service created successfully',
            'service' => $service
        ], 201);
    }

    public function updateService(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'long_description' => 'nullable|string',
            'turnaround_time' => 'required|string|max:255',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $service = ServiceType::findOrFail($id);
        $data = $request->only(['name', 'description', 'long_description', 'turnaround_time']);

        // Handle replacement main image upload
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            if ($service->image_url) {
                $oldPath = str_replace(asset('storage/'), '', $service->image_url);
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('image_file')->store('services', 'public');
            $data['image_url'] = asset('storage/' . $path);
        }

        // Handle additional/replacement gallery images
        if ($request->hasFile('gallery')) {
            $galleryUrls = $service->gallery ?? []; // Retain existing if needed, or replace based on preference
            
            foreach ($request->file('gallery') as $file) {
                if ($file->isValid()) {
                    $galleryPath = $file->store('services/gallery', 'public');
                    $galleryUrls[] = asset('storage/' . $galleryPath);
                }
            }
            $data['gallery'] = $galleryUrls;
        }

        $service->update($data);

        return response()->json([
            'message' => 'Service updated successfully',
            'service' => $service
        ]);
    }

    public function destroy($id)
    {
        try {
            $service = ServiceType::findOrFail($id);
            
            // Delete related pricing rules first to prevent foreign key errors
            if (method_exists($service, 'pricingRules')) {
                $service->pricingRules()->delete();
            }

            // Remove main image file if stored locally
            if ($service->image_url) {
                $oldPath = str_replace(asset('storage/'), '', $service->image_url);
                Storage::disk('public')->delete($oldPath);
            }

            // Remove all gallery images from storage
            if (!empty($service->gallery) && is_array($service->gallery)) {
                foreach ($service->gallery as $galleryUrl) {
                    $galleryOldPath = str_replace(asset('storage/'), '', $galleryUrl);
                    Storage::disk('public')->delete($galleryOldPath);
                }
            }

            $service->delete();

            return response()->json(['message' => 'Service deleted successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete service. It may be linked to active customer orders.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:service_types,id'
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->ids as $id) {
                $service = ServiceType::find($id);
                if ($service) {
                    if (method_exists($service, 'pricingRules')) {
                        $service->pricingRules()->delete();
                    }
                    if ($service->image_url) {
                        $oldPath = str_replace(asset('storage/'), '', $service->image_url);
                        Storage::disk('public')->delete($oldPath);
                    }
                    if (!empty($service->gallery) && is_array($service->gallery)) {
                        foreach ($service->gallery as $galleryUrl) {
                            $galleryOldPath = str_replace(asset('storage/'), '', $galleryUrl);
                            Storage::disk('public')->delete($galleryOldPath);
                        }
                    }
                    $service->delete();
                }
            }

            DB::commit();

            return response()->json(['message' => 'Selected services deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete selected services.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function storePricing(Request $request, $serviceTypeId)
    {
        $request->validate([
            'item_name' => 'required|string|max:255',
            // Added the new frontend models (per_pair, per_ft) to prevent validation errors
            'pricing_model' => 'required|in:per_piece,per_pair,per_ft,per_kg,bulk,commercial',
            'price' => 'required|numeric|min:0',
        ]);

        $service = ServiceType::findOrFail($serviceTypeId);
        $pricing = $service->pricingRules()->create($request->all());

        return response()->json([
            'message' => 'Pricing rule added successfully',
            'pricing' => $pricing
        ], 201);
    }

    public function destroyPricing($serviceId, $ruleId)
    {
        $rule = PricingRule::where('service_type_id', $serviceId)->where('id', $ruleId)->firstOrFail();
        $rule->delete();

        return response()->json(['message' => 'Pricing rule deleted successfully']);
    }
}