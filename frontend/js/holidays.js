// Public holidays page. HolidayService gets the data from our backend
// endpoint GET /holidays/{year}, which calls the external API Nager.Date.
document.addEventListener("DOMContentLoaded", () => {
    async function loadHolidays(year) {
        const list = document.querySelector("#holidayList");

        if (!list) return;

        list.innerHTML = `<p class="text-secondary">Loading holidays...</p>`;

        try {
            const [holidays, events] = await Promise.all([
                HolidayService.getByYear(year),
                EventService.getAll()
            ]);

            list.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Holiday</th>
                                <th>Events on this day</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${holidays.map(holiday => holidayRow(holiday, events)).join("")}
                        </tbody>
                    </table>
                </div>
            `;
        } catch (error) {
            // The external API is unavailable: show the message, the rest of the app works.
            list.innerHTML = `<div class="alert alert-warning">${escapeHTML(error.message)}</div>`;
        }
    }

    function holidayRow(holiday, events) {
        const sameDay = events.filter(event => event.event_date.startsWith(holiday.date));

        return `
            <tr>
                <td>${escapeHTML(formatDate(holiday.date))}</td>
                <td>
                    ${escapeHTML(holiday.name)}<br>
                    <small class="text-secondary">${escapeHTML(holiday.localName)}</small>
                </td>
                <td>
                    ${sameDay.map(event => `
                        <button class="btn btn-sm btn-outline-primary mb-1"
                                data-view="event-details" data-id="${event.event_id}">
                            ${escapeHTML(event.title)}
                        </button>
                    `).join("") || "-"}
                </td>
            </tr>
        `;
    }

    document.addEventListener("viewLoaded", event => {
        if (event.detail.view !== "holidays") return;

        const select = document.querySelector("#holidayYear");
        const currentYear = new Date().getFullYear();

        select.innerHTML = [currentYear, currentYear + 1, currentYear + 2]
            .map(year => `<option value="${year}">${year}</option>`)
            .join("");

        select.addEventListener("change", () => loadHolidays(select.value));

        loadHolidays(currentYear);
    });
});
