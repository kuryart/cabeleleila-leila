<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('q')->toString();
        $active = $request->input('active');

        $services = Service::query()
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($active === '1', fn ($q) => $q->where('active', true))
            ->when($active === '0', fn ($q) => $q->where('active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/services/index', [
            'services' => $services,
            'filters' => ['q' => $search, 'active' => $active],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/services/form', [
            'service' => null,
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Service::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Serviço criado.']);

        return redirect()->route('admin.services.index');
    }

    public function edit(Service $service): Response
    {
        return Inertia::render('admin/services/form', [
            'service' => $service,
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Serviço atualizado.']);

        return redirect()->route('admin.services.index');
    }

    public function toggleActive(Service $service): RedirectResponse
    {
        $service->update(['active' => ! $service->active]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $service->active ? 'Serviço ativado.' : 'Serviço desativado.',
        ]);

        return back();
    }
}
