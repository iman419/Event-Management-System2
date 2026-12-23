// Reusable CRUD requests, like BaseDao on the backend.
// Every entity service is created from it: createCrudService("/events").
//
// listPath is used when the list route has a trailing slash, e.g. "/users/".
function createCrudService(path, listPath = path) {
    return {
        getAll() {
            return Api.request(listPath);
        },

        getById(id) {
            return Api.request(`${path}/${Number(id)}`);
        },

        create(data) {
            return Api.request(`${path}/`, {
                method: "POST",
                body: JSON.stringify(data)
            });
        },

        update(id, data) {
            return Api.request(`${path}/${Number(id)}`, {
                method: "PUT",
                body: JSON.stringify(data)
            });
        },

        remove(id) {
            return Api.request(`${path}/${Number(id)}`, {
                method: "DELETE"
            });
        }
    };
}
