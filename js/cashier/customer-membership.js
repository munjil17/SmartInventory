document.addEventListener("DOMContentLoaded", function () {
    const phoneInput = document.getElementById("customerPhoneInput");
    const searchBtn = document.getElementById("customerSearchBtn");
    const emptyState = document.getElementById("emptyState");
    const customerResult = document.getElementById("customerResult");
    const notFoundState = document.getElementById("notFoundState");

    const customerName = document.getElementById("customerName");
    const customerPhone = document.getElementById("customerPhone");
    const customerMembership = document.getElementById("customerMembership");
    const customerDiscount = document.getElementById("customerDiscount");
    const customerPoints = document.getElementById("customerPoints");
    const customerLastPurchase = document.getElementById("customerLastPurchase");
    const customerVisits = document.getElementById("customerVisits");
    const billingNote = document.getElementById("billingNote");
    const membershipBadge = document.getElementById("membershipBadge");

    const demoCustomers = {
        "01712345678": {
            name: "Karim Ahmed",
            phone: "01712345678",
            membership: "Gold",
            discount: "10%",
            points: "1240",
            lastPurchase: "2026-05-12",
            visits: "18",
            note: "Customer is eligible for member discount. Apply 10% discount before checkout.",
            badge: "Gold Member"
        },
        "01823456789": {
            name: "Fatima Begum",
            phone: "01823456789",
            membership: "Silver",
            discount: "5%",
            points: "480",
            lastPurchase: "2026-05-10",
            visits: "9",
            note: "Customer is eligible for 5% member discount during billing.",
            badge: "Silver Member"
        },
        "01934567890": {
            name: "Hasan Ali",
            phone: "01934567890",
            membership: "Regular",
            discount: "0%",
            points: "90",
            lastPurchase: "2026-04-29",
            visits: "3",
            note: "Customer has no active discount. Continue with standard billing.",
            badge: "Regular Customer"
        }
    };

    function hideAllStates() {
        emptyState.style.display = "none";
        customerResult.style.display = "none";
        notFoundState.style.display = "none";
    }

    function showCustomer(data) {
        customerName.textContent = data.name;
        customerPhone.textContent = data.phone;
        customerMembership.textContent = data.membership;
        customerDiscount.textContent = data.discount;
        customerPoints.textContent = data.points;
        customerLastPurchase.textContent = data.lastPurchase;
        customerVisits.textContent = data.visits;
        billingNote.textContent = data.note;
        membershipBadge.textContent = data.badge;

        hideAllStates();
        customerResult.style.display = "block";
    }

    function showNotFound() {
        hideAllStates();
        notFoundState.style.display = "block";
    }

    function handleSearch() {
        const value = phoneInput.value.trim();

        if (value === "") {
            hideAllStates();
            emptyState.style.display = "block";
            return;
        }

        if (demoCustomers[value]) {
            showCustomer(demoCustomers[value]);
        } else {
            showNotFound();
        }
    }

    if (searchBtn) {
        searchBtn.addEventListener("click", handleSearch);
    }

    if (phoneInput) {
        phoneInput.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                handleSearch();
            }
        });
    }
});