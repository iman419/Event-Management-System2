// The only place that sends AJAX requests to the REST API (fetch).
// Entity services (event-service.js, user-service.js...) call Api.request(),
// and pages call the services. Pages never call Api.request() directly.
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
