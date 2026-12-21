<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\CustomerAddressStoreRequest;
use App\Http\Requests\Management\CustomerUpsertRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Support\DateValueFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $type = $request->string('type')->toString();

        $customers = Customer::query()
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"))
            ->when($type !== '' && $type !== 'all', fn ($query) => $query->where('type', $type))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $customers->setCollection(
            $customers->getCollection()->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'type' => $customer->type,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'country' => $customer->country,
                'consent_at' => DateValueFormatter::toIso8601String($customer->consent_at),
                'created_at' => DateValueFormatter::toIso8601String($customer->created_at),
            ]),
        );

        return Inertia::render('management/Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
        ]);
    }

    public function show(Customer $customer): Response
    {
        $customer->load([
            'addresses',
            'consents',
            'customerNotes.author:id,name',
        ]);

        return Inertia::render('management/Customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'type' => $customer->type,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'country' => $customer->country,
                'notes' => $customer->notes,
                'consent_at' => DateValueFormatter::toIso8601String($customer->consent_at),
                'created_at' => DateValueFormatter::toIso8601String($customer->created_at),
                'updated_at' => DateValueFormatter::toIso8601String($customer->updated_at),
                'addresses' => $customer->addresses
                    ->sortByDesc(fn ($address) => $address->is_default_shipping)
                    ->values()
                    ->map(fn ($address): array => [
                        'id' => $address->id,
                        'label' => $address->label,
                        'recipient_name' => $address->recipient_name,
                        'phone' => $address->phone,
                        'country' => $address->country,
                        'state' => $address->state,
                        'city' => $address->city,
                        'address_line_1' => $address->address_line_1,
                        'address_line_2' => $address->address_line_2,
                        'postal_code' => $address->postal_code,
                        'is_default_billing' => $address->is_default_billing,
                        'is_default_shipping' => $address->is_default_shipping,
                    ]),
                'consents' => $customer->consents
                    ->sortByDesc('consented_at')
                    ->values()
                    ->map(fn ($consent): array => [
                        'id' => $consent->id,
                        'consent_type' => $consent->consent_type,
                        'consent_given' => $consent->consent_given,
                        'consented_at' => DateValueFormatter::toIso8601String($consent->consented_at),
                        'expires_at' => DateValueFormatter::toIso8601String($consent->expires_at),
                        'source' => $consent->source,
                        'notes' => $consent->notes,
                    ]),
                'customer_notes' => $customer->customerNotes
                    ->sortByDesc('noted_at')
                    ->values()
                    ->map(fn ($note): array => [
                        'id' => $note->id,
                        'note' => $note->note,
                        'noted_at' => DateValueFormatter::toIso8601String($note->noted_at ?? $note->created_at),
                        'author_name' => $note->author?->name,
                    ]),
            ],
        ]);
    }

    public function store(CustomerUpsertRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        unset($validated['redirect_to']);

        $customer = Customer::query()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer created.')]);

        return to_route('customers.show', $customer);
    }

    public function update(CustomerUpsertRequest $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validated();
        $redirectTo = $request->string('redirect_to')->toString();

        unset($validated['redirect_to']);

        $customer->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer updated.')]);

        if ($redirectTo !== '') {
            return redirect()->to($redirectTo);
        }

        return redirect()->back(302, [], route('customers.index'));
    }

    public function storeAddress(CustomerAddressStoreRequest $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($customer, $validated): void {
            if (($validated['is_default_billing'] ?? false) === true) {
                $customer->addresses()->update(['is_default_billing' => false]);
            }

            if (($validated['is_default_shipping'] ?? false) === true) {
                $customer->addresses()->update(['is_default_shipping' => false]);
            }

            $customer->addresses()->create($validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer address added.')]);

        return to_route('customers.show', $customer);
    }

    public function updateAddress(CustomerAddressStoreRequest $request, Customer $customer, CustomerAddress $address): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($customer, $address, $validated): void {
            if (($validated['is_default_billing'] ?? false) === true) {
                $customer->addresses()->where('id', '!=', $address->id)->update(['is_default_billing' => false]);
            }

            if (($validated['is_default_shipping'] ?? false) === true) {
                $customer->addresses()->where('id', '!=', $address->id)->update(['is_default_shipping' => false]);
            }

            $address->update($validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer address updated.')]);

        return to_route('customers.show', $customer);
    }

    public function destroyAddress(Customer $customer, CustomerAddress $address): RedirectResponse
    {
        $address->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer address deleted.')]);

        return to_route('customers.show', $customer);
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer deleted.')]);

        return to_route('customers.index');
    }
}
