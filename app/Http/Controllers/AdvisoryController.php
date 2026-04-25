<?php

namespace App\Http\Controllers;

use App\Models\Advisory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdvisoryController extends Controller
{
    public function index(): Response
    {
        $advisories = Advisory::with('poster')
            ->where('is_active', true)
            ->latest()
            ->paginate(15);

        $advisories->through(fn (Advisory $a) => [
            'id'         => $a->id,
            'title'      => $a->title,
            'content'    => $a->content,
            'is_active'  => $a->is_active,
            'created_at' => $a->created_at->format('M j, Y'),
            'poster'     => $a->poster ? ['id' => $a->poster->id, 'name' => $a->poster->name] : null,
        ]);

        return Inertia::render('Advisories/Index', [
            'advisories' => $advisories,
        ]);
    }

    public function show(Advisory $advisory): Response
    {
        $advisory->load('poster');

        return Inertia::render('Advisories/Show', [
            'advisory' => [
                'id'         => $advisory->id,
                'title'      => $advisory->title,
                'content'    => $advisory->content,
                'is_active'  => $advisory->is_active,
                'created_at' => $advisory->created_at->format('M d, Y g:i A'),
                'updated_at' => $advisory->updated_at->format('M d, Y g:i A'),
                'poster'     => $advisory->poster ? ['id' => $advisory->poster->id, 'name' => $advisory->poster->name] : null,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Advisories/CreateEdit', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:255'],
            'content'   => ['required', 'string'],
            'is_active' => ['boolean'],
        ]);

        $advisory = Advisory::create([
            ...$data,
            'posted_by' => $request->user()->id,
            'is_active' => $data['is_active'] ?? true,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($advisory)
            ->log("Advisory \"{$advisory->title}\" posted");

        return redirect()->route('advisories.index')
            ->with('success', "Advisory \"{$advisory->title}\" has been posted.");
    }

    public function edit(Advisory $advisory): Response
    {
        return Inertia::render('Advisories/CreateEdit', [
            'mode'     => 'edit',
            'advisory' => [
                'id'        => $advisory->id,
                'title'     => $advisory->title,
                'content'   => $advisory->content,
                'is_active' => $advisory->is_active,
            ],
        ]);
    }

    public function update(Request $request, Advisory $advisory): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:255'],
            'content'   => ['required', 'string'],
            'is_active' => ['boolean'],
        ]);

        $advisory->update($data);

        activity()
            ->causedBy($request->user())
            ->performedOn($advisory)
            ->log("Advisory \"{$advisory->title}\" updated");

        return redirect()->route('advisories.index')
            ->with('success', "Advisory \"{$advisory->title}\" has been updated.");
    }

    public function destroy(Advisory $advisory): RedirectResponse
    {
        $title = $advisory->title;
        $advisory->delete();

        activity()
            ->causedBy(request()->user())
            ->log("Advisory \"{$title}\" deleted");

        return redirect()->route('advisories.index')
            ->with('success', "Advisory \"{$title}\" has been deleted.");
    }
}
