// Login, registration and the account of the logged-in user.
const AuthService = {
    login(email, password) {
        return Api.request("/auth/login", {
            method: "POST",
            body: JSON.stringify({ email, password })
        });
    },

    register(fullName, email, password) {
        return Api.request("/auth/register", {
            method: "POST",
            body: JSON.stringify({ full_name: fullName, email, password })
        });
    },

    getMe() {
        return Api.request("/auth/me");
    }
};
