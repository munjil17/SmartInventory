document.addEventListener("DOMContentLoaded", function () {
    const supplierSearch = document.getElementById("supplierSearch");
    const cityFilter = document.getElementById("cityFilter");
    const statusFilter = document.getElementById("statusFilter");
    const tableBody = document.getElementById("supplierTableBody");

    function filterSuppliers() {
        if (!tableBody) return;

        const searchValue = supplierSearch ? supplierSearch.value.toLowerCase().trim() : "";
        const cityValue = cityFilter ? cityFilter.value.toLowerCase() : "all";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowCity = row.getAttribute("data-city") || "";
            const rowStatus = row.getAttribute("data-status") || "";

            const matchesSearch = rowText.includes(searchValue);
            const matchesCity = cityValue === "all" || rowCity === cityValue;
            const matchesStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchesSearch && matchesCity && matchesStatus) ? "" : "none";
        });
    }

    if (supplierSearch) {
        supplierSearch.addEventListener("input", filterSuppliers);
    }

    if (cityFilter) {
        cityFilter.addEventListener("change", filterSuppliers);
    }

    if (statusFilter) {
        statusFilter.addEventListener("change", filterSuppliers);
    }

    /* Custom Select JS */
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.custom-select').forEach(function(cs) {
            if (!cs.contains(e.target)) cs.classList.remove('open');
        });
    });

    document.querySelectorAll('.custom-select-trigger').forEach(function(trigger) {
        trigger.addEventListener('click', function() {
            var parent = this.closest('.custom-select');
            var wasOpen = parent.classList.contains('open');
            document.querySelectorAll('.custom-select').forEach(function(cs) { cs.classList.remove('open'); });
            if (!wasOpen) parent.classList.add('open');
        });
    });

    document.querySelectorAll('.custom-select-option').forEach(function(opt) {
        opt.addEventListener('click', function() {
            var cs = this.closest('.custom-select');
            var span = cs.querySelector('.custom-select-trigger span');
            var hidden = cs.querySelector('input[type="hidden"]');
            cs.querySelectorAll('.custom-select-option').forEach(function(o) { o.classList.remove('selected'); });
            this.classList.add('selected');
            hidden.value = this.getAttribute('data-value');
            span.textContent = this.textContent.trim();
            cs.classList.remove('open');
            hidden.dispatchEvent(new Event('change'));
        });
    });
});