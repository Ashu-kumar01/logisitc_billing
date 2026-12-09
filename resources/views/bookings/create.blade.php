@extends('layouts.app')
@section('title', 'New Booking')
@section('page_title', 'Create New Booking')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item active">New Booking</li>
@endsection

@section('content')
<div id="draftRecoveredBanner" class="alert alert-info d-none justify-content-between align-items-center mb-3 small">
    <span><i class="bi bi-cloud-check me-1"></i> Unsaved local booking draft found from your previous session.</span>
    <div class="d-flex gap-2">
        <button type="button" id="restoreDraftBtn" class="btn btn-sm btn-primary">Restore Notes/Fields</button>
        <button type="button" id="discardDraftBtn" class="btn btn-sm btn-light border">Dismiss</button>
    </div>
</div>

<!-- 5-Step Progress Indicator -->
<div class="erp-card p-3 mb-3">
    <div class="progress mb-3" style="height:6px;">
        <div id="wizardProgressBar" class="progress-bar bg-primary transition-all" style="width:20%;"></div>
    </div>
    <div class="row g-2 text-center small" id="wizardStepTabs">
        @foreach([1 => '1. Customer / Vendor', 2 => '2. Booking Details', 3 => '3. Additional Info', 4 => '4. Payment & Charges', 5 => '5. Review & Confirm'] as $stepNum => $stepLabel)
            <div class="col">
                <button type="button" class="btn btn-sm w-100 wizard-tab {{ $stepNum === 1 ? 'btn-primary fw-semibold' : 'btn-light border text-muted' }}" data-step="{{ $stepNum }}">
                    <span class="d-none d-md-inline">{{ $stepLabel }}</span>
                    <span class="d-md-none">Step {{ $stepNum }}</span>
                </button>
            </div>
        @endforeach
    </div>
</div>

<form id="bookingForm" method="POST" action="{{ route('bookings.store') }}" data-loading novalidate>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <input type="hidden" name="is_draft" id="isDraftInput" value="0">

    <!-- STEP 1: Customer / Vendor Details -->
    <div class="wizard-pane" data-step="1">
        <x-erp.card title="Step 1: Customer / Vendor &amp; Pickup Details">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="booking_date" class="form-label fw-semibold small mb-1">Booking Date <span class="text-danger">*</span></label>
                    <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="vendor_id" class="form-label fw-semibold small mb-1">Vendor / Customer <span class="text-danger">*</span></label>
                    <select id="vendor_id" name="vendor_id" class="form-select" required>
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
                    <input type="text" id="vendor_mobile" name="vendor_mobile" value="{{ old('vendor_mobile') }}" class="form-control" required placeholder="Auto-filled on vendor selection">
                </div>
                <div class="col-md-4">
                    <label for="pickup_city_id" class="form-label fw-semibold small mb-1">Pickup City <span class="text-danger">*</span></label>
                    <select id="pickup_city_id" name="pickup_city_id" class="form-select" required>
                        <option value="">Select Pickup City...</option>
                        @foreach($cities as $c)
                            <option value="{{ $c->id }}" @selected(old('pickup_city_id', $cities->firstWhere('name', 'Raipur')?->id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="pickup_location_id" class="form-label fw-semibold small mb-1">Pickup Hub (Optional)</label>
                    <select id="pickup_location_id" name="pickup_location_id" class="form-select">
                        <option value="">Custom Pickup Address</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" data-address="{{ $loc->full_address }}" data-city="{{ $loc->city_id }}">{{ $loc->location_name }} ({{ $loc->city?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="pickup_address" class="form-label fw-semibold small mb-1">Pickup Address <span class="text-danger">*</span></label>
                    <input type="text" id="pickup_address" name="pickup_address" value="{{ old('pickup_address', 'Main Transport Hub') }}" class="form-control" required>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary px-4 next-step-btn" data-next="2">Next: Booking Details <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
        </x-erp.card>
    </div>

    <!-- STEP 2: Booking Details (Destinations & Products) -->
    <div class="wizard-pane d-none" data-step="2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-0">Step 2: Destinations &amp; Product Items</h2>
                <div class="small text-muted">Rates calculate automatically per destination and product.</div>
            </div>
            <button type="button" id="addDestinationBtn" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-plus-circle me-1"></i> Add Another Destination
            </button>
        </div>

        <div id="destinationsContainer"></div>

        <div id="missingRateAlert" class="alert alert-warning small d-none">
            <i class="bi bi-exclamation-triangle me-1"></i> One or more lines are missing master rates. Authorized manual rate override with reason is required.
        </div>

        <div class="d-flex justify-content-between mt-3">
            <button type="button" class="btn btn-light border prev-step-btn" data-prev="1"><i class="bi bi-arrow-left me-1"></i> Previous</button>
            <button type="button" class="btn btn-primary px-4 next-step-btn" data-next="3">Next: Additional Info <i class="bi bi-arrow-right ms-1"></i></button>
        </div>
    </div>

    <!-- STEP 3: Additional Information -->
    <div class="wizard-pane d-none" data-step="3">
        <x-erp.card title="Step 3: Additional Schedule, Extra Charges &amp; Notes">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="expected_dispatch_date" class="form-label fw-semibold small mb-1">Expected Dispatch Date</label>
                    <input type="date" id="expected_dispatch_date" name="expected_dispatch_date" value="{{ old('expected_dispatch_date', now()->toDateString()) }}" class="form-control">
                </div>
                <div class="col-md-6">
                    <label for="expected_delivery_date" class="form-label fw-semibold small mb-1">Expected Delivery Date</label>
                    <input type="date" id="expected_delivery_date" name="expected_delivery_date" value="{{ old('expected_delivery_date', now()->addDays(2)->toDateString()) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small mb-1">Extra Charge Type</label>
                    <select name="charges[0][charge_type]" id="extraChargeType" class="form-select">
                        <option value="loading">Loading Charge</option>
                        <option value="packaging">Packaging Charge</option>
                        <option value="handling">Handling Charge</option>
                        <option value="other">Other Charge</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold small mb-1">Charge Description</label>
                    <input type="text" name="charges[0][description]" id="extraChargeDesc" class="form-control" placeholder="Optional charge description">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Extra Amount (₹)</label>
                    <input type="number" step="0.01" min="0" id="extraChargeAmount" name="charges[0][amount]" value="0.00" class="form-control">
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label fw-semibold small mb-1">Special Handling / Consignment Notes</label>
                    <textarea id="notes" name="notes" rows="3" class="form-control" placeholder="Fragile instructions, delivery timing, gate pass info...">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-light border prev-step-btn" data-prev="2"><i class="bi bi-arrow-left me-1"></i> Previous</button>
                <button type="button" class="btn btn-primary px-4 next-step-btn" data-next="4">Next: Payment &amp; Charges <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
        </x-erp.card>
    </div>

    <!-- STEP 4: Payment / Charges -->
    <div class="wizard-pane d-none" data-step="4">
        <div class="row g-3">
            <div class="col-lg-6">
                <x-erp.card title="Step 4: Pricing &amp; Margin Breakdown">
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
                        <span id="sumVendorTotal" class="fw-bold fs-4 text-primary tabular-nums">₹0.00</span>
                    </div>
                    <div class="p-3 rounded-3 bg-light border small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Est. Transporter Cost</span>
                            <span id="sumTransporterCost" class="fw-semibold tabular-nums text-danger">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold">Est. Gross Profit</span>
                            <span id="sumGrossProfit" class="fw-bold tabular-nums text-success">₹0.00</span>
                        </div>
                    </div>
                </x-erp.card>
            </div>

            <div class="col-lg-6">
                <x-erp.card title="Optional Advance / Collection at Booking">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Amount Received Now (₹)</label>
                            <input type="number" step="0.01" min="0" id="initialPayAmount" name="initial_payment_amount" value="0.00" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Payment Mode</label>
                            <select name="initial_payment_mode" id="initialPayMode" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cheque">Cheque</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Transaction / Cheque Reference</label>
                            <input type="text" name="initial_payment_reference" id="initialPayRef" class="form-control" placeholder="Optional UTR / Cheque number">
                        </div>
                    </div>
                </x-erp.card>
            </div>
        </div>
        <div class="d-flex justify-content-between mt-3">
            <button type="button" class="btn btn-light border prev-step-btn" data-prev="3"><i class="bi bi-arrow-left me-1"></i> Previous</button>
            <button type="button" class="btn btn-primary px-4 next-step-btn" data-next="5">Next: Review &amp; Confirm <i class="bi bi-arrow-right ms-1"></i></button>
        </div>
    </div>

    <!-- STEP 5: Review & Confirm -->
    <div class="wizard-pane d-none" data-step="5">
        <x-erp.card title="Step 5: Review &amp; Confirm Booking">
            <div id="reviewSummaryContent" class="mb-4"></div>

            <div class="d-flex flex-wrap justify-content-between gap-2 pt-3 border-top">
                <button type="button" class="btn btn-light border prev-step-btn" data-prev="4"><i class="bi bi-arrow-left me-1"></i> Back to Edit</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" id="saveDraftBtn" data-no-loading class="btn btn-outline-secondary">
                        <i class="bi bi-file-earmark me-1"></i> Save as Draft
                    </button>
                    <button type="submit" id="confirmBookingBtn" class="btn btn-success px-4">
                        <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Save Booking
                    </button>
                </div>
            </div>
        </x-erp.card>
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
    const panes = document.querySelectorAll('.wizard-pane');
    const tabs = document.querySelectorAll('.wizard-tab');
    const progressBar = document.getElementById('wizardProgressBar');
    let currentStep = 1;
    let destSeq = 0;

    function goToStep(step) {
        if (step > currentStep && !validateStep(currentStep)) {
            return;
        }
        currentStep = step;
        panes.forEach(p => p.classList.toggle('d-none', parseInt(p.dataset.step) !== step));
        tabs.forEach(t => {
            const s = parseInt(t.dataset.step);
            t.className = 'btn btn-sm w-100 wizard-tab ' + (s === step ? 'btn-primary fw-semibold' : (s < step ? 'btn-success-subtle text-success border' : 'btn-light border text-muted'));
        });
        progressBar.style.width = (step * 20) + '%';
        if (step === 5) renderReviewSummary();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateStep(step) {
        const pane = document.querySelector(`.wizard-pane[data-step="${step}"]`);
        const inputs = pane.querySelectorAll('input[required], select[required], textarea[required]');
        for (const inp of inputs) {
            if (!inp.checkValidity()) {
                inp.reportValidity();
                return false;
            }
        }
        return true;
    }

    document.querySelectorAll('.next-step-btn').forEach(b => b.addEventListener('click', () => goToStep(parseInt(b.dataset.next))));
    document.querySelectorAll('.prev-step-btn').forEach(b => b.addEventListener('click', () => goToStep(parseInt(b.dataset.prev))));
    tabs.forEach(t => t.addEventListener('click', () => {
        const target = parseInt(t.dataset.step);
        if (target <= currentStep || validateStep(currentStep)) goToStep(target);
    }));

    document.getElementById('saveDraftBtn').addEventListener('click', () => {
        document.getElementById('isDraftInput').value = '1';
    });
    document.getElementById('confirmBookingBtn').addEventListener('click', () => {
        document.getElementById('isDraftInput').value = '0';
    });
    document.getElementById('bookingForm').addEventListener('submit', (e) => {
        for (let s = 1; s <= 4; s++) {
            const pane = document.querySelector(`.wizard-pane[data-step="${s}"]`);
            const inputs = pane.querySelectorAll('input, select, textarea');
            for (const inp of inputs) {
                if (!inp.checkValidity()) {
                    e.preventDefault();
                    currentStep = s;
                    panes.forEach(p => p.classList.toggle('d-none', parseInt(p.dataset.step) !== s));
                    tabs.forEach(t => {
                        const ts = parseInt(t.dataset.step);
                        t.className = 'btn btn-sm w-100 wizard-tab ' + (ts === s ? 'btn-primary fw-semibold' : (ts < s ? 'btn-success-subtle text-success border' : 'btn-light border text-muted'));
                    });
                    progressBar.style.width = (s * 20) + '%';
                    inp.reportValidity();
                    return;
                }
            }
        }
        localStorage.removeItem('erp_booking_draft_notes');
    });

    // Local draft persistence for quick resume
    const notesEl = document.getElementById('notes');
    const savedNotes = localStorage.getItem('erp_booking_draft_notes');
    if (savedNotes && !notesEl.value) {
        const banner = document.getElementById('draftRecoveredBanner');
        banner.classList.remove('d-none');
        banner.classList.add('d-flex');
        document.getElementById('restoreDraftBtn').addEventListener('click', () => {
            notesEl.value = savedNotes;
            banner.classList.add('d-none');
        });
        document.getElementById('discardDraftBtn').addEventListener('click', () => {
            localStorage.removeItem('erp_booking_draft_notes');
            banner.classList.add('d-none');
        });
    }
    notesEl.addEventListener('input', () => localStorage.setItem('erp_booking_draft_notes', notesEl.value));

    // Auto-fill vendor & pickup hub details
    const vendorSel = document.getElementById('vendor_id');
    const vendorMobile = document.getElementById('vendor_mobile');
    const pickupAddr = document.getElementById('pickup_address');
    const pickupLocSel = document.getElementById('pickup_location_id');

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
    pickupLocSel.addEventListener('change', () => {
        const opt = pickupLocSel.options[pickupLocSel.selectedIndex];
        if (opt && opt.dataset.address) pickupAddr.value = opt.dataset.address;
        if (opt && opt.dataset.city) {
            document.getElementById('pickup_city_id').value = opt.dataset.city;
            recalcAllLines();
        }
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
                        <input type="text" name="destinations[${dIdx}][receiver_name]" class="form-control form-control-sm dest-receiver" required placeholder="Receiver / Consignee">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Receiver Mobile <span class="text-danger">*</span></label>
                        <input type="text" name="destinations[${dIdx}][receiver_mobile]" class="form-control form-control-sm dest-mobile" required placeholder="10-digit mobile">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Delivery Address <span class="text-danger">*</span></label>
                        <input type="text" name="destinations[${dIdx}][destination_address]" class="form-control form-control-sm dest-addr" required placeholder="Full street / market / godown address">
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

        card.querySelector('.add-item-btn').addEventListener('click', () => addItemRow(card));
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
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold mb-1">Product <span class="text-danger">*</span></label>
                    <select name="destinations[${dIdx}][items][${iIdx}][product_id]" class="form-select form-select-sm item-product" required>
                        <option value="">Select Product...</option>
                        ${prodOpts}
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit <span class="text-danger">*</span></label>
                    <select name="destinations[${dIdx}][items][${iIdx}][unit_id]" class="form-select form-select-sm item-unit" required>
                        ${unitOpts}
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Quantity <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" min="0.001" name="destinations[${dIdx}][items][${iIdx}][quantity]" value="1" class="form-control form-control-sm item-qty" required>
                </div>
                <div class="col-9 col-md-3">
                    <div class="small text-muted">Vendor / Transporter</div>
                    <div class="fw-semibold small tabular-nums line-preview">₹0.00 / ₹0.00</div>
                </div>
                <div class="col-3 col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn w-100 w-md-auto" title="Remove"><i class="bi bi-x-lg"></i></button>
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
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-0">Vendor Rate Type</label>
                        <select name="destinations[${dIdx}][items][${iIdx}][vendor_rate_type]" class="form-select form-select-sm ovr-v-type">${rateTypeOpts}</select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-0">Vendor Rate (₹)</label>
                        <input type="number" step="0.01" min="0" name="destinations[${dIdx}][items][${iIdx}][vendor_rate_amount]" value="0" class="form-control form-control-sm ovr-v-amt">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-0">Transporter Type</label>
                        <select name="destinations[${dIdx}][items][${iIdx}][transporter_rate_type]" class="form-select form-select-sm ovr-t-type">${rateTypeOpts}</select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-0">Transporter (₹)</label>
                        <input type="number" step="0.01" min="0" name="destinations[${dIdx}][items][${iIdx}][transporter_rate_amount]" value="0" class="form-control form-control-sm ovr-t-amt">
                    </div>
                    <div class="col-12">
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
            if (opt && opt.dataset.unit) unitSel.value = opt.dataset.unit;
            lookupRateForRow(row, destCard);
        });
        unitSel.addEventListener('change', () => lookupRateForRow(row, destCard));
        qtyInp.addEventListener('input', () => lookupRateForRow(row, destCard));

        ovrToggle.addEventListener('change', () => {
            const on = ovrToggle.checked;
            ovrFields.classList.toggle('d-none', !on);
            row.querySelector('.ovr-v-flag').value = on ? '1' : '0';
            row.querySelector('.ovr-t-flag').value = on ? '1' : '0';
            row.querySelector('.ovr-reason').required = on;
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
        if (!row.querySelector('.override-toggle').checked) return;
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

        if (!originId || !destId || !prodId || !unitId || !(parseFloat(qty) > 0)) return;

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
            const res = await fetch(`${rateApiUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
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
                        row.querySelector('.ovr-reason').required = true;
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
        let totalQty = 0, vendorSub = 0, transpCost = 0, missing = false;
        document.querySelectorAll('.item-row').forEach(row => {
            totalQty += parseFloat(row.querySelector('.item-qty').value) || 0;
            vendorSub += parseFloat(row.dataset.vendorCharge) || 0;
            transpCost += parseFloat(row.dataset.transporterCost) || 0;
            if (row.dataset.missingRate === '1' && !row.querySelector('.override-toggle').checked) missing = true;
        });

        const extra = parseFloat(document.getElementById('extraChargeAmount').value) || 0;
        const taxable = vendorSub + extra;
        const tax = gstEnabled ? (taxable * gstRate) / 100 : 0;
        const grandVendor = taxable + tax;
        const profit = taxable - transpCost;

        document.getElementById('sumTotalQty').textContent = totalQty.toFixed(2);
        document.getElementById('sumVendorSubtotal').textContent = `₹${vendorSub.toFixed(2)}`;
        document.getElementById('sumExtraCharges').textContent = `₹${extra.toFixed(2)}`;
        if (gstEnabled && document.getElementById('sumTax')) document.getElementById('sumTax').textContent = `₹${tax.toFixed(2)}`;
        document.getElementById('sumVendorTotal').textContent = `₹${grandVendor.toFixed(2)}`;
        document.getElementById('sumTransporterCost').textContent = `₹${transpCost.toFixed(2)}`;
        document.getElementById('sumGrossProfit').textContent = `₹${profit.toFixed(2)}`;
        document.getElementById('missingRateAlert').classList.toggle('d-none', !missing);
    }

    function renderReviewSummary() {
        const vOpt = vendorSel.options[vendorSel.selectedIndex];
        const pOpt = document.getElementById('pickup_city_id').selectedOptions[0];
        let destHtml = '';
        document.querySelectorAll('.destination-block').forEach((card, i) => {
            const cOpt = card.querySelector('.dest-city').selectedOptions[0];
            const rec = card.querySelector('.dest-receiver').value;
            const mob = card.querySelector('.dest-mobile').value;
            let itemsList = '';
            card.querySelectorAll('.item-row').forEach(r => {
                const pr = r.querySelector('.item-product').selectedOptions[0]?.textContent || 'Product';
                const qt = r.querySelector('.item-qty').value;
                itemsList += `<li>${pr} — Qty: <strong>${qt}</strong> (${r.querySelector('.line-preview').textContent})</li>`;
            });
            destHtml += `<div class="border rounded-3 p-2 mb-2 bg-light small">
                <div class="fw-bold">Destination #${i + 1}: ${cOpt?.textContent || ''} · Receiver: ${rec} (${mob})</div>
                <ul class="mb-0 mt-1">${itemsList}</ul>
            </div>`;
        });

        document.getElementById('reviewSummaryContent').innerHTML = `
            <div class="row g-3 small mb-3">
                <div class="col-md-6 p-3 rounded-3 bg-light border">
                    <div class="text-muted fw-bold text-uppercase mb-1">Vendor &amp; Pickup</div>
                    <div class="fw-bold">${vOpt?.textContent || ''} (${vendorMobile.value})</div>
                    <div>${pOpt?.textContent || ''} — ${pickupAddr.value}</div>
                    <div>Date: ${document.getElementById('booking_date').value}</div>
                </div>
                <div class="col-md-6 p-3 rounded-3 bg-primary-subtle bg-opacity-25 border">
                    <div class="text-muted fw-bold text-uppercase mb-1">Totals &amp; Payment</div>
                    <div>Total Vendor Bill: <strong class="fs-6 text-primary">${document.getElementById('sumVendorTotal').textContent}</strong></div>
                    <div>Est. Transporter Cost: <strong class="text-danger">${document.getElementById('sumTransporterCost').textContent}</strong></div>
                    <div>Est. Gross Profit: <strong class="text-success">${document.getElementById('sumGrossProfit').textContent}</strong></div>
                    <div>Advance Paid Now: <strong>₹${(parseFloat(document.getElementById('initialPayAmount').value) || 0).toFixed(2)}</strong></div>
                </div>
            </div>
            ${destHtml}
        `;
    }

    document.getElementById('addDestinationBtn').addEventListener('click', createDestinationBlock);
    createDestinationBlock();
});
</script>
@endpush
@endsection
