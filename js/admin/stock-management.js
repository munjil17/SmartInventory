document.addEventListener("DOMContentLoaded", function () {
    // 1. Premium Select UI initialization
    document.querySelectorAll('select.toolbar-select').forEach(function(select) {
        select.style.display = 'none';
        
        let wrapper = document.createElement('div');
        wrapper.className = 'custom-select-wrapper';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        
        let ui = document.createElement('div');
        ui.className = 'custom-select-ui';
        
        let trigger = document.createElement('div');
        trigger.className = 'custom-select-trigger';
        let triggerText = document.createElement('span');
        triggerText.textContent = select.options[select.selectedIndex]?.text || 'Select...';
        trigger.appendChild(triggerText);
        
        let icon = document.createElement('i');
        icon.className = 'bi bi-chevron-down';
        trigger.appendChild(icon);
        
        ui.appendChild(trigger);
        
        let menu = document.createElement('div');
        menu.className = 'custom-select-menu';
        
        Array.from(select.options).forEach(function(option, index) {
            let item = document.createElement('div');
            item.className = 'custom-select-option';
            if(option.selected) item.classList.add('selected');
            item.textContent = option.text;
            item.dataset.value = option.value;
            
            item.addEventListener('click', function(e) {
                e.stopPropagation();
                
                menu.querySelectorAll('.custom-select-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                
                triggerText.textContent = this.textContent;
                select.selectedIndex = index;
                
                // Dispatch change event to trigger filter
                select.dispatchEvent(new Event('change'));
                
                ui.classList.remove('open');
            });
            
            menu.appendChild(item);
        });
        
        ui.appendChild(menu);
        wrapper.appendChild(ui);
        
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            document.querySelectorAll('.custom-select-ui').forEach(function(otherUi) {
                if (otherUi !== ui) otherUi.classList.remove('open');
            });
            ui.classList.toggle('open');
        });
    });
    
    document.addEventListener('click', function() {
        document.querySelectorAll('.custom-select-ui').forEach(function(ui) {
            ui.classList.remove('open');
        });
    });

        // 2. Table Filter Logic function
    function setupFilter(searchInputId, statusFilterId, tableBodyId) {
        const searchInput = document.getElementById(searchInputId);
        const statusFilter = document.getElementById(statusFilterId);
        const tableBody = document.getElementById(tableBodyId);

        if (!tableBody) return;

        function filterRows() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";

            const rows = tableBody.querySelectorAll("tr");

            rows.forEach(function (row) {
                // If it's a "no data" row, ignore filter
                if(row.querySelector('td') && row.querySelector('td').colSpan > 1) return;
                
                const rowText = row.innerText.toLowerCase();
                const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

                const matchesSearch = rowText.includes(searchValue);
                const matchesStatus = statusValue === "all" || rowStatus === statusValue;

                row.style.display = (matchesSearch && matchesStatus) ? "" : "none";
            });
        }

        if (searchInput) searchInput.addEventListener("input", filterRows);
        if (statusFilter) statusFilter.addEventListener("change", filterRows);
    }

    // Setup for Overview Tab
    setupFilter('overviewStockSearch', 'overviewStatusFilter', 'overviewStockTableBody');
    
    // Setup for Branch Stock Tab
    setupFilter('branchStockSearch', 'branchStockStatusFilter', 'branchStockTableBody');
});