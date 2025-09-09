<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    public function index()
    {
        $designations = Designation::orderBy('title')->paginate(10);
        return view('admin.designations.index', compact('designations'));
    }

    public function create()
    {
        return view('admin.designations.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|unique:designations,title|string|max:100',
            'description' => 'nullable|string',
            'grade' => 'required|integer|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        // Set default values if not provided
        $validated['is_active'] = $request->has('is_active');
        $validated['name'] = $validated['title']; // For backward compatibility

        Designation::create($validated);

        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation created successfully');
    }

    public function edit(Designation $designation)
    {
        return view('admin.designations.edit', compact('designation'));
    }

    public function update(Request $request, Designation $designation)
    {
        $validated = $request->validate([
            'title' => 'required|unique:designations,title,' . $designation->id . '|string|max:100',
            'description' => 'nullable|string',
            'grade' => 'required|integer|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        // Set is_active based on checkbox
        $validated['is_active'] = $request->has('is_active');
        $validated['name'] = $validated['title']; // For backward compatibility

        $designation->update($validated);

        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation updated successfully');
    }

    public function destroy(Designation $designation)
    {
        $designation->delete();
        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation deleted successfully');
    }
}
