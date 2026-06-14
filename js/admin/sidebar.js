document.addEventListener("DOMContentLoaded", function () {
    const mobileToggle = document.getElementById("mobileToggle");
    const sidebar = document.getElementById("sidebar");

    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener("click", function () {
            sidebar.classList.toggle("active");
        });
    }

    document.addEventListener("click", function (event) {
        const clickedButton = event.target.closest(".dropdown-btn");
        if (!clickedButton) return;

        event.preventDefault();

        const parentDropdown = clickedButton.closest(".menu-dropdown");
        if (!parentDropdown) return;

        document.querySelectorAll(".menu-dropdown").forEach(function (dropdown) {
            if (dropdown !== parentDropdown) {
                dropdown.classList.remove("open");
            }
        });

        parentDropdown.classList.toggle("open");
    });
});