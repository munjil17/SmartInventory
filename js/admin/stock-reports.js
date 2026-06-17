document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("stockFilterForm");
    const searchInput = document.querySelector(".stock-search-input");

    if (!form) {
        return;
    }

    if (searchInput) {
        searchInput.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                form.submit();
            }
        });
    }
});