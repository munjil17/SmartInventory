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
});