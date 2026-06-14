const mobileToggle = document.getElementById("mobileToggle");

const sidebar = document.getElementById("sidebar");

mobileToggle.addEventListener("click", ()=>{

    sidebar.classList.toggle("active");

});