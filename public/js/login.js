const loginForm = document.getElementById("loginForm");
const loginError = document.getElementById("loginError");

loginForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    loginError.textContent = "";

    const result = await appel("auth", "login", {
        email: document.getElementById("email").value.trim(),
        password: document.getElementById("password").value
    });

    if (!result.ok) {
        loginError.textContent =
            result.data.erreur || "La connexion a échoué.";
        return;
    }

    window.location.href = "dashboard.html";
});
