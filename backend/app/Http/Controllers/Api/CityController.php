<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function index()
    {
        return response()->json(City::orderBy('name')->paginate(999));
    }

    public function store(Request $_request)
    {
        $record = City::create($_request->validate(
            ['name' => 'required|string|max:100|unique:cities,name', 'status' => 'nullable|string|max:20'],
            ['name.unique' => 'This city already exists.']
        ));

        return response()->json($record, 201);
    }

    public function show(City $city)
    {
        return response()->json($city);
    }

    public function update(Request $_request, City $city)
    {
        $city->update($_request->validate(
            ['name' => 'sometimes|required|string|max:100|unique:cities,name,' . $city->id, 'status' => 'nullable|string|max:20'],
            ['name.unique' => 'This city already exists.']
        ));

        return response()->json($city->fresh());
    }

    public function destroy(City $city)
    {
        $city->delete();

        return response()->json(['message' => 'City deleted successfully']);
    }
}
