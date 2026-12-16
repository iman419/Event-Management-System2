// Admin page: create, read, update and delete users.
document.addEventListener("DOMContentLoaded", () => {
    let editingUserId = null;

    async function loadUsers() {
        const container = document.querySelector("#userList");

        if (!container) return;

        try {
            const users = await Api.request("/users/");
            const currentUserId = Number(Api.getUser().user_id);

            container.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${users.map(user => `
                                <tr>
                                    <td>${escapeHTML(user.full_name)}</td>
                                    <td>${escapeHTML(user.email)}</td>
                                    <td>${escapeHTML(user.role)}</td>
                                    <td>
                                        <button class="btn btn-sm btn-warning"
                                                data-edit-user="${user.user_id}">Edit</button>
                                        ${Number(user.user_id) === currentUserId ? "" : `
                                            <button class="btn btn-sm btn-danger"
                                                    data-delete-user="${user.user_id}">Delete</button>
                                        `}
                                    </td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                </div>
            `;
        } catch (error) {
            container.innerHTML = `<div class="alert alert-danger">${escapeHTML(error.message)}</div>`;
        }
    }

    function setEditMode(form, user) {
        form.reset();
        editingUserId = user ? user.user_id : null;

        if (user) {
            form.elements.full_name.value = user.full_name;
            form.elements.email.value = user.email;
            form.elements.role.value = user.role;
        }

        // When editing, an empty password means "keep the current password".
        form.elements.password.required = !user;

        document.querySelector("#userFormTitle").textContent = user ? "Edit User" : "Add User";
        document.querySelector("#userPasswordHelp").hidden = !user;
        document.querySelector("#cancelUserEdit").hidden = !user;
    }

    document.addEventListener("submit", async event => {
        if (event.target.id !== "userForm") return;

        event.preventDefault();

        const form = event.target;
        const data = Object.fromEntries(new FormData(form).entries());

        if (editingUserId && data.password === "") {
            delete data.password;
        }

        try {
            await Api.request(editingUserId ? `/users/${editingUserId}` : "/users/", {
                method: editingUserId ? "PUT" : "POST",
                body: JSON.stringify(data)
            });

            setEditMode(form, null);
            showMessage(form, "User saved successfully.");
            await loadUsers();
        } catch (error) {
            showMessage(form, error.message, "danger");
        }
    });

    document.addEventListener("click", async event => {
        const editButton = event.target.closest("[data-edit-user]");
        const deleteButton = event.target.closest("[data-delete-user]");
        const form = document.querySelector("#userForm");

        if (event.target.closest("#cancelUserEdit")) {
            setEditMode(form, null);
        }

        try {
            if (editButton) {
                const user = await Api.request(`/users/${editButton.dataset.editUser}`);

                setEditMode(form, user);
                form.scrollIntoView({ behavior: "smooth" });
            }

            if (deleteButton) {
                if (!confirm("Delete this user together with their registrations and reviews?")) return;

                await Api.request(`/users/${deleteButton.dataset.deleteUser}`, { method: "DELETE" });

                setEditMode(form, null);
                showMessage(form, "User deleted successfully.");
                await loadUsers();
            }
        } catch (error) {
            showMessage(form, error.message, "danger");
        }
    });

    document.addEventListener("viewLoaded", event => {
        if (event.detail.view === "admin-users") {
            editingUserId = null;
            loadUsers();
        }
    });
});
