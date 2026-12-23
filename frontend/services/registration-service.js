// Requests for registrations.
// The backend returns all registrations to an admin and only their own to a user.
const RegistrationService = {
    ...createCrudService("/registrations", "/registrations/"),

    // A user registers themselves. The backend takes the user ID from the token.
    registerForEvent(eventId) {
        return this.create({ event_id: Number(eventId) });
    },

    cancel(id) {
        return this.update(id, { status: "cancelled" });
    }
};
