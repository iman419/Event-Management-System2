// Helpers shared by all pages. No requests to the backend here.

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

// "2027-03-01T17:00" for <input type="datetime-local">, in local time.
function localDateTimeNow() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 16);
}

// Client-side validation for every form in the application.
// The rules are HTML attributes in the views: required, maxlength, minlength,
// type="email", min and max. The browser checks them before the form is sent.
// The backend (Validator.php) checks the same rules again.
document.addEventListener("submit", event => {
    const form = event.target;

    // "required" accepts a value with only spaces, so check the trimmed value too.
    form.querySelectorAll("input[required]:not([type=password]), textarea[required]")
        .forEach(field => {
            field.setCustomValidity(
                field.value.trim() === "" ? "This field cannot contain only spaces." : ""
            );
        });

    if (!form.checkValidity()) {
        // Stop the page script that would send the request, and show the message.
        event.preventDefault();
        event.stopImmediatePropagation();
        form.reportValidity();
    }
}, true);

// Remove the "only spaces" message as soon as the user types again.
document.addEventListener("input", event => {
    if (event.target.setCustomValidity) {
        event.target.setCustomValidity("");
    }
});
