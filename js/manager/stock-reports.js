/* js/manager/stock-reports.js  v1 */
document.addEventListener("DOMContentLoaded", function () {
    const form        = document.getElementById("stockFilterForm");
    const searchInput = document.querySelector(".stock-search-input");

    if (!form) {
        return;
    }

    /* Submit form on Enter key in search box */
    if (searchInput) {
        searchInput.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                form.submit();
            }
        });
    }

    /* No branch switching logic — manager branch is server-side only */
});
