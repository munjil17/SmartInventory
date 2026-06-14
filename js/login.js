const roleCards = document.querySelectorAll(".role-card");
const loginCard = document.getElementById("loginCard");
const roleBadge = document.getElementById("roleBadge");
const loginTitle = document.getElementById("loginTitle");
const loginSubtitle = document.getElementById("loginSubtitle");
const roleInput = document.getElementById("roleInput");
const emailInput = document.getElementById("emailInput");
const loginBtn = document.getElementById("loginBtn");
const togglePassword = document.getElementById("togglePassword");
const passwordInput = document.getElementById("passwordInput");
const rememberEmail = document.getElementById("rememberEmail");
const loginForm = document.getElementById("loginForm");

const roleData = {
  admin: {
    title: "Admin Login",
    subtitle: "Access the admin panel",
    badge: "Signing in as Admin",
    button: "Sign In as Admin",
    theme: ""
  },
  manager: {
    title: "Branch Manager Login",
    subtitle: "Access the branch manager panel",
    badge: "Signing in as Branch Manager",
    button: "Sign In as Manager",
    theme: "manager-theme"
  },
  cashier: {
    title: "Cashier Login",
    subtitle: "Access the cashier panel",
    badge: "Signing in as Cashier",
    button: "Sign In as Cashier",
    theme: "biller-theme"
  }
};

function applyRole(role) {
  if (!roleData[role]) return;

  const data = roleData[role];

  roleCards.forEach(card => card.classList.remove("active"));

  const selectedCard = document.querySelector(`.role-card[data-role="${role}"]`);
  if (selectedCard) {
    selectedCard.classList.add("active");
  }

  if (loginCard) {
    loginCard.className = `login-card ${data.theme}`.trim();
  }

  if (roleBadge) {
    roleBadge.innerHTML = `<span></span> ${data.badge}`;
  }

  if (loginTitle) {
    loginTitle.textContent = data.title;
  }

  if (loginSubtitle) {
    loginSubtitle.textContent = data.subtitle;
  }

  if (roleInput) {
    roleInput.value = role;
  }

  if (loginBtn) {
    loginBtn.textContent = data.button;
  }
}

roleCards.forEach(card => {
  card.addEventListener("click", () => {
    const role = card.dataset.role;
    if (!roleData[role]) return;

    applyRole(role);
    localStorage.setItem("selectedRole", role);

    if (emailInput && rememberEmail && !rememberEmail.checked) {
      emailInput.value = "";
    }

    if (emailInput) {
      emailInput.placeholder = "Enter your email";
    }

    if (passwordInput) {
      passwordInput.value = "";
    }
  });
});

if (togglePassword && passwordInput) {
  togglePassword.addEventListener("click", () => {
    if (passwordInput.type === "password") {
      passwordInput.type = "text";
      togglePassword.classList.remove("bi-eye");
      togglePassword.classList.add("bi-eye-slash");
    } else {
      passwordInput.type = "password";
      togglePassword.classList.remove("bi-eye-slash");
      togglePassword.classList.add("bi-eye");
    }
  });
}

window.addEventListener("DOMContentLoaded", () => {
  const savedEmail = localStorage.getItem("rememberedEmail");
  const savedRole =
    localStorage.getItem("selectedRole") ||
    (roleInput ? roleInput.value : "admin") ||
    "admin";

  if (emailInput && rememberEmail) {
    if (savedEmail) {
      emailInput.value = savedEmail;
      rememberEmail.checked = true;
    } else {
      emailInput.value = "";
      rememberEmail.checked = false;
    }

    emailInput.placeholder = "Enter your email";
  }

  applyRole(savedRole);
});

if (loginForm) {
  loginForm.addEventListener("submit", () => {
    if (rememberEmail && emailInput) {
      if (rememberEmail.checked) {
        localStorage.setItem("rememberedEmail", emailInput.value);
      } else {
        localStorage.removeItem("rememberedEmail");
      }
    }

    if (roleInput) {
      localStorage.setItem("selectedRole", roleInput.value);
    }
  });
}