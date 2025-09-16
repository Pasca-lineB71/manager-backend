<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class HotelController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index()
    {
        $hotels = Hotel::all();
        
        return response()->json([
            'success' => true,
            'data' => $hotels
        ]);
    }

    public function store(Request $request)
    {
        Log::info('=== DÉBUT REQUÊTE CRÉATION HÔTEL ===');
        Log::info('Request data:', $request->all());

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_night' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        if ($validator->fails()) {
            Log::error('ERREURS VALIDATION: ', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $imagePath = null;

        try {
            // Gestion du fichier image
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('hotels', 'public');
                Log::info('Image stockée temporairement: ' . $imagePath);
            }

            // Création de l'hôtel
            $hotelData = [
                'name' => $request->name,
                'city' => $request->city,
                'country' => $request->country,
                'description' => $request->description,
                'price_per_night' => $request->price_per_night,
            ];

            // Ajouter le chemin de l'image si elle existe
            if ($imagePath) {
                $hotelData['image'] = $imagePath;
            }

            $hotel = Hotel::create($hotelData);

            Log::info('✅ Hôtel créé avec succès:', $hotel->toArray());
            
            return response()->json([
                'success' => true,
                'data' => $hotel,
                'message' => 'Hôtel créé avec succès'
            ], 201);

        } catch (\Exception $e) {
            // En cas d'erreur : supprimer l'image stockée
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
                Log::info('❌ Image supprimée suite à erreur: ' . $imagePath);
            }

            Log::error('❌ Erreur création: ' . $e->getMessage());
            Log::error('Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $hotel = Hotel::find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Hôtel non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $hotel
        ]);
    }

    public function update(Request $request, $id)
    {
        $hotel = Hotel::find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Hôtel non trouvé'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_night' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $oldImagePath = $hotel->image;
            $newImagePath = null;

            // Gestion de la nouvelle image
            if ($request->hasFile('image')) {
                $newImagePath = $request->file('image')->store('hotels', 'public');
                $hotel->image = $newImagePath;
            }

            // Mise à jour des autres champs
            $hotel->name = $request->name;
            $hotel->city = $request->city;
            $hotel->country = $request->country;
            $hotel->description = $request->description;
            $hotel->price_per_night = $request->price_per_night;

            $hotel->save();

            // Supprimer l'ancienne image si une nouvelle a été uploadée
            if ($newImagePath && $oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                Storage::disk('public')->delete($oldImagePath);
                Log::info('Ancienne image supprimée: ' . $oldImagePath);
            }

            return response()->json([
                'success' => true,
                'data' => $hotel,
                'message' => 'Hôtel mis à jour avec succès'
            ]);

        } catch (\Exception $e) {
            // En cas d'erreur, supprimer la nouvelle image si elle a été uploadée
            if ($newImagePath && Storage::disk('public')->exists($newImagePath)) {
                Storage::disk('public')->delete($newImagePath);
                Log::info('Nouvelle image supprimée suite à erreur: ' . $newImagePath);
            }

            Log::error('❌ Erreur mise à jour: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $hotel = Hotel::find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Hôtel non trouvé'
            ], 404);
        }

        try {
            // Supprimer l'image associée
            if ($hotel->image && Storage::disk('public')->exists($hotel->image)) {
                Storage::disk('public')->delete($hotel->image);
                Log::info('Image supprimée: ' . $hotel->image);
            }

            $hotel->delete();

            return response()->json([
                'success' => true,
                'message' => 'Hôtel supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur suppression: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ], 500);
        }
    }
}