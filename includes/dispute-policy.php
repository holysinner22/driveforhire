<?php
/**
 * DriveForHire - Dispute Rules & Regulations Policy Panel
 * Premium UI component to show disputes & rental policies for Customer & Owner panels.
 */
?>
<div class="dispute-rules-card card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden; background: #fff;">
    <div class="card-header border-0 d-flex align-items-center justify-content-between py-3" style="background: linear-gradient(135deg, #1a365d, #2b4c7e); color: #fff;">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-gavel text-warning" style="font-size: 1.25rem;"></i>
            <h5 class="mb-0 fw-bold" style="letter-spacing: 0.5px; color: #fff;">Rental & Dispute Rules & Regulations</h5>
        </div>
        <span class="badge text-uppercase px-3 py-2" style="background: rgba(212, 175, 55, 0.2); color: #d4af37; border: 1px solid rgba(212, 175, 55, 0.4); font-size: 0.75rem; border-radius: 30px; font-weight: 600;">Binding Policy</span>
    </div>
    <div class="card-body p-4" style="background: #fafbfc;">
        <p class="text-muted small mb-4">
            Below are the official terms, rules, and regulations governing payments, refunds, vehicle maintenance, fueling, repairs, and damages. All disputes opened on the platform are investigated and adjudicated by the administrators in accordance with these guidelines.
        </p>

        <div class="accordion border-0 shadow-none" id="policyAccordion">
            
            <!-- Item 1: Charges & Payments -->
            <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingCharges">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCharges" aria-expanded="false" aria-controls="collapseCharges" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-money-bill-wave text-secondary" style="width: 20px;"></i>
                        <span>1. Charges & Payment Schedules</span>
                    </button>
                </h2>
                <div id="collapseCharges" class="accordion-collapse collapse" aria-labelledby="headingCharges" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Fare Computations:</strong> Total fares are calculated using the base fare, duration of service (hourly or daily), travel distance, VIP category rates (25% surcharge), and applicable VAT (18%).</li>
                            <li><strong>Upfront Hold:</strong> Customers are required to submit full payment (or 50% upfront deposit for Vehicle-Only rentals) using verified bank transfer or cheque before resources are officially assigned.</li>
                            <li><strong>Platform Commission:</strong> DriveForHire retains a 10% platform service fee. The remaining 90% is allocated to the driver or vehicle owner via secure escrow.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Item 2: Escrow Hold & Release Flow -->
            <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingEscrow">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEscrow" aria-expanded="false" aria-controls="collapseEscrow" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-shield-halved text-secondary" style="width: 20px;"></i>
                        <span>2. Escrow Hold & Payout Release</span>
                    </button>
                </h2>
                <div id="collapseEscrow" class="accordion-collapse collapse" aria-labelledby="headingEscrow" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Automatic Holding:</strong> Once an administrator verifies a payment proof, funds are automatically locked in a secure escrow ledger.</li>
                            <li><strong>Release Conditions:</strong> Escrow payouts are eligible for release to the driver/owner 24 hours after a trip transitions to <span class="badge bg-success">Completed</span>.</li>
                            <li><strong>Dispute Freezing:</strong> If a customer files a dispute during the trip or within the 24-hour verification window, the escrow release is immediately frozen by the system and cannot be unlocked until the dispute is resolved.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Item 3: Cancelations & Refund Policy -->
            <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingRefunds">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRefunds" aria-expanded="false" aria-controls="collapseRefunds" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-rotate-left text-secondary" style="width: 20px;"></i>
                        <span>3. Cancelations & Refund Policy</span>
                    </button>
                </h2>
                <div id="collapseRefunds" class="accordion-collapse collapse" aria-labelledby="headingRefunds" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Early Cancelations:</strong> Bookings canceled 24 hours or more before the scheduled travel date are entitled to a full (100%) refund of the amount paid.</li>
                            <li><strong>Late Cancelations:</strong> Bookings canceled between 12 to 24 hours before travel are subject to a 50% cancelation penalty. Cancelations made less than 12 hours before travel are non-refundable.</li>
                            <li><strong>Dispute Refunds:</strong> If an administrator rules in favor of the customer due to operator default, the escrow transaction is set to <span class="badge bg-danger">Refunded</span> and returned to the customer's wallet or bank account.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Item 4: Fueling, Oil & Fluids -->
            <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingFuel">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFuel" aria-expanded="false" aria-controls="collapseFuel" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-gas-pump text-secondary" style="width: 20px;"></i>
                        <span>4. Fueling, Oil & Fluid Guidelines</span>
                    </button>
                </h2>
                <div id="collapseFuel" class="accordion-collapse collapse" aria-labelledby="headingFuel" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Driver+Vehicle Packages:</strong> Fuel and oil expenses are fully covered by the vehicle owner/driver. No additional fueling charges can be demanded from the customer during the trip, unless the route is extended beyond the initial booking destination.</li>
                            <li><strong>Vehicle-Only (Self-Drive):</strong> Vehicles are handed over with a full tank of fuel. The customer is required to return the vehicle with a full tank. If returned partially empty, a refueling fee matching the actual fuel cost plus a 15% surcharge will be deducted from the customer's payment.</li>
                            <li><strong>Oil & Fluids:</strong> Engine oil, brake fluid, and coolant are the sole responsibility of the vehicle owner. Customers must never top up fluids themselves unless authorized in writing by the owner.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Item 5: Maintenance & Mechanical Breakdowns -->
            <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingMaintenance">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMaintenance" aria-expanded="false" aria-controls="collapseMaintenance" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-wrench text-secondary" style="width: 20px;"></i>
                        <span>5. Vehicle Maintenance & Breakdowns</span>
                    </button>
                </h2>
                <div id="collapseMaintenance" class="accordion-collapse collapse" aria-labelledby="headingMaintenance" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Owner Responsibility:</strong> Vehicle owners must guarantee that all listed vehicles are mechanically sound, hold valid roadworthiness certificates, and undergo scheduled servicing (lubricants, tire tread checks, brake system diagnostics).</li>
                            <li><strong>Trip Breakdown:</strong> In the event of a mechanical breakdown during a booking, the driver or owner must arrange a comparable replacement vehicle within 2 hours.</li>
                            <li><strong>Failure to Replace:</strong> If the owner fails to provide a replacement within 2 hours, the customer is entitled to cancel the remainder of the booking and receive a pro-rated refund for the unutilized time.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Item 6: Damages, Accidents & Cleanliness Penalties -->
            <div class="accordion-item border-0 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                <h2 class="accordion-header" id="headingDamages">
                    <button class="accordion-button collapsed fw-bold d-flex align-items-center gap-2 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDamages" aria-expanded="false" aria-controls="collapseDamages" style="background: #fff; color: #1a365d; border-radius: 8px;">
                        <i class="fa-solid fa-car-burst text-secondary" style="width: 20px;"></i>
                        <span>6. Accident Liability, Damages & Cleanliness</span>
                    </button>
                </h2>
                <div id="collapseDamages" class="accordion-collapse collapse" aria-labelledby="headingDamages" data-bs-parent="#policyAccordion">
                    <div class="accordion-body bg-white text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                        <ul>
                            <li><strong>Accidents & Insurance:</strong> All vehicles are covered by commercial comprehensive insurance. In the event of an accident, the driver/customer must secure a police report immediately. If customer negligence/DUI is verified, the customer assumes full liability for all repair costs.</li>
                            <li><strong>Interior/Exterior Damages:</strong> Any physical or cosmetic damage to the vehicle during a rental (e.g. upholstery stains, broken plastic panels, scratched rims) will be evaluated by an approved garage, and the repair invoice will be charged directly to the customer.</li>
                            <li><strong>Excessive Dirt Penalty:</strong> If a vehicle is returned in an extremely untidy state (spills, trash, or smoke odors), a professional deep-cleaning penalty of 50,000 TZS will be applied and deducted from the security hold or paid separately.</li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
