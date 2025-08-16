<?php

namespace App\Http\Controllers;

use App\Models\UserDrug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class UserDrugController extends Controller
{
    private $rxnormApiBaseUrl = 'https://rxnav.nlm.nih.gov/REST';

    public function add(Request $request)
    {
        $request->validate([
            'rxcui' => 'required|string',
        ]);

        $rxcui = $request->input('rxcui');
        $user = Auth::user();

        // Validate rxcui using National Library of Medicine API
        $validationResponse = Http::get("{$this->rxnormApiBaseUrl}/rxcui/{$rxcui}/status.json");
        $validationData = $validationResponse->json();

        if (!isset($validationData['rxcuiStatus']['rxcui'])) {
            return response()->json(['message' => 'Invalid RxCUI provided.'], 400);
        }

        // Check if drug already exists for the user
        if (UserDrug::where('user_id', $user->id)->where('rxcui', $rxcui)->exists()) {
            return response()->json(['message' => 'Drug already in your list.'], 409);
        }

        // Fetch drug details for storage
        $drugDetails = $this->getDrugDetailsFromRxNorm($rxcui);

        if (!$drugDetails) {
            return response()->json(['message' => 'Could not fetch drug details from RxNorm.'], 500);
        }

        $userDrug = UserDrug::create(array_merge([
            'user_id' => $user->id,
            'rxcui' => $rxcui,
        ], $drugDetails));

        return response()->json([
            'message' => 'Drug added to your list successfully.',
            'drug' => $userDrug,
        ], 201);
    }

    public function delete(Request $request)
    {
        $request->validate([
            'rxcui' => 'required|string',
        ]);

        $rxcui = $request->input('rxcui');
        $user = Auth::user();

        $userDrug = UserDrug::where('user_id', $user->id)->where('rxcui', $rxcui)->first();

        if (!$userDrug) {
            return response()->json(['message' => 'Drug not found in your list.'], 404);
        }

        $userDrug->delete();

        return response()->json(['message' => 'Drug removed from your list successfully.'], 200);
    }

    public function index()
    {
        $user = Auth::user();
        $userDrugs = $user->userDrugs;

        return response()->json($userDrugs);
    }

    private function getDrugDetailsFromRxNorm($rxcui)
    {
        $historyResponse = Http::get("{$this->rxnormApiBaseUrl}/rxcui/{$rxcui}/historystatus.json");
        $historyData = $historyResponse->json();

        $drugName = null;
        $ingredientBaseNames = [];
        $dosageForms = [];

        if (isset($historyData['rxcuiStatusHistory']['definitionalFeatures'])) {
            $definitionalFeatures = $historyData['rxcuiStatusHistory']['definitionalFeatures'];

            // Fetch drug name from the first conceptProperty if available
            if (isset($historyData['rxcuiStatusHistory']['conceptStatus']['minConcept']['name'])) {
                $drugName = $historyData['rxcuiStatusHistory']['conceptStatus']['minConcept']['name'];
            }

            // Fetch baseName under ingredientAndStrength
            if (isset($definitionalFeatures['ingredientAndStrength'])) {
                foreach ($definitionalFeatures['ingredientAndStrength'] as $ingredient) {
                    if (isset($ingredient['baseName'])) {
                        $ingredientBaseNames[] = $ingredient['baseName'];
                    }
                }
            }

            // Fetch doseFormGroupName from doseFormGroupConcept
            if (isset($definitionalFeatures['doseFormGroupConcept'])) {
                foreach ($definitionalFeatures['doseFormGroupConcept'] as $doseForm) {
                    if (isset($doseForm['doseFormGroupName'])) {
                        $dosageForms[] = $doseForm['doseFormGroupName'];
                    }
                }
            }
        }

        if ($drugName) {
            return [
                'drug_name' => $drugName,
                'ingredient_base_names' => array_unique($ingredientBaseNames),
                'dosage_forms' => array_unique($dosageForms),
            ];
        }

        return null;
    }
}
