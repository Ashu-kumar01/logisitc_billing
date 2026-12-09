@extends('layouts.app')
@section('title', 'New Booking')
@section('page_title', 'Create Product Booking')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item active">New Booking</li>
@endsection

@section('content')
<form id="bookingForm" method="POST" action="{{ route('bookings.store') }}" data-loading>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

    <div class="row g-3">
        <div class="col-lg-8">
            <x-erp.card title="1. Vendor &amp; Pickup Details">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="booking_date" class="form-label fw-semibold small mb-1">Booking Date <span class="text-danger">*</span></label>
                        <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label for="vendor_id" class="form-label fw-semibold small mb-1">Vendor <span class="text-danger">*</span></label>
                        <select id="vendor_id" name="vendor_id" class="form-select form-select-sm" required>
                            <option value="">Select Vendor...</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" data-mobile="{{ $v->mobile }}" data-address="{{ $v->full_address }}" data-city="{{ $v->city_id }}"
                                    @selected(old('vendor_id', $selectedVendorId) == $v->id)>
                                    {{ $v->vendor_name }} ({{ $v->vendor_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="vendor_mobile" class="form-label fw-semibold small mb-1">Vendor Mobile <span class="text-danger">*</span></label>
                        <input type="text" id="vendor_mobile" name="vendor_mobile" value="{{ old('vendor_mobile') }}" class="form-control form-control-sm" required>
                    </div>

                    <div class="col-md-4">
                        <label for="pickup_city_id" class="form-label fw-semibold small mb-1">Pickup City <span class="text-danger">*</span></label>
                        <select id="pickup_city_id" name="pickup_city_id" class="form-select form-select-sm" required>
                            <option value="">Select Pickup City...</option>
                            @foreach($cities as $c)
                                <option value="{{ $c->id }}" @selected(old('pickup_city_id', $cities->firstWhere('name', 'Raipur')?->id) == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="pickup_location_id" class="form-label fw-semibold small mb-1">Pickup Hub (Optional)</label>
                        <select id="pickup_location_id" name="pickup_location_id" class="form-select form-select-sm">
                            <option value="">Custom Pickup Address</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" data-address="{{ $loc->full_address }}" data-city="{{ $loc->city_id }}">{{ $loc->location_name }} ({{ $loc->city?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="expected_dispatch_date" class="form-label fw-semibold small mb-1">Expected Dispatch</label>
                        <input type="date" id="expected_dispatch_date" name="expected_dispatch_date" value="{{ old('expected_dispatch_date', now()->toDateString()) }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-8">
                        <label for="pickup_address" class="form-label fw-semibold small mb-1">Pickup Address <span class="text-danger">*</span></label>
                        <input type="text" id="pickup_address" name="pickup_address" value="{{ old('pickup_address', 'Raipur Main Hub') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label for="expected_delivery_date" class="form-label fw-semibold small mb-1">Expected Delivery</label>
                        <input type="date" id="expected_delivery_date" name="expected_delivery_date" value="{{ old('expected_delivery_date', now()->addDays(2)->toDateString()) }}" class="form-control form-control-sm">
                    </div>
                </div>
            </x-erp.card>

            <!-- Multi-Destination Container -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">2. Destination Groups &amp; Products</h2>
                <button type="button" id="addDestinationBtn" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-circle me-1"></i> Add Another Destination
                </button>
            </div>

            <div id="destinationsContainer"></div>

            <x-erp.card title="3. Additional Charges &amp; Notes">
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Extra Charge Type</label>
                        <select name="charges[0][charge_type]" class="form-select form-select-sm">
                            <option value="loading">Loading Charge</option>
                            <option value="packaging">Packaging Charge</option>
                            <option value="handling">Handling Charge</option>
                            <option value="other">Other Charge</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Description</label>
                        <input type="text" name="charges[0][description]" class="form-control form-control-sm" placeholder="Optional charge description">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Amount (₹)</label>
                        <input type="number" step="0.01" min="0" id="extraChargeAmount" name="charges[0][amount]" value="0.00" class="form-control form-control-sm">
                    </div>
                </div>
                <div>
                    <label for="notes" class="form-label small fw-semibold mb-1">Booking Remarks / Instructions</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control form-control-sm">{{ old('notes') }}</textarea>
                </div>
            </x-erp.card>
        </div>

        <!-- Sticky Pricing Summary & Initial Collection -->
        <div class="col-lg-4">
            <div class="erp-card p-3 p-md-4 position-sticky" style="top:76px;">
                <h2 class="h6 fw-bold border-bottom pb-2 mb-3">Pricing &amp; Profit Breakdown</h2>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Total Quantity</span>
                    <span id="sumTotalQty" class="fw-semibold tabular-nums">0.00</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Vendor Freight Charges</span>
                    <span id="sumVendorSubtotal" class="fw-semibold tabular-nums">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Extra Charges</span>
                    <span id="sumExtraCharges" class="fw-semibold tabular-nums">₹0.00</span>
                </div>
                @if($gstEnabled)
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">GST ({{ $gstRate }}%)</span>
                    <span id="sumTax" class="fw-semibold tabular-nums">₹0.00</span>
                </div>
                @endif
                <div class="d-flex justify-content-between border-top pt-2 mb-3">
                    <span class="fw-bold">Total Vendor Bill</span>
                    <span id="sumVendorTotal" class="fw-bold fs-5 text-primary tabular-nums">₹0.00</span>
                </div>

                <div class="p-2 rounded-3 bg-light border mb-3 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Est. Transporter Cost</span>
                        <span id="sumTransporterCost" class="fw-semibold tabular-nums text-danger">₹0.00</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold">Est. Gross Profit</span>
                        <span id="sumGrossProfit" class="fw-bold tabular-nums text-success">₹0.00</span>
                    </div>
                </div>

                <div class="border-top pt-3 mb-3">
                    <div class="fw-semibold small mb-2">Optional Collection at Booking</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Amount Received (₹)</label>
                            <input type="number" step="0.01" min="0" name="initial_payment_amount" value="0.00" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Payment Mode</label>
                            <select name="initial_payment_mode" class="form-select form-select-sm">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cheque">Cheque</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <input type="text" name="initial_payment_reference" class="form-control form-control-sm" placeholder="Txn / Cheque Ref (if any)">
                        </div>
                    </div>
                </div>

                <div id="missingRateAlert" class="alert alert-warning small d-none">
                    <i class="bi bi-exclamation-triangle me-1"></i> One or more lines are missing master rates. Manual override with reason is required.
                </div>

                <div class="d-grid gap-2">
                    <x-erp.button variant="primary" icon="bi-check2-circle" class="justify-content-center py-2">Confirm &amp; Save Booking</x-erp.button>
                    <a href="{{ route('bookings.index') }}" class="btn btn-light border btn-sm">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cities = @json($cities);
    const products = @json($products);
    const units = @json($units);
    const canOverride = @json($canOverrideRate);
    const gstEnabled = @json($gstEnabled);
    const gstRate = parseFloat(@json($gstRate)) || 0;
    const rateApiUrl = @json(route('api.rates.calculate'));

    const container = document.getElementById('destinationsContainer');
    let destSeq = 0;

    // Auto-fill vendor details
    const vendorSel = document.getElementById('vendor_id');
    const vendorMobile = document.getElementById('vendor_mobile');
    const pickupAddr = document.getElementById('pickup_address');
    const syncVendor = () => {
        const opt = vendorSel.options[vendorSel.selectedIndex];
        if (opt && opt.value) {
            if (!vendorMobile.value || vendorMobile.dataset.auto === '1') {
                vendorMobile.value = opt.dataset.mobile || '';
                vendorMobile.dataset.auto = '1';
            }
            if (opt.dataset.address && (!pickupAddr.value || pickupAddr.dataset.auto === '1')) {
                pickupAddr.value = opt.dataset.address;
                pickupAddr.dataset.auto = '1';
            }
        }
    };
    vendorSel.addEventListener('change', () => {
        vendorMobile.dataset.auto = '1';
        syncVendor();
        recalcAllLines();
    });
    syncVendor();

    document.getElementById('pickup_city_id').addEventListener('change', recalcAllLines);
    document.getElementById('booking_date').addEventListener('change', recalcAllLines);
    document.getElementById('extraChargeAmount').addEventListener('input', updateTotals);

    function createDestinationBlock() {
        const dIdx = destSeq++;
        const card = document.createElement('div');
        card.className = 'erp-card mb-3 destination-block';
        card.dataset.destIndex = dIdx;

        const cityOpts = cities.map(c => `<option value="${c.id}">${c.name}</option>`).join('');

        card.innerHTML = `
            <div class="erp-card-header bg-light-subtle">
                <div class="fw-bold small text-primary"><i class="bi bi-geo-alt-fill me-1"></i> Destination Group #<span class="dest-num">${dIdx + 1}</span></div>
                <button type="button" class="btn btn-sm btn-outline-danger remove-dest-btn" title="Remove Destination"><i class="bi bi-trash"></i></button>
            </div>
            <div class="p-3">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Destination City <span class="text-danger">*</span></label>
                        <select name="destinations[${dIdx}][destination_city_id]" class="form-select form-select-sm dest-city" required>
                            <option value="">Select City...</option>
                            ${cityOpts}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Receiver Name <span class="text-danger">*</span></label>
                        <input type="text" name="destinations[${dIdx}][receiver_name]" class="form-control form-control-sm" required placeholder="Receiver / Consignee">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Receiver Mobile <span class="text-danger">*</span></label>
                        <input type="text" name="destinations[${dIdx}][receiver_mobile]" class="form-control form-control-sm" required placeholder="10-digit mobile">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Delivery Address <span class="text-danger">*</span></label>
                        <input type="text" name="destinations[${dIdx}][destination_address]" class="form-control form-control-sm" required placeholder="Full street / market / godown address">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-dark">Products for this Destination</span>
                    <button type="button" class="btn btn-sm btn-outline-primary add-item-btn"><i class="bi bi-plus me-1"></i> Add Product</button>
                </div>
                <div class="items-container"></div>
            </div>
        `;

        container.appendChild(card);

        card.querySelector('.remove-dest-btn').addEventListener('click', () => {
            if (container.querySelectorAll('.destination-block').length > 1) {
                card.remove();
                updateTotals();
            }
        });

        card.querySelector('.dest-city').addEventListener('change', () => {
            card.querySelectorAll('.item-row').forEach(r => lookupRateForRow(r, card));
        });

        card.querySelector('.add-item-btn').addEventListener('click', () => {
            addItemRow(card);
        });

        addItemRow(card);
    }

    let itemSeq = 0;
    function addItemRow(destCard) {
        const dIdx = destCard.dataset.destIndex;
        const iIdx = itemSeq++;
        const itemsWrap = destCard.querySelector('.items-container');

        const prodOpts = products.map(p => `<option value="${p.id}" data-unit="${p.unit_id}">${p.product_name} (${p.product_code})</option>`).join('');
        const unitOpts = units.map(u => `<option value="${u.id}">${u.name} (${u.short_code})</option>`).join('');
        const rateTypeOpts = ['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed']
            .map(rt => `<option value="${rt}">${rt.replace('_', ' ').toUpperCase()}</option>`).join('');

        const row = document.createElement('div');
        row.className = 'border rounded-3 p-2 mb-2 bg-light-subtle item-row';
        row.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Product <span class="text-danger">*</span></label>
                    <select name="destinations[${dIdx}][items][${iIdx}][product_id]" class="form-select form-select-sm item-product" required>
                        <option value="">Select Product...</option>
                        ${prodOpts}
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit <span class="text-danger">*</span></label>
                    <select name="destinations[${dIdx}][items][${iIdx}][unit_id]" class="form-select form-select-sm item-unit" required>
                        ${unitOpts}
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Quantity <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" min="0.001" name="destinations[${dIdx}][items][${iIdx}][quantity]" value="1" class="form-control form-control-sm item-qty" required>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Vendor / Transporter</div>
                    <div class="fw-semibold small tabular-nums line-preview">₹0.00 / ₹0.00</div>
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn" title="Remove"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
            <div class="rate-warning alert alert-warning py-1 px-2 small mt-2 mb-0 d-none"></div>
            <div class="mt-2 pt-2 border-top ${canOverride ? '' : 'd-none'}">
                <div class="form-check form-check-inline small">
                    <input class="form-check-input override-toggle" type="checkbox" id="ovr_${iIdx}">
                    <label class="form-check-label text-primary fw-semibold" for="ovr_${iIdx}">Manual Rate Override</label>
                </div>
                <div class="override-fields row g-2 mt-1 d-none">
                    <input type="hidden" name="destinations[${dIdx}][items][${iIdx}][is_vendor_rate_overridden]" value="0" class="ovr-v-flag">
                    <input type="hidden" name="destinations[${dIdx}][items][${iIdx}][is_transporter_rate_overridden]" value="0" class="ovr-t-flag">
                    <div class="col-md-3">
                        <label class="form-label small mb-0">Vendor Rate Type</label>
                        <select name="destinations[${dIdx}][items][${iIdx}][vendor_rate_type]" class="form-select form-select-sm ovr-v-type">${rateTypeOpts}</select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-0">Vendor Rate (₹)</label>
                        <input type="number" step="0.01" min="0" name="destinations[${dIdx}][items][${iIdx}][vendor_rate_amount]" value="0" class="form-control form-control-sm ovr-v-amt">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-0">Transporter Type</label>
                        <select name="destinations[${dIdx}][items][${iIdx}][transporter_rate_type]" class="form-select form-select-sm ovr-t-type">${rateTypeOpts}</select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-0">Transporter (₹)</label>
                        <input type="number" step="0.01" min="0" name="destinations[${dIdx}][items][${iIdx}][transporter_rate_amount]" value="0" class="form-control form-control-sm ovr-t-amt">
                    </div>
                    <div class="col-md-12">
                        <input type="text" name="destinations[${dIdx}][items][${iIdx}][override_reason]" class="form-control form-control-sm ovr-reason" placeholder="Required reason for manual rate override...">
                    </div>
                </div>
            </div>
        `;

        row.dataset.vendorCharge = '0';
        row.dataset.transporterCost = '0';
        row.dataset.missingRate = '0';

        itemsWrap.appendChild(row);

        const prodSel = row.querySelector('.item-product');
        const unitSel = row.querySelector('.item-unit');
        const qtyInp = row.querySelector('.item-qty');
        const ovrToggle = row.querySelector('.override-toggle');
        const ovrFields = row.querySelector('.override-fields');

        prodSel.addEventListener('change', () => {
            const opt = prodSel.options[prodSel.selectedIndex];
            if (opt && opt.dataset.unit) {
                unitSel.value = opt.dataset.unit;
            }
            lookupRateForRow(row, destCard);
        });
        unitSel.addEventListener('change', () => lookupRateForRow(row, destCard));
        qtyInp.addEventListener('input', () => lookupRateForRow(row, destCard));

        ovrToggle.addEventListener('change', () => {
            const on = ovrToggle.checked;
            ovrFields.classList.toggle('d-none', !on);
            row.querySelector('.ovr-v-flag').value = on ? '1' : '0';
            row.querySelector('.ovr-t-flag').value = on ? '1' : '0';
            recomputeOverrideRow(row);
        });

        row.querySelectorAll('.ovr-v-type, .ovr-v-amt, .ovr-t-type, .ovr-t-amt').forEach(el => {
            el.addEventListener('input', () => recomputeOverrideRow(row));
            el.addEventListener('change', () => recomputeOverrideRow(row));
        });

        row.querySelector('.remove-item-btn').addEventListener('click', () => {
            if (itemsWrap.querySelectorAll('.item-row').length > 1) {
                row.remove();
                updateTotals();
            }
        });
    }

    function recomputeOverrideRow(row) {
        if (!row.querySelector('.override-toggle').checked) {
            return;
        }
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const vType = row.querySelector('.ovr-v-type').value;
        const vAmt = parseFloat(row.querySelector('.ovr-v-amt').value) || 0;
        const tType = row.querySelector('.ovr-t-type').value;
        const tAmt = parseFloat(row.querySelector('.ovr-t-amt').value) || 0;

        const vCharge = (vType === 'fixed' || vType === 'per_trip') ? vAmt : qty * vAmt;
        const tCost = (tType === 'fixed' || tType === 'per_trip') ? tAmt : qty * tAmt;

        row.dataset.vendorCharge = vCharge.toFixed(2);
        row.dataset.transporterCost = tCost.toFixed(2);
        row.querySelector('.line-preview').textContent = `₹${vCharge.toFixed(2)} / ₹${tCost.toFixed(2)} (Manual)`;
        updateTotals();
    }

    async function lookupRateForRow(row, destCard) {
        if (row.querySelector('.override-toggle').checked) {
            recomputeOverrideRow(row);
            return;
        }

        const originId = document.getElementById('pickup_city_id').value;
        const destId = destCard.querySelector('.dest-city').value;
        const prodId = row.querySelector('.item-product').value;
        const unitId = row.querySelector('.item-unit').value;
        const qty = row.querySelector('.item-qty').value;
        const vendorId = document.getElementById('vendor_id').value;
        const bookingDate = document.getElementById('booking_date').value;

        if (!originId || !destId || !prodId || !unitId || !(parseFloat(qty) > 0)) {
            return;
        }

        const params = new URLSearchParams({
            origin_city_id: originId,
            destination_city_id: destId,
            product_id: prodId,
            unit_id: unitId,
            quantity: qty,
            booking_date: bookingDate || ''
        });
        if (vendorId) params.append('vendor_id', vendorId);

        try {
            const res = await fetch(`${rateApiUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            const warnEl = row.querySelector('.rate-warning');

            const vCharge = data.vendor_rate ? parseFloat(data.vendor_rate.calculated_charge) : 0;
            const tCost = data.transporter_rate ? parseFloat(data.transporter_rate.calculated_cost) : 0;

            row.dataset.vendorCharge = vCharge.toFixed(2);
            row.dataset.transporterCost = tCost.toFixed(2);

            if (data.warnings && data.warnings.length > 0) {
                warnEl.textContent = data.warnings.join(' ');
                warnEl.classList.remove('d-none');
                row.dataset.missingRate = '1';
                if (canOverride) {
                    const tog = row.querySelector('.override-toggle');
                    if (!tog.checked) {
                        tog.checked = true;
                        row.querySelector('.override-fields').classList.remove('d-none');
                        row.querySelector('.ovr-v-flag').value = '1';
                        row.querySelector('.ovr-t-flag').value = '1';
                        if (data.vendor_rate) {
                            row.querySelector('.ovr-v-type').value = data.vendor_rate.rate_type;
                            row.querySelector('.ovr-v-amt').value = data.vendor_rate.rate_amount;
                        }
                        if (data.transporter_rate) {
                            row.querySelector('.ovr-t-type').value = data.transporter_rate.rate_type;
                            row.querySelector('.ovr-t-amt').value = data.transporter_rate.rate_amount;
                        }
                    }
                }
            } else {
                warnEl.classList.add('d-none');
                row.dataset.missingRate = '0';
            }

            row.querySelector('.line-preview').textContent = `₹${vCharge.toFixed(2)} / ₹${tCost.toFixed(2)}`;
            updateTotals();
        } catch (e) {
            console.error('Rate calculation error', e);
        }
    }

    function recalcAllLines() {
        document.querySelectorAll('.destination-block').forEach(card => {
            card.querySelectorAll('.item-row').forEach(row => lookupRateForRow(row, card));
        });
    }

    function updateTotals() {
        let totalQty = 0;
        let vendorSub = 0;
        let transpCost = 0;
        let missing = false;

        document.querySelectorAll('.item-row').forEach(row => {
            totalQty += parseFloat(row.querySelector('.item-qty').value) || 0;
            vendorSub += parseFloat(row.dataset.vendorCharge) || 0;
            transpCost += parseFloat(row.dataset.transporterCost) || 0;
            if (row.dataset.missingRate === '1' && !row.querySelector('.override-toggle').checked) {
                missing = true;
            }
        });

        const extra = parseFloat(document.getElementById('extraChargeAmount').value) || 0;
        const taxable = vendorSub + extra;
        const tax = gstEnabled ? (taxable * gstRate) / 100 : 0;
        const grandVendor = taxable + tax;
        const profit = taxable - transpCost;

        document.getElementById('sumTotalQty').textContent = totalQty.toFixed(2);
        document.getElementById('sumVendorSubtotal').textContent = `₹${vendorSub.toFixed(2)}`;
        document.getElementById('sumExtraCharges').textContent = `₹${extra.toFixed(2)}`;
        if (gstEnabled && document.getElementById('sumTax')) {
            document.getElementById('sumTax').textContent = `₹${tax.toFixed(2)}`;
        }
        document.getElementById('sumVendorTotal').textContent = `₹${grandVendor.toFixed(2)}`;
        document.getElementById('sumTransporterCost').textContent = `₹${transpCost.toFixed(2)}`;
        document.getElementById('sumGrossProfit').textContent = `₹${profit.toFixed(2)}`;
        document.getElementById('missingRateAlert').classList.toggle('d-none', !missing);
    }

    document.getElementById('addDestinationBtn').addEventListener('click', createDestinationBlock);
    createDestinationBlock();
});
</script>
@endpush
@endsection
