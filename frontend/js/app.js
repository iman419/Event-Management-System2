
document.addEventListener("DOMContentLoaded", () => {
    const viewContainer = document.querySelector("#view-container");
    const navigation = document.querySelector("#mainNavigation");

    const validViews = [
        "home",
        "events",
        "event-details",
        "categories",
        "dashboard",
        "registrations",
        "reviews",
        "profile",
        "login",
        "register",
        "admin",
        "admin-events",
        "admin-categories",
        "admin-venues",
        "admin-users",
        "admin-registrations",
        "holidays"
    ];

    // Pages for logged-in users. The backend checks the same rules again.
    const userViews = ["dashboard", "registrations", "reviews", "profile"];

    let editingId = null;

    // Increased on every page change, so that a slow response
    // from the previous page cannot overwrite the current one.
    let currentNavigation = 0;

    // Message shown after the next page is loaded (for example after logout).
    let pendingMessage = null;

    // Generate navigation based on authentication and user role.
    function renderNavigation() {
        const navLinks = document.querySelector("#navLinks");

        if (!navLinks) return;

        const user = Api.getUser();

        let links = `
            <li class="nav-item">
                <a class="nav-link" href="#home" data-view="home">Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#events" data-view="events">Events</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#categories" data-view="categories">Categories</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#holidays" data-view="holidays">Holidays</a>
            </li>
        `;

        if (Api.isLoggedIn()) {
            links += `
                <li class="nav-item">
                    <a class="nav-link" href="#dashboard" data-view="dashboard">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#registrations" data-view="registrations">My Registrations</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#reviews" data-view="reviews">
                        ${Api.isAdmin() ? "Reviews" : "My Reviews"}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#profile" data-view="profile">Profile</a>
                </li>
            `;

            if (Api.isAdmin()) {
                links += `
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#admin" data-view="admin">Admin Dashboard</a></li>
                            <li><a class="dropdown-item" href="#admin-events" data-view="admin-events">Manage Events</a></li>
                            <li><a class="dropdown-item" href="#admin-categories" data-view="admin-categories">Manage Categories</a></li>
                            <li><a class="dropdown-item" href="#admin-venues" data-view="admin-venues">Manage Venues</a></li>
                            <li><a class="dropdown-item" href="#admin-registrations" data-view="admin-registrations">Manage Registrations</a></li>
                            <li><a class="dropdown-item" href="#admin-users" data-view="admin-users">Manage Users</a></li>
                        </ul>
                    </li>
                `;
            }

            links += `
                <li class="nav-item">
                    <a class="nav-link" href="#" data-logout>Logout (${escapeHTML(user.full_name)})</a>
                </li>
            `;
        } else {
            links += `
                <li class="nav-item">
                    <a class="nav-link" href="#login" data-view="login">Login</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#register" data-view="register">Register</a>
                </li>
            `;
        }

        navLinks.innerHTML = links;
    }

    function saveSession(data) {
        Api.saveSession(data);
        renderNavigation();
    }

    function logout() {
        Api.clearSession();
        renderNavigation();
        pendingMessage = { text: "You have been logged out.", type: "info" };
        navigate("login");
    }

    // Api.request() received 401: the token is missing, invalid or expired.
    document.addEventListener("sessionExpired", () => {
        renderNavigation();
        pendingMessage = {
            text: "Your session has expired. Please log in again.",
            type: "warning"
        };
        navigate("login");
    });

    // Opens a page. Some pages have an ID in the address, e.g. #event-details/3
    function navigate(viewId, id = "") {
        const hash = id ? `#${viewId}/${id}` : `#${viewId}`;

        if (window.location.hash !== hash) {
            window.history.pushState({}, "", hash);
        }

        showView();
    }

    async function showView() {
        const navigationId = ++currentNavigation;
        const [viewId, id] = window.location.hash.slice(1).split("/");

        const selectedView = validViews.includes(viewId)
            ? viewId
            : "home";

        const adminViews = [
            "admin",
            "admin-events",
            "admin-categories",
            "admin-venues",
            "admin-users",
            "admin-registrations"
        ];

        const needsLogin = [...userViews, ...adminViews].includes(selectedView);

        if (needsLogin && !Api.isLoggedIn()) {
            pendingMessage = { text: "Please log in to open this page.", type: "warning" };
            navigate("login");
            return;
        }

        if (adminViews.includes(selectedView) && !Api.isAdmin()) {
            viewContainer.innerHTML = `
                <div class="alert alert-danger">
                    Access denied. Only administrators can open this page.
                </div>
            `;
            return;
        }

        try {
            const response = await fetch(`./${selectedView}.html`, {
                cache: "no-store"
            });

            if (!response.ok) {
                throw new Error(`Could not load ${selectedView}.html`);
            }

            const html = await response.text();

            // The user has already opened another page.
            if (navigationId !== currentNavigation) return;

            viewContainer.innerHTML = html;

            if (pendingMessage) {
                showMessage(viewContainer, pendingMessage.text, pendingMessage.type);
                pendingMessage = null;
            }

            document.querySelectorAll(".navbar [data-view]").forEach(link => {
                link.classList.toggle(
                    "active",
                    link.dataset.view === selectedView
                );
            });

            if (
                navigation?.classList.contains("show") &&
                window.bootstrap
            ) {
                window.bootstrap.Collapse
                    .getOrCreateInstance(navigation)
                    .hide();
            }

            editingId = null;

            bindForms();
            window.scrollTo({ top: 0, behavior: "instant" });

            await loadViewData(selectedView, id);

            if (navigationId !== currentNavigation) return;

            // Other scripts (reviews.js, holidays.js...) load their pages on this event.
            document.dispatchEvent(
                new CustomEvent("viewLoaded", {
                    detail: { view: selectedView, id }
                })
            );

        } catch (error) {
            console.error(error);

            if (navigationId !== currentNavigation) return;

            showMessage(viewContainer, error.message, "danger");
        }
    }

    function bindForms() {
        viewContainer.querySelectorAll("form").forEach(form => {
            form.addEventListener("submit", async event => {
                event.preventDefault();

                const formData = Object.fromEntries(
                    new FormData(form).entries()
                );

                try {
                    // LOGIN
                    if (form.id === "loginForm") {
                        const result = await Api.request("/auth/login", {
                            method: "POST",
                            body: JSON.stringify(formData)
                        });

                        saveSession(result);
                        navigate("dashboard");
                        return;
                    }

                    // REGISTER
                    if (form.id === "registerForm") {
                        const result = await Api.request("/auth/register", {
                            method: "POST",
                            body: JSON.stringify({
                                full_name: formData.name,
                                email: formData.email,
                                password: formData.password
                            })
                        });

                        saveSession(result);
                        navigate("dashboard");
                        return;
                    }

                    // CREATE OR UPDATE CATEGORY
                    if (form.id === "categoryForm") {
                        await Api.request(
                            editingId
                                ? `/categories/${editingId}`
                                : "/categories/",
                            {
                                method: editingId ? "PUT" : "POST",
                                body: JSON.stringify({
                                    name: formData.name,
                                    description: formData.description || ""
                                })
                            }
                        );

                        editingId = null;
                        form.reset();

                        resetSubmitButton(form, "Save Category");
                        await loadCategories();

                        showMessage(form, "Category saved successfully.");
                        return;
                    }

                    // CREATE OR UPDATE VENUE
                    if (form.id === "venueForm") {
                        await Api.request(
                            editingId
                                ? `/venues/${editingId}`
                                : "/venues/",
                            {
                                method: editingId ? "PUT" : "POST",
                                body: JSON.stringify({
                                    name: formData.name,
                                    address: formData.address,
                                    city: formData.city
                                })
                            }
                        );

                        editingId = null;
                        form.reset();

                        resetSubmitButton(form, "Save Venue");
                        await loadVenues();

                        showMessage(form, "Venue saved successfully.");
                        return;
                    }

                    // CREATE OR UPDATE EVENT
                    if (form.id === "eventForm") {
                        await Api.request(
                            editingId
                                ? `/events/${editingId}`
                                : "/events/",
                            {
                                method: editingId ? "PUT" : "POST",
                                body: JSON.stringify({
                                    title: formData.title,
                                    description: formData.description,
                                    category_id: Number(formData.category_id),
                                    venue_id: Number(formData.venue_id),
                                    event_date: formData.event_date.replace("T", " ")
                                })
                            }
                        );

                        editingId = null;
                        form.reset();

                        resetSubmitButton(form, "Save Event");
                        await loadEvents();

                        showMessage(form, "Event saved successfully.");
                    }

                } catch (error) {
                    showMessage(form, error.message, "danger");
                }
            });
        });
    }

    function resetSubmitButton(form, label) {
        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.textContent = label;
        }
    }

    async function loadViewData(viewId, id) {
        if (viewId === "home") {
            await loadUpcomingEvents();
        }

        if (viewId === "dashboard") {
            await loadDashboard();
        }

        if (viewId === "profile") {
            await loadProfile();
        }

        if (viewId === "admin-categories") {
            await loadCategories();
        }

        if (viewId === "admin-venues") {
            await loadVenues();
        }

        if (viewId === "admin-events") {
            await loadCategoryOptions();
            await loadVenueOptions();
            await loadEvents();
        }

        if (viewId === "events") {
            await loadPublicEvents(id);
        }

        if (viewId === "registrations") {
            await loadRegistrations();
        }

        if (viewId === "categories") {
            await loadPublicCategories();
        }
    }

    // The API returns all registrations to an admin, and only their own to a user.
    // Personal pages always show only the registrations of the logged-in person.
    async function getMyRegistrations() {
        const registrations = await Api.request("/registrations/");
        const userId = Number(Api.getUser().user_id);

        return registrations.filter(item => Number(item.user_id) === userId);
    }

    function eventCard(event) {
        return `
            <div class="col-md-6 col-lg-4">
                <article class="card event-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge text-bg-primary">${escapeHTML(event.category_name)}</span>
                            ${isPast(event.event_date) ? '<span class="badge text-bg-secondary">Past event</span>' : ""}
                        </div>
                        <h3 class="h5">${escapeHTML(event.title)}</h3>
                        <p>${escapeHTML(event.description)}</p>
                        <p class="text-secondary">
                            ${escapeHTML(formatDate(event.event_date))}<br>
                            ${escapeHTML(event.venue_name)}, ${escapeHTML(event.venue_city)}
                        </p>
                        <div class="mt-auto">
                            <button class="btn btn-outline-primary"
                                    data-view="event-details" data-id="${event.event_id}">
                                View Details
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        `;
    }

    async function loadUpcomingEvents() {
        const events = await Api.request("/events");
        const container = document.querySelector("#upcomingEvents");

        if (!container) return;

        const upcoming = events.filter(event => !isPast(event.event_date)).slice(0, 3);

        container.innerHTML = upcoming.length
            ? upcoming.map(eventCard).join("")
            : "<p>There are no upcoming events at the moment.</p>";
    }

    async function loadDashboard() {
        const user = Api.getUser();

        const [registrations, reviews] = await Promise.all([
            getMyRegistrations(),
            Api.request("/reviews")
        ]);

        const upcoming = registrations.filter(item =>
            item.status === "registered" && !isPast(item.event_date)
        );

        const myReviews = reviews.filter(review =>
            Number(review.user_id) === Number(user.user_id)
        );

        if (!document.querySelector("#dashboardName")) return;

        document.querySelector("#dashboardName").textContent = user.full_name;
        document.querySelector("#upcomingCount").textContent = upcoming.length;
        document.querySelector("#registrationCount").textContent = registrations.length;
        document.querySelector("#reviewCount").textContent = myReviews.length;

        document.querySelector("#dashboardEvents").innerHTML = upcoming.length
            ? upcoming.map(item => `
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>
                        ${escapeHTML(item.event_title)}<br>
                        <small class="text-secondary">${escapeHTML(formatDate(item.event_date))}</small>
                    </span>
                    <button class="btn btn-sm btn-outline-primary"
                            data-view="event-details" data-id="${item.event_id}">
                        Details
                    </button>
                </li>
            `).join("")
            : '<li class="list-group-item">You have no upcoming events. Find one on the Events page.</li>';

        // The admin shortcut is visible only to admins.
        document.querySelector("#dashboardAdmin").hidden = !Api.isAdmin();
    }

    async function loadProfile() {
        const user = await Api.request("/auth/me");

        if (!document.querySelector("#profileName")) return;

        document.querySelector("#profileName").textContent = user.full_name;
        document.querySelector("#profileEmail").textContent = user.email;
        document.querySelector("#profileRole").textContent = user.role;
        document.querySelector("#profileCreated").textContent = formatDate(user.created_at);
    }

    async function loadRegistrations() {
        const container = document.querySelector("#registrationList");
        const message = document.querySelector("#registrationMessage");

        if (!container) return;

        try {
            const registrations = await getMyRegistrations();

            if (registrations.length === 0) {
                container.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center">
                            You have no registrations yet.
                        </td>
                    </tr>
                `;
                return;
            }

            container.innerHTML = registrations.map(registration => {
                const status = registration.status;
                const canCancel = status === "registered" && !isPast(registration.event_date);

                return `
                    <tr>
                        <td>${escapeHTML(registration.event_title)}</td>
                        <td>${escapeHTML(formatDate(registration.event_date))}</td>
                        <td>${escapeHTML(status)}</td>
                        <td>
                            ${canCancel ? `
                                <button
                                    class="btn btn-sm btn-danger"
                                    data-cancel-registration="${registration.registration_id}">
                                    Cancel
                                </button>
                            ` : "-"}
                        </td>
                    </tr>
                `;
            }).join("");

        } catch (error) {
            container.innerHTML = `
                <tr>
                    <td colspan="4" class="text-danger">
                        ${escapeHTML(error.message)}
                    </td>
                </tr>
            `;

            if (message) {
                message.textContent = error.message;
                message.className = "alert alert-danger";
            }
        }
    }

    async function loadCategories() {
        const categories = await Api.request("/categories");
        const container = document.querySelector("#categoryList");

        if (!container) return;

        if (!categories.length) {
            container.innerHTML = "<p>No categories found.</p>";
            return;
        }

        container.innerHTML = `
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${categories.map(category => `
                            <tr>
                                <td>${escapeHTML(category.name)}</td>
                                <td>${escapeHTML(category.description)}</td>
                                <td>
                                    <button
                                        class="btn btn-sm btn-warning"
                                        data-edit-category="${category.category_id}">
                                        Edit
                                    </button>

                                    <button
                                        class="btn btn-sm btn-danger"
                                        data-delete-category="${category.category_id}">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        `).join("")}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function loadVenues() {
        const venues = await Api.request("/venues");
        const container = document.querySelector("#venueList");

        if (!container) return;

        if (!venues.length) {
            container.innerHTML = "<p>No venues found.</p>";
            return;
        }

        container.innerHTML = `
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Address</th>
                            <th>City</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${venues.map(venue => `
                            <tr>
                                <td>${escapeHTML(venue.name)}</td>
                                <td>${escapeHTML(venue.address)}</td>
                                <td>${escapeHTML(venue.city)}</td>
                                <td>
                                    <button
                                        class="btn btn-sm btn-warning"
                                        data-edit-venue="${venue.venue_id}">
                                        Edit
                                    </button>

                                    <button
                                        class="btn btn-sm btn-danger"
                                        data-delete-venue="${venue.venue_id}">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        `).join("")}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function loadCategoryOptions() {
        const categories = await Api.request("/categories");
        const select = document.querySelector("#eventCategory");

        if (!select) return;

        select.innerHTML = `
            <option value="">Choose category</option>
        `;

        categories.forEach(category => {
            select.innerHTML += `
                <option value="${category.category_id}">
                    ${escapeHTML(category.name)}
                </option>
            `;
        });
    }

    async function loadVenueOptions() {
        const venues = await Api.request("/venues");
        const select = document.querySelector("#eventVenue");

        if (!select) return;

        select.innerHTML = `
            <option value="">Choose venue</option>
        `;

        venues.forEach(venue => {
            select.innerHTML += `
                <option value="${venue.venue_id}">
                    ${escapeHTML(venue.name)} - ${escapeHTML(venue.city)}
                </option>
            `;
        });
    }

    async function loadEvents() {
        const events = await Api.request("/events");
        const container = document.querySelector("#eventList");

        if (!container) return;

        if (!events.length) {
            container.innerHTML = "<p>No events found.</p>";
            return;
        }

        container.innerHTML = `
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${events.map(event => `
                            <tr>
                                <td>${escapeHTML(event.title)}</td>
                                <td>${escapeHTML(formatDate(event.event_date))}</td>
                                <td>
                                    <button
                                        class="btn btn-sm btn-warning"
                                        data-edit-event="${event.event_id}">
                                        Edit
                                    </button>

                                    <button
                                        class="btn btn-sm btn-danger"
                                        data-delete-event="${event.event_id}">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        `).join("")}
                    </tbody>
                </table>
            </div>
        `;
    }

    // With a category ID (#events/2) only events from that category are shown.
    async function loadPublicEvents(categoryId) {
        const [events, categories] = await Promise.all([
            Api.request("/events"),
            Api.request("/categories")
        ]);

        const container = document.querySelector("#publicEvents");
        const filter = document.querySelector("#categoryFilter");

        if (!container || !filter) return;

        filter.innerHTML = `
            <option value="">All categories</option>
            ${categories.map(category => `
                <option value="${category.category_id}">${escapeHTML(category.name)}</option>
            `).join("")}
        `;
        filter.value = categoryId || "";
        filter.addEventListener("change", () => navigate("events", filter.value));

        const visibleEvents = events.filter(event =>
            !categoryId || Number(event.category_id) === Number(categoryId)
        );

        // Upcoming events first, past events at the end.
        visibleEvents.sort((a, b) => isPast(a.event_date) - isPast(b.event_date));

        container.innerHTML = visibleEvents.length
            ? visibleEvents.map(eventCard).join("")
            : "<p>No events available.</p>";
    }

    async function loadPublicCategories() {
        const categories = await Api.request("/categories");
        const container = document.querySelector("#publicCategories");

        if (!container) return;

        container.innerHTML = categories.length
            ? categories.map(category => `
                <div class="col-md-6 col-lg-4">
                    <div class="category-item p-4 rounded">
                        <h2 class="h5">${escapeHTML(category.name)}</h2>
                        <p class="fw-normal">${escapeHTML(category.description)}</p>
                        <button class="btn btn-sm btn-outline-primary"
                                data-view="events" data-id="${category.category_id}">
                            Browse Events
                        </button>
                    </div>
                </div>
            `).join("")
            : "<p>No categories available.</p>";
    }

    // Handle Logout.
    document.addEventListener("click", event => {
        const logoutLink = event.target.closest("[data-logout]");

        if (logoutLink) {
            event.preventDefault();
            logout();
        }
    });

    // Handle CRUD buttons.
    document.addEventListener("click", async event => {
        const button = event.target.closest("button");

        if (!button) return;

        try {
            if (button.dataset.registerEvent) {
                await Api.request("/registrations/", {
                    method: "POST",
                    body: JSON.stringify({
                        event_id: Number(button.dataset.registerEvent)
                    })
                });

                pendingMessage = {
                    text: "You have successfully registered for this event.",
                    type: "success"
                };
                navigate("registrations");
                return;
            }

            if (button.dataset.cancelRegistration) {
                if (!confirm("Are you sure you want to cancel this registration?")) {
                    return;
                }

                await Api.request(
                    `/registrations/${button.dataset.cancelRegistration}`,
                    {
                        method: "PUT",
                        body: JSON.stringify({ status: "cancelled" })
                    }
                );

                await loadRegistrations();
                return;
            }

            if (button.dataset.deleteCategory) {
                if (!confirm("Delete this category?")) return;

                await Api.request(
                    `/categories/${button.dataset.deleteCategory}`,
                    { method: "DELETE" }
                );

                await loadCategories();
            }

            if (button.dataset.deleteVenue) {
                if (!confirm("Delete this venue?")) return;

                await Api.request(
                    `/venues/${button.dataset.deleteVenue}`,
                    { method: "DELETE" }
                );

                await loadVenues();
            }

            if (button.dataset.deleteEvent) {
                if (!confirm("Delete this event?")) return;

                await Api.request(
                    `/events/${button.dataset.deleteEvent}`,
                    { method: "DELETE" }
                );

                await loadEvents();
            }

            if (button.dataset.editCategory) {
                const id = Number(button.dataset.editCategory);
                const item = await Api.request(`/categories/${id}`);
                const form = document.querySelector("#categoryForm");

                form.elements.name.value = item.name;
                form.elements.description.value = item.description || "";

                editingId = id;

                resetSubmitButton(form, "Update Category");

                form.scrollIntoView({ behavior: "smooth" });
            }

            if (button.dataset.editVenue) {
                const id = Number(button.dataset.editVenue);
                const item = await Api.request(`/venues/${id}`);
                const form = document.querySelector("#venueForm");

                form.elements.name.value = item.name;
                form.elements.address.value = item.address;
                form.elements.city.value = item.city;

                editingId = id;

                resetSubmitButton(form, "Update Venue");

                form.scrollIntoView({ behavior: "smooth" });
            }

            if (button.dataset.editEvent) {
                const id = Number(button.dataset.editEvent);
                const item = await Api.request(`/events/${id}`);
                const form = document.querySelector("#eventForm");

                form.elements.title.value = item.title;
                form.elements.description.value = item.description;
                form.elements.category_id.value = item.category_id;
                form.elements.venue_id.value = item.venue_id;

                if (item.event_date) {
                    form.elements.event_date.value =
                        item.event_date.replace(" ", "T").slice(0, 16);
                }

                editingId = id;

                resetSubmitButton(form, "Update Event");

                form.scrollIntoView({ behavior: "smooth" });
            }

        } catch (error) {
            showMessage(viewContainer, error.message, "danger");
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    });

    // Handle navigation links.
    document.addEventListener("click", event => {
        const link = event.target.closest("[data-view]");

        if (!link) return;

        const viewId = link.dataset.view;

        if (!validViews.includes(viewId)) return;

        event.preventDefault();
        navigate(viewId, link.dataset.id);
    });

    // Handle browser back/forward navigation.
    window.addEventListener("popstate", () => {
        showView();
    });

    // Initial page load.
    renderNavigation();
    showView();
});
