<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $customers = $this->customerService->paginate($search);

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $customer = $this->customerService->create(
            name: $validated['name'],
            rawPhone: $validated['phone'],
            actor: $request->user(),
        );

        return redirect()->route('customers.show', $customer)
            ->with('success', "Pelanggan {$customer->name} berhasil didaftarkan.");
    }

    public function show(Customer $customer): View
    {
        $customer->load('creator:id,name');
        $orders = $customer->orders()->paginate(10);

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $orders,
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validated();

        $this->customerService->update(
            customer: $customer,
            name: $validated['name'],
            rawPhone: $validated['phone'],
            actor: $request->user(),
        );

        return redirect()->route('customers.show', $customer)
            ->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $results = $this->customerService->searchQuick($term);

        return response()->json([
            'data' => $results->map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'display_phone' => $c->display_phone,
            ]),
        ]);
    }
}
