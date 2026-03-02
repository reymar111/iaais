<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('AcademicPeriods/Index');
    }

    public function create(): Response
    {
        return Inertia::render('AcademicPeriods/Create');
    }

    public function store(): never
    {
        abort(501, 'Not implemented yet.');
    }

    public function show(AcademicPeriod $academicPeriod): Response
    {
        return Inertia::render('AcademicPeriods/Show', ['academicPeriod' => $academicPeriod]);
    }

    public function edit(AcademicPeriod $academicPeriod): Response
    {
        return Inertia::render('AcademicPeriods/Edit', ['academicPeriod' => $academicPeriod]);
    }

    public function update(AcademicPeriod $academicPeriod): never
    {
        abort(501, 'Not implemented yet.');
    }

    public function destroy(AcademicPeriod $academicPeriod): never
    {
        abort(501, 'Not implemented yet.');
    }
}
