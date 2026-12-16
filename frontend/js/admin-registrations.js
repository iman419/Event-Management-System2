// Admin page: create, read, update and delete registrations of all users.
document.addEventListener("DOMContentLoaded", () => {
    const statuses = ["registered", "cancelled", "attended"];

    async function loadOptions() {
        const [users, events] = await Promise.all([
            Api.request("/users/"),
            Api.request("/events")
        ]);

        const userSelect = document.querySelector("#registrationUser");
        const eventSelect = document.querySelector("#registrationEvent");

        if (!userSelect || !eventSelect) return;

        userSelect.innerHTML = `
            <option value="">Choose user</option>
            ${users.map(user => `
                <option value="${user.user_id}">${escapeHTML(user.full_name)} (${escapeHTML(user.email)})</option>
            `).join("")}
        `;

        eventSelect.innerHTML = `
            <option value="">Choose event</option>
            ${events.map(item => `
                <option value="${item.event_id}">${escapeHTML(item.title)} (${escapeHTML(formatDate(item.event_date))})</option>
            `).join("")}
        `;
    }

    async function loadAllRegistrations() {
        const registrations = await Api.request("/registrations/");
        const container = document.querySelector("#adminRegistrationList");

        if (!container) return;

        if (!registrations.length) {
            container.innerHTML = "<p>No registrations found.</p>";
            return;
        }

        container.innerHTML = `
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Event</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${registrations.map(item => `
                            <tr>
                                <td>${escapeHTML(item.user_name)}</td>
                                <td>${escapeHTML(item.event_title)}</td>
                                <td>
                                    <select class="form-select form-select-sm" aria-label="Status"
                                            data-registration-status="${item.registration_id}">
                                        ${statuses.map(status => `
                                            <option ${status === item.status ? "selected" : ""}>${status}</option>
                                        `).join("")}
                                    </select>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-danger"
                                            data-delete-registration="${item.registration_id}">Delete</button>
                                </td>
                            </tr>
                        `).join("")}
                    </tbody>
                </table>
            </div>
        `;
    }

    // Runs one action, refreshes the table and shows the result above the form.
    async function runAction(action, successMessage) {
        const form = document.querySelector("#registrationForm");

        try {
            await action();
            showMessage(form, successMessage);
        } catch (error) {
            showMessage(form, error.message, "danger");
        }

        await loadAllRegistrations().catch(error => showMessage(form, error.message, "danger"));
    }

    document.addEventListener("submit", event => {
        if (event.target.id !== "registrationForm") return;

        event.preventDefault();

        const form = event.target;

        runAction(async () => {
            await Api.request("/registrations/", {
                method: "POST",
                body: JSON.stringify({
                    user_id: Number(form.elements.user_id.value),
                    event_id: Number(form.elements.event_id.value),
                    status: form.elements.status.value
                })
            });

            form.reset();
        }, "Registration created successfully.");
    });

    // The status is saved as soon as the admin selects another value.
    document.addEventListener("change", event => {
        const select = event.target.closest("[data-registration-status]");

        if (!select) return;

        runAction(() => Api.request(`/registrations/${select.dataset.registrationStatus}`, {
            method: "PUT",
            body: JSON.stringify({ status: select.value })
        }), "Registration status updated.");
    });

    document.addEventListener("click", event => {
        const button = event.target.closest("[data-delete-registration]");

        if (!button || !confirm("Delete this registration?")) return;

        runAction(() => Api.request(`/registrations/${button.dataset.deleteRegistration}`, {
            method: "DELETE"
        }), "Registration deleted successfully.");
    });

    document.addEventListener("viewLoaded", event => {
        if (event.detail.view !== "admin-registrations") return;

        Promise.all([loadOptions(), loadAllRegistrations()]).catch(error => {
            const form = document.querySelector("#registrationForm");

            if (form) showMessage(form, error.message, "danger");
        });
    });
});
