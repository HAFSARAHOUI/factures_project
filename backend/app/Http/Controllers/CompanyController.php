<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\log;

class CompanyController extends Controller
{
    /**
     * Display a listing of the companies.
     */
    public function index()
    {
        try {
            $companies = Company::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Companies retrieved successfully',
                'data' => $companies
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving companies',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created company in storage.
     */
    public function store(Request $request)
    {
        try {
            // Log pour débogage
            Log::info('Company Store Request:', $request->all());
            Log::info('Files:', $request->files->all());

            // Validate the request
            $validator = Validator::make($request->all(), [
                'raison_sociale' => 'required|string|max:255',
                'adresse' => 'nullable|string|max:500',
                'ice' => 'nullable|string|max:20|unique:companies,ice',
                'rc' => 'nullable|string|max:50',
                'if' => 'nullable|string|max:50',
                'ville' => 'required|string|max:100',
                'pays' => 'nullable|string|max:100',
                'code_postal' => 'nullable|string|max:10',
                'telephone' => 'required|string|max:20',
                'email' => 'nullable|email|max:100',
                'website' => 'nullable|url|max:255',
                'capital' => 'nullable|string|max:100',
                'banque' => 'nullable|string|max:100',
                'rib' => 'nullable|string|max:100',
                'swift' => 'nullable|string|max:11',
                'mentions_legales' => 'nullable|string|max:2000',
                'conditions_generales' => 'nullable|string|max:2000',
                'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5120', // 5MB
            ]);

            if ($validator->fails()) {
                Log::error('Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Handle logo upload
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $file = $request->file('logo');
                $fileName = 'company_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $logoPath = $file->storeAs('logos', $fileName, 'public');
                Log::info('Logo uploaded to:', [$logoPath]);
            }

            // Handle base64 logo (if sent from frontend)
            if ($request->has('logo') && !$request->hasFile('logo') && Str::startsWith($request->logo, 'data:image')) {
                $logoPath = $this->saveBase64Image($request->logo, 'logos');
            }

            // Create company with user_id from authenticated user or default
            $companyData = $validator->validated();
            
            // Ajouter l'ID utilisateur (authentifié ou par défaut)
            $companyData['user_id'] = Auth::id() ?? 1;
            
            // Renommer website en site_web si nécessaire (selon votre migration)
            if (isset($companyData['website'])) {
                $companyData['site_web'] = $companyData['website'];
                unset($companyData['website']);
            }
            
            if ($logoPath) {
                $companyData['logo'] = $logoPath;
            }

            Log::info('Creating company with data:', $companyData);
            $company = Company::create($companyData);
            Log::info('Company created:', [$company->id]);

            return response()->json([
                'success' => true,
                'message' => 'Company created successfully',
                'data' => $company
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating company:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error creating company',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified company.
     */
    public function show($id)
    {
        try {
            $company = Company::find($id);

            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found'
                ], 404);
            }

            // Transform website field for frontend
            $companyData = $company->toArray();
            if (isset($companyData['site_web'])) {
                $companyData['website'] = $companyData['site_web'];
                unset($companyData['site_web']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Company retrieved successfully',
                'data' => $companyData
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving company',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified company in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $company = Company::find($id);

            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found'
                ], 404);
            }

            // Validate the request
            $validator = Validator::make($request->all(), [
                'raison_sociale' => 'sometimes|required|string|max:255',
                'adresse' => 'nullable|string|max:500',
                'ice' => 'nullable|string|max:20|unique:companies,ice,' . $id,
                'rc' => 'nullable|string|max:50',
                'if' => 'nullable|string|max:50',
                'ville' => 'sometimes|required|string|max:100',
                'pays' => 'nullable|string|max:100',
                'code_postal' => 'nullable|string|max:10',
                'telephone' => 'sometimes|required|string|max:20',
                'email' => 'nullable|email|max:100',
                'website' => 'nullable|url|max:255',
                'capital' => 'nullable|string|max:100',
                'banque' => 'nullable|string|max:100',
                'rib' => 'nullable|string|max:100',
                'swift' => 'nullable|string|max:11',
                'mentions_legales' => 'nullable|string|max:2000',
                'conditions_generales' => 'nullable|string|max:2000',
                'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Handle logo upload
            $logoPath = $company->logo;
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }

                $file = $request->file('logo');
                $fileName = 'company_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $logoPath = $file->storeAs('logos', $fileName, 'public');
            }

            // Handle base64 logo update
            if ($request->has('logo') && !$request->hasFile('logo') && Str::startsWith($request->logo, 'data:image')) {
                // Delete old logo if exists
                if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }
                
                $logoPath = $this->saveBase64Image($request->logo, 'logos');
            }

            // Update company
            $companyData = $validator->validated();
            
            // Renommer website en site_web si nécessaire
            if (isset($companyData['website'])) {
                $companyData['site_web'] = $companyData['website'];
                unset($companyData['website']);
            }
            
            if ($logoPath) {
                $companyData['logo'] = $logoPath;
            }

            $company->update($companyData);

            // Transform for response
            $responseData = $company->toArray();
            if (isset($responseData['site_web'])) {
                $responseData['website'] = $responseData['site_web'];
                unset($responseData['site_web']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Company updated successfully',
                'data' => $responseData
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error updating company:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error updating company',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified company from storage.
     */
    public function destroy($id)
    {
        try {
            $company = Company::find($id);

            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found'
                ], 404);
            }

            // Delete logo if exists
            if ($company->logo && Storage::disk('public')->exists($company->logo)) {
                Storage::disk('public')->delete($company->logo);
            }

            $company->delete();

            return response()->json([
                'success' => true,
                'message' => 'Company deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting company',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to save base64 image
     */
    private function saveBase64Image($base64Image, $folder)
    {
        try {
            // Extract the base64 data
            $imageData = explode(',', $base64Image);
            $imageData = base64_decode($imageData[1]);
            
            // Generate unique filename
            $extension = $this->getImageExtensionFromBase64($base64Image);
            $fileName = 'company_' . time() . '_' . Str::random(10) . '.' . $extension;
            
            // Save file
            $path = $folder . '/' . $fileName;
            Storage::disk('public')->put($path, $imageData);
            
            return $path;
            
        } catch (\Exception $e) {
            throw new \Exception('Error saving base64 image: ' . $e->getMessage());
        }
    }

    /**
     * Helper method to get image extension from base64 string
     */
    private function getImageExtensionFromBase64($base64String)
    {
        $mime = explode(';', $base64String)[0];
        $mime = explode('/', $mime)[1];
        
        // Map MIME types to extensions
        $extensions = [
            'jpeg' => 'jpg',
            'jpg' => 'jpg',
            'png' => 'png',
            'gif' => 'gif',
            'bmp' => 'bmp',
            'webp' => 'webp',
            'svg' => 'svg',
            'svg+xml' => 'svg',
        ];
        
        return $extensions[$mime] ?? 'jpg';
    }

    /**
     * Get company statistics
     */
    public function statistics()
    {
        try {
            $totalCompanies = Company::count();
            $recentCompanies = Company::orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            // Transform website field for frontend
            $recentCompanies->transform(function ($company) {
                $companyData = $company->toArray();
                if (isset($companyData['site_web'])) {
                    $companyData['website'] = $companyData['site_web'];
                    unset($companyData['site_web']);
                }
                return $companyData;
            });

            return response()->json([
                'success' => true,
                'message' => 'Statistics retrieved successfully',
                'data' => [
                    'total' => $totalCompanies,
                    'recent' => $recentCompanies
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search companies
     */
    public function search(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'query' => 'required|string|min:2'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $query = $request->input('query');
            
            $companies = Company::where('raison_sociale', 'like', "%{$query}%")
                ->orWhere('ice', 'like', "%{$query}%")
                ->orWhere('rc', 'like', "%{$query}%")
                ->orWhere('ville', 'like', "%{$query}%")
                ->orWhere('telephone', 'like', "%{$query}%")
                ->orWhere('email', 'like', "%{$query}%")
                ->orWhere('banque', 'like', "%{$query}%")
                ->orWhere('rib', 'like', "%{$query}%")
                ->orWhere('swift', 'like', "%{$query}%")
                ->orderBy('created_at', 'desc')
                ->get();

            // Transform website field for frontend
            $companies->transform(function ($company) {
                $companyData = $company->toArray();
                if (isset($companyData['site_web'])) {
                    $companyData['website'] = $companyData['site_web'];
                    unset($companyData['site_web']);
                }
                return $companyData;
            });

            return response()->json([
                'success' => true,
                'message' => 'Search results retrieved successfully',
                'data' => $companies
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error searching companies',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get companies for current authenticated user
     */
    public function userCompanies()
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $companies = Company::where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->get();

            // Transform website field for frontend
            $companies->transform(function ($company) {
                $companyData = $company->toArray();
                if (isset($companyData['site_web'])) {
                    $companyData['website'] = $companyData['site_web'];
                    unset($companyData['site_web']);
                }
                return $companyData;
            });

            return response()->json([
                'success' => true,
                'message' => 'User companies retrieved successfully',
                'data' => $companies
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving user companies',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}