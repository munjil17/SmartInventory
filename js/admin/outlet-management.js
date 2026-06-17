document.addEventListener("DOMContentLoaded", function () {
    const title = document.querySelector(".page-heading h1");
    const subtitle = document.querySelector(".page-heading p");
    const searchInput = document.getElementById("outletSearch");
    const statusFilter = document.getElementById("statusFilter");
    const tableBody = document.getElementById("outletTableBody");
    const rows = tableBody ? tableBody.querySelectorAll("tr") : [];
    const addOutletBtn = document.getElementById("addOutletBtn");

    if (title) {
        title.textContent = "Outlet Management";
    }

    if (subtitle) {
        subtitle.innerHTML = "Management <span>&gt;</span> Outlets";
    }

    // Sidebar active state logic
    document.querySelectorAll(".sidebar .menu-item").forEach(function (item) {
        item.classList.remove("active");

        const text = item.textContent.trim().toLowerCase();
        if (text.includes("outlet management")) {
            item.classList.add("active");
        }
    });

    // Custom Select Logic


    if (searchInput) {
        searchInput.addEventListener("keypress", function(e) {
            if (e.key === "Enter") {
                e.preventDefault();
                const form = document.getElementById('filterForm');
                if (form) form.submit();
            }
        });
    }
});

setTimeout(() => {
    const alertBoxes = document.querySelectorAll('.alert');
    alertBoxes.forEach(alertBox => {
        alertBox.style.transition = 'opacity 0.3s ease';
        alertBox.style.opacity = '0';
        setTimeout(() => alertBox.remove(), 300);
    });
}, 5000);

/* ========================================
   OUTLET DETAILS DRAWER JS
======================================== */

let currentDrawerData = null;

function openOutletDrawer(outletId) {
    const drawer  = document.getElementById('outletDrawer');
    const overlay = document.getElementById('outletDrawerOverlay');
    const spinner = document.getElementById('odSpinner');

    // Reset UI
    drawer.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';

    document.getElementById('drawerOutletName').textContent = 'Loading...';
    document.getElementById('drawerOutletCode').textContent = '';
    spinner.style.display = 'flex';
    document.querySelectorAll('.od-tab-content').forEach(t => t.style.display = 'none');

    // Reset tabs
    document.querySelectorAll('.od-tab').forEach(t => t.classList.remove('active'));
    document.querySelector('.od-tab[data-tab="overview"]').classList.add('active');

    // Fetch data – hit the same page with action=get_outlet_details
    fetch('outlet-management.php?action=get_outlet_details&outlet_id=' + outletId)
        .then(function(response) {
            return response.text();
        })
        .then(function(raw) {
            spinner.style.display = 'none';

            let data;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                console.error('Outlet details – non-JSON response:\n', raw);
                document.getElementById('drawerOutletName').textContent = 'Error loading outlet data.';
                return;
            }

            if (!data.success) {
                document.getElementById('drawerOutletName').textContent = data.message || 'Outlet not found.';
                return;
            }

            currentDrawerData = data;
            populateDrawer(data);
            document.getElementById('tabOverview').style.display = 'block';
        })
        .catch(function(err) {
            spinner.style.display = 'none';
            console.error('Outlet details fetch error:', err);
            document.getElementById('drawerOutletName').textContent = 'Network error – please retry.';
        });
}

function closeOutletDrawer() {
    document.getElementById('outletDrawer').classList.remove('open');
    document.getElementById('outletDrawerOverlay').classList.remove('open');
    document.body.style.overflow = '';
    currentDrawerData = null;
}

function switchTab(tabName, btn) {
    document.querySelectorAll('.od-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.od-tab-content').forEach(t => t.style.display = 'none');

    if (tabName === 'overview') {
        document.getElementById('tabOverview').style.display = 'block';
    } else if (tabName === 'inventory') {
        document.getElementById('tabInventory').style.display = 'block';
        if (currentDrawerData) renderInventory(currentDrawerData.inventory);
    } else if (tabName === 'performance') {
        document.getElementById('tabPerformance').style.display = 'block';
        if (currentDrawerData) renderPerformance(currentDrawerData.performance);
    }
}

function populateDrawer(data) {
    const o = data.outlet;
    const ov = data.overview;

    document.getElementById('drawerOutletName').textContent = o.outlet_name;
    document.getElementById('drawerOutletCode').textContent = '#' + o.outlet_code;

    document.getElementById('ov_location').textContent = o.location_address || '—';
    document.getElementById('ov_city').textContent     = o.city || '—';
    document.getElementById('ov_phone').textContent    = o.phone_number || '—';
    document.getElementById('ov_email').textContent    = o.email || '—';
    document.getElementById('ov_manager').textContent  = o.manager || 'Not Assigned';

    const statusMap = {
        'Active':   { cls: 'active-badge',   label: 'Active'   },
        'Inactive': { cls: 'inactive-badge', label: 'Inactive' },
        'Closed':   { cls: 'closed-badge',   label: 'Closed'   }
    };
    const st = statusMap[o.status] || { cls: 'inactive-badge', label: o.status };
    document.getElementById('ov_status_badge').innerHTML = `<span class="status-badge ${st.cls}">${st.label}</span>`;

    document.getElementById('ov_total_products').textContent = ov.total_products;
    document.getElementById('ov_revenue').textContent        = '৳' + formatNum(ov.total_revenue);
    document.getElementById('ov_low_stock').textContent      = ov.low_stock;
    document.getElementById('ov_discounted').textContent     = ov.discounted_items;
}

function renderInventory(inventory) {
    const list = document.getElementById('inventoryList');
    const count = document.getElementById('invCount');
    count.textContent = inventory.length + ' item' + (inventory.length !== 1 ? 's' : '');

    if (!inventory.length) {
        list.innerHTML = `<div class="od-empty">
            <i class="bi bi-inbox"></i>
            <p>No inventory items found for this outlet.</p>
        </div>`;
        return;
    }

    list.innerHTML = inventory.map(item => {
        const badgeCls  = item.out_of_stock ? 'od-stock-badge out' : (item.low_stock ? 'od-stock-badge low' : 'od-stock-badge ok');
        const badgeTxt  = item.out_of_stock ? 'Out of Stock' : (item.low_stock ? 'Low Stock' : 'In Stock');
        return `<div class="od-inv-item">
            <div class="od-inv-left">
                <div class="od-inv-name">${escHtml(item.product_name)}</div>
                <div class="od-inv-meta">
                    <span>${escHtml(item.sku_code)}</span>
                    <span class="od-dot">·</span>
                    <span>${escHtml(item.category_name)}</span>
                </div>
            </div>
            <div class="od-inv-right">
                <div class="od-inv-qty">
                    <span class="${badgeCls}">${badgeTxt}</span>
                    <strong>${item.quantity}</strong>
                </div>
                <div class="od-inv-price">৳${formatNum(item.selling_price)}</div>
            </div>
        </div>`;
    }).join('');
}

function renderPerformance(perf) {
    const weekly   = perf.weekly_sales;
    const total    = perf.total_revenue;
    const maxRev   = total > 0 ? total : 1;
    const pct      = Math.min(Math.round((weekly / maxRev) * 100), 100);

    document.getElementById('perf_weekly').textContent       = '৳' + formatNum(weekly);
    document.getElementById('perf_total_rev').textContent    = '৳' + formatNum(total);
    document.getElementById('perf_transactions').textContent = perf.total_transactions;
    document.getElementById('perf_avg').textContent          = '৳' + formatNum(perf.avg_order_value);
    document.getElementById('perf_weekly_count').textContent = perf.this_week_invoices || 0;
    
    // We can just keep 'perf_conversion' empty or hardcoded since we removed logic, but the element expects it:
    const perfConversion = document.getElementById('perf_conversion');
    if (perfConversion) {
        perfConversion.textContent = '0%';
    }

    const perfWeeklyBar = document.getElementById('perf_weekly_bar');
    if (perfWeeklyBar) {
        perfWeeklyBar.style.width = pct + '%';
    }
}

function formatNum(n) {
    return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
        return {
            '&': '&amp;', '<': '&lt;', '>': '&gt;',
            '"': '&quot;', "'": '&#39;'
        }[m];
    });
}

// Close drawer on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeOutletDrawer();
});