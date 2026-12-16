// Event details page: #event-details/{id}
document.addEventListener("DOMContentLoaded", () => {
    async function loadEventDetails(eventId) {
        const container = document.querySelector("#eventDetails");

        if (!container) return;

        if (!eventId) {
            container.innerHTML = `<div class="alert alert-warning">Choose an event on the Events page.</div>`;
            return;
        }

        try {
            const event = await Api.request(`/events/${Number(eventId)}`);

            container.innerHTML = `
                <span class="badge text-bg-primary">${escapeHTML(event.category_name)}</span>
                <h2 class="mt-3">${escapeHTML(event.title)}</h2>
                <p>${escapeHTML(event.description)}</p>
                <p><strong>Date and time:</strong> ${escapeHTML(formatDate(event.event_date))}</p>
                <p>
                    <strong>Venue:</strong>
                    ${escapeHTML(event.venue_name)}, ${escapeHTML(event.venue_address)}, ${escapeHTML(event.venue_city)}
                </p>
                <div id="holidayNotice"></div>
                <div id="registerAction" class="mt-3"></div>
            `;

            // These three parts are independent: if one fails, the others still work.
            loadHolidayNotice(event);
            loadRegisterAction(event);
            loadEventReviews(event);
        } catch (error) {
            container.innerHTML = `<div class="alert alert-danger">${escapeHTML(error.message)}</div>`;
        }
    }

    // External API: warn the user if the event is on a public holiday.
    async function loadHolidayNotice(event) {
        const [date] = event.event_date.split(" ");

        try {
            const holidays = await Api.request(`/holidays/${date.slice(0, 4)}`);
            const holiday = holidays.find(item => item.date === date);
            const notice = document.querySelector("#holidayNotice");

            if (holiday && notice) {
                notice.innerHTML = `
                    <div class="alert alert-info mb-0">
                        This event is on a public holiday: <strong>${escapeHTML(holiday.name)}</strong>
                        (${escapeHTML(holiday.localName)}). Check public transport and opening hours.
                    </div>
                `;
            }
        } catch (error) {
            // The notice is optional. The page works without the external API.
            console.warn(error.message);
        }
    }

    // Show the correct button: log in, register, already registered or closed.
    async function loadRegisterAction(event) {
        const action = document.querySelector("#registerAction");

        if (isPast(event.event_date)) {
            action.innerHTML = `<span class="badge text-bg-secondary">This event has already started</span>`;
            return;
        }

        if (!Api.isLoggedIn()) {
            action.innerHTML = `<button class="btn btn-outline-primary" data-view="login">Log in to register</button>`;
            return;
        }

        try {
            const userId = Number(Api.getUser().user_id);
            const registrations = await Api.request("/registrations/");

            const registration = registrations.find(item =>
                Number(item.user_id) === userId &&
                Number(item.event_id) === Number(event.event_id) &&
                item.status !== "cancelled"
            );

            action.innerHTML = registration
                ? `<span class="badge text-bg-success">You are registered for this event</span>`
                : `<button class="btn btn-primary" data-register-event="${event.event_id}">Register for Event</button>`;
        } catch (error) {
            action.textContent = error.message;
        }
    }

    async function loadEventReviews(event) {
        const container = document.querySelector("#eventReviews");

        try {
            const reviews = (await Api.request("/reviews")).filter(review =>
                Number(review.event_id) === Number(event.event_id)
            );

            container.innerHTML = reviews.length
                ? reviews.map(review => `
                    <div class="card mb-2">
                        <div class="card-body">
                            <strong>${escapeHTML(review.user_name)}</strong>
                            <span class="badge text-bg-warning ms-2">${escapeHTML(review.rating)} / 5</span>
                            <p class="mb-0 mt-2">${escapeHTML(review.comment || "No comment provided.")}</p>
                        </div>
                    </div>
                `).join("")
                : `<p class="text-secondary">There are no reviews for this event yet.</p>`;
        } catch (error) {
            container.innerHTML = `<div class="alert alert-danger">${escapeHTML(error.message)}</div>`;
        }
    }

    document.addEventListener("viewLoaded", event => {
        if (event.detail.view === "event-details") {
            loadEventDetails(event.detail.id);
        }
    });
});
