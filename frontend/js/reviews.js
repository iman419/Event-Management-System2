document.addEventListener("DOMContentLoaded", () => {
    let editingReviewId = null;

    function showReviewMessage(message, type = "success") {
        const container = document.querySelector("#reviewMessage");

        if (!container) return;

        container.innerHTML = `
            <div class="alert alert-${type}">
                ${escapeHTML(message)}
            </div>
        `;
    }

    async function loadReviews() {
        const container = document.querySelector("#reviewList");

        if (!container) return;

        try {
            const reviews = await Api.request("/reviews");
            const user = Api.getUser();
            const isAdmin = Api.isAdmin();

            // Admins manage all reviews, users only their own.
            document.querySelector("#reviewsTitle").textContent =
                isAdmin ? "Manage Reviews" : "My Reviews";

            const visibleReviews = isAdmin
                ? reviews
                : reviews.filter(review =>
                    Number(review.user_id) === Number(user?.user_id)
                );

            if (!visibleReviews.length) {
                container.innerHTML = `
                    <div class="alert alert-info">
                        You have not written any reviews yet.
                    </div>
                `;
                return;
            }

            container.innerHTML = visibleReviews.map(review => {
                return `
                    <article class="card mb-3">
                        <div class="card-body">
                            <h3 class="h5">
                                ${escapeHTML(review.event_title)}
                            </h3>

                            ${isAdmin ? `
                                <p class="mb-2">
                                    <strong>Author:</strong>
                                    ${escapeHTML(review.user_name)}
                                </p>
                            ` : ""}

                            <p class="mb-2">
                                <strong>Rating:</strong>
                                ${escapeHTML(review.rating)} / 5
                            </p>

                            <p>
                                ${escapeHTML(review.comment || "No comment provided.")}
                            </p>

                            <div class="d-flex gap-2">
                                <button
                                    class="btn btn-sm btn-warning"
                                    data-edit-review="${review.review_id}">
                                    Edit
                                </button>

                                <button
                                    class="btn btn-sm btn-danger"
                                    data-delete-review="${review.review_id}">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            }).join("");

        } catch (error) {
            container.innerHTML = `
                <div class="alert alert-danger">
                    ${escapeHTML(error.message)}
                </div>
            `;
        }
    }

    async function loadReviewEvents() {
        const select = document.querySelector("#reviewEvent");

        if (!select) return;

        try {
            const events = await Api.request("/events");

            select.innerHTML = `
                <option value="">Choose an event</option>
                ${events.map(event => `
                    <option value="${event.event_id}">
                        ${escapeHTML(event.title)}
                    </option>
                `).join("")}
            `;
        } catch (error) {
            showReviewMessage(error.message, "danger");
        }
    }

    function resetReviewForm() {
        const form = document.querySelector("#reviewForm");

        if (!form) return;

        form.reset();
        editingReviewId = null;

        document.querySelector("#reviewFormTitle").textContent =
            "Write a Review";

        document.querySelector("#reviewSubmitButton").textContent =
            "Submit Review";

        document.querySelector("#cancelReviewEdit").hidden = true;

        document.querySelector("#reviewEvent").disabled = false;
    }

    async function initializeReviews() {
        if (!document.querySelector("#reviewsPage")) return;

        editingReviewId = null;

        await loadReviewEvents();
        await loadReviews();
    }

    document.addEventListener("submit", async event => {
        if (event.target.id !== "reviewForm") return;

        event.preventDefault();

        const form = event.target;

        const data = {
            event_id: Number(form.elements.event_id.value),
            rating: Number(form.elements.rating.value),
            comment: form.elements.comment.value.trim()
        };

        if (!data.event_id || data.rating < 1 || data.rating > 5) {
            showReviewMessage("Please select an event and rating.", "danger");
            return;
        }

        try {
            if (editingReviewId) {
                await Api.request(`/reviews/${editingReviewId}`, {
                    method: "PUT",
                    body: JSON.stringify({
                        rating: data.rating,
                        comment: data.comment
                    })
                });

                showReviewMessage("Review updated successfully.");
            } else {
                await Api.request("/reviews/", {
                    method: "POST",
                    body: JSON.stringify(data)
                });

                showReviewMessage("Review created successfully.");
            }

            resetReviewForm();
            await loadReviews();

        } catch (error) {
            showReviewMessage(error.message, "danger");
        }
    });

    document.addEventListener("click", async event => {
        const editButton = event.target.closest("[data-edit-review]");
        const deleteButton = event.target.closest("[data-delete-review]");

        if (editButton) {
            try {
                const id = editButton.dataset.editReview;
                const review = await Api.request(`/reviews/${id}`);

                const form = document.querySelector("#reviewForm");

                editingReviewId = id;

                form.elements.event_id.value = review.event_id;
                form.elements.rating.value = review.rating;
                form.elements.comment.value = review.comment || "";

                document.querySelector("#reviewFormTitle").textContent =
                    "Edit Review";

                document.querySelector("#reviewSubmitButton").textContent =
                    "Update Review";

                document.querySelector("#cancelReviewEdit").hidden = false;
                document.querySelector("#reviewEvent").disabled = true;

                form.scrollIntoView({ behavior: "smooth" });

            } catch (error) {
                showReviewMessage(error.message, "danger");
            }
        }

        if (deleteButton) {
            const id = deleteButton.dataset.deleteReview;

            if (!confirm("Are you sure you want to delete this review?")) {
                return;
            }

            try {
                await Api.request(`/reviews/${id}`, {
                    method: "DELETE"
                });

                showReviewMessage("Review deleted successfully.");
                await loadReviews();

            } catch (error) {
                showReviewMessage(error.message, "danger");
            }
        }

        if (event.target.closest("#cancelReviewEdit")) {
            resetReviewForm();
        }
    });

    document.addEventListener("viewLoaded", event => {
        if (event.detail.view === "reviews") {
            initializeReviews();
        }
    });
});
