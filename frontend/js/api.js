// Shared helpers: login session and AJAX requests to the REST API.
// Every request from the other scripts goes through Api.request().
const Api = {
    baseUrl: "../../backend",

    getToken() {
        return localStorage.getItem("jwt_token");
    },

    getUser() {
        try {
            return JSON.parse(localStorage.getItem("current_user"));
        } catch {
            return null;
        }
    },

    isLoggedIn() {
        return Boolean(Api.getToken() && Api.getUser());
    },

    isAdmin() {
        return Api.isLoggedIn() && Api.getUser().role === "admin";
    },

    saveSession(data) {
        localStorage.setItem("jwt_token", data.token);
        localStorage.setItem("current_user", JSON.stringify(data.user));
    },

    clearSession() {
        localStorage.removeItem("jwt_token");
        localStorage.removeItem("current_user");
    },

    async request(endpoint, options = {}) {
        const headers = { "Content-Type": "application/json" };

        // Send the JWT token with every request.
        if (Api.getToken()) {
            headers.Authorization = `Bearer ${Api.getToken()}`;
        }

        const response = await fetch(`${Api.baseUrl}${endpoint}`, {
            ...options,
            headers
        });

        const data = await response.json().catch(() => ({}));

        // 401 means that the token is missing or expired: app.js opens the login page.
        // The exception is the login request itself, where 401 means a wrong password.
        if (response.status === 401 && endpoint !== "/auth/login") {
            Api.clearSession();
            document.dispatchEvent(new CustomEvent("sessionExpired"));
            throw new Error("Your session has expired. Please log in again.");
        }

        // 400, 403, 404 and 500 responses contain a message for the user.
        if (!response.ok) {
            throw new Error(data.error || "Request failed.");
        }

        return data;
    }
};

// Prevent HTML from the database from being executed on the page (XSS).
function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[char]);
}

// "2027-03-01 17:00:00" -> "01.03.2027 17:00"
function formatDate(value) {
    if (!value) return "Not available";

    const [date, time = ""] = value.split(" ");
    const [year, month, day] = date.split("-");

    return `${day}.${month}.${year} ${time.slice(0, 5)}`.trim();
}

function isPast(value) {
    return new Date(value.replace(" ", "T")) < new Date();
}

function showMessage(container, message, type = "success") {
    let alert = container.querySelector(":scope > .form-message");

    if (!alert) {
        alert = document.createElement("div");
        container.prepend(alert);
    }

    alert.className = `form-message alert alert-${type} mt-3`;
    alert.textContent = message;
}
