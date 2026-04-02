<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GroupController extends Controller
{
    /**
     * Faqat joriy universitetning guruhlari ro'yxatini qaytaradi
     */
    public function index()
    {
        $groups = Group::where('organization_id', Auth::user()->organization_id)
            ->with('supervisor:id,name') // Supervisor ismini ham qo'shib yuklaymiz
            ->get();

        return response()->json([
            'status' => true,
            'data' => $groups
        ]);
    }

    /**
     * Yangi guruh yaratish
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'supervisor_id' => 'required|exists:users,id',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'radius' => 'nullable|integer'
        ]);

        // Guruhni yaratishda avtomatik ravishda login qilgan adminning org_id sini biriktiramiz
        $group = Group::create([
            'organization_id' => Auth::user()->organization_id,
            'name' => $request->name,
            'supervisor_id' => $request->supervisor_id,
            'lat' => $request->lat,
            'lng' => $request->lng,
            'radius' => $request->radius ?? 100, // Standart 100 metr
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Guruh muvaffaqiyatli yaratildi',
            'data' => $group
        ], 201);
    }

    /**
     * Guruh ma'lumotlarini tahrirlash
     */
    public function update(Request $request, $id)
    {
        $group = Group::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'supervisor_id' => 'sometimes|required|exists:users,id',
            'lat' => 'sometimes|required|numeric',
            'lng' => 'sometimes|required|numeric',
            'radius' => 'sometimes|integer'
        ]);

        $group->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Guruh ma’lumotlari yangilandi',
            'data' => $group
        ]);
    }

    /**
     * Guruhni o'chirish
     */
    public function destroy($id)
    {
        $group = Group::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $group->delete();

        return response()->json([
            'status' => true,
            'message' => 'Guruh muvaffaqiyatli o‘chirildi'
        ]);
    }
}