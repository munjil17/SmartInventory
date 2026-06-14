document.addEventListener("DOMContentLoaded", function () {
    const hasLoginAccess = document.getElementById("hasLoginAccess");
    const passwordFieldWrap = document.getElementById("passwordFieldWrap");
    const employeePassword = document.getElementById("employeePassword");
    const employeeSearch = document.getElementById("employeeSearch");
    const roleFilter = document.getElementById("roleFilter");
    const tableBody = document.getElementById("employeeTableBody");

    if (hasLoginAccess) {
        hasLoginAccess.addEventListener("change", function () {
            if (this.value === "1") {
                passwordFieldWrap.classList.remove("d-none");
                employeePassword.setAttribute("required", "required");
            } else {
                passwordFieldWrap.classList.add("d-none");
                employeePassword.removeAttribute("required");
                employeePassword.value = "";
            }
        });
    }

    function filterEmployees() {
        if (!tableBody) return;

        const searchValue = employeeSearch ? employeeSearch.value.toLowerCase() : "";
        const roleValue = roleFilter ? roleFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const roleBadge = row.querySelector(".role-badge");
            const rowRole = roleBadge ? roleBadge.innerText.toLowerCase() : "";

            const matchesSearch = text.includes(searchValue);
            const matchesRole = roleValue === "all" || rowRole === roleValue;

            if (matchesSearch && matchesRole) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    if (employeeSearch) {
        employeeSearch.addEventListener("input", filterEmployees);
    }

    if (roleFilter) {
        roleFilter.addEventListener("change", filterEmployees);
    }
});