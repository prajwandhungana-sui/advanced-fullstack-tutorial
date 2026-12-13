const taskList = document.getElementById("task-list");
const searchInput = document.getElementById("search");
const tableBody = taskList?.querySelector("table tbody");
const pagination = taskList?.querySelector("#task-pagination");
const paginationSummary = pagination?.querySelector("[data-pagination-summary]");
const previousPageLink = pagination?.querySelector("[data-pagination-previous]");
const nextPageLink = pagination?.querySelector("[data-pagination-next]");
const modal = document.getElementById("task-modal");
const modalTitle = modal?.querySelector(".modal-header h2");
const modalBody = modal?.querySelector(".modal-body");
const modalCloseButton = modal?.querySelector(".modal-close");

if (
    taskList &&
    searchInput &&
    tableBody &&
    pagination &&
    paginationSummary &&
    previousPageLink &&
    nextPageLink &&
    modal &&
    modalTitle &&
    modalBody &&
    modalCloseButton
) {
    const tasksUrl = taskList.dataset.indexUrl.replace(/\/$/, "");
    const canManageTasks = taskList.dataset.canManage === "true";
    let currentPage = Number(pagination.dataset.currentPage);
    let searchTimeoutId;
    let searchController = null;
    let deleteLoadController = null;
    let previouslyFocusedElement = null;

    function taskUrl(taskId, suffix = "") {
        return new URL(
            `${tasksUrl}/${encodeURIComponent(taskId)}${suffix}`,
            window.location.href,
        ).toString();
    }

    function paginationUrl(page) {
        const params = new URLSearchParams({
            search: searchInput.value,
            page: String(page),
        });

        return `${tasksUrl}?${params}`;
    }

    function updatePageLink(link, page, isDisabled) {
        link.dataset.page = String(page);
        link.href = paginationUrl(page);
        link.setAttribute("aria-disabled", String(isDisabled));

        if (isDisabled) {
            link.tabIndex = -1;
        } else {
            link.removeAttribute("tabindex");
        }
    }

    function renderPagination(pageData) {
        currentPage = pageData.current_page;
        pagination.dataset.currentPage = String(currentPage);
        pagination.hidden = pageData.last_page <= 1;
        paginationSummary.textContent =
            pageData.total === 0
                ? "No tasks"
                : `Showing ${pageData.from} to ${pageData.to} of ${pageData.total} tasks`;

        updatePageLink(previousPageLink, Math.max(1, currentPage - 1), currentPage <= 1);
        updatePageLink(nextPageLink, Math.min(pageData.last_page, currentPage + 1), currentPage >= pageData.last_page);
    }

    function addCell(row, text) {
        const cell = document.createElement("td");
        cell.textContent = text;
        row.append(cell);

        return cell;
    }

    function showTableMessage(message) {
        pagination.hidden = true;
        tableBody.replaceChildren();

        const row = document.createElement("tr");
        const cell = document.createElement("td");
        const emptyState = document.createElement("div");
        const heading = document.createElement("h3");
        const description = document.createElement("p");

        cell.colSpan = 5;
        emptyState.className = "empty-state";
        heading.textContent = message;
        description.textContent = "Try again in a moment.";
        emptyState.append(heading, description);
        cell.append(emptyState);
        row.append(cell);
        tableBody.append(row);
    }

    function renderTable(tasks) {
        tableBody.replaceChildren();

        if (tasks.length === 0) {
            showTableMessage("No tasks found");
            tableBody.querySelector(".empty-state p").textContent = "Try a different search term.";

            return;
        }

        for (const task of tasks) {
            const row = document.createElement("tr");
            row.dataset.taskRow = "";

            const titleCell = document.createElement("td");
            const title = document.createElement("strong");
            title.textContent = task.title;
            titleCell.append(title);
            row.append(titleCell);

            addCell(row, task.user_name ?? "Unknown");

            const statusCell = document.createElement("td");
            const statusBadge = document.createElement("span");
            const statusText = task.status.replaceAll("_", " ");
            statusBadge.classList.add("badge", `badge-${task.status}`);
            statusBadge.textContent = statusText.charAt(0).toUpperCase() + statusText.slice(1);
            statusCell.append(statusBadge);
            row.append(statusCell);

            let dueDateText = "Not set";

            if (task.due_date) {
                dueDateText = new Intl.DateTimeFormat(undefined, {
                    month: "short",
                    day: "2-digit",
                    year: "numeric",
                    timeZone: "UTC",
                }).format(new Date(`${task.due_date}T00:00:00Z`));
            }

            addCell(row, dueDateText);

            const actionsCell = document.createElement("td");
            const actions = document.createElement("div");
            const viewLink = document.createElement("a");
            actions.className = "actions";
            viewLink.href = taskUrl(task.id);
            viewLink.className = "btn btn-outline";
            viewLink.textContent = "View";
            actions.append(viewLink);

            if (canManageTasks) {
                const editLink = document.createElement("a");
                const deleteButton = document.createElement("button");

                editLink.href = taskUrl(task.id, "/edit");
                editLink.className = "btn btn-secondary";
                editLink.textContent = "Edit";

                deleteButton.type = "button";
                deleteButton.className = "btn btn-danger";
                deleteButton.dataset.deleteTaskId = task.id;
                deleteButton.textContent = "Delete";

                actions.append(editLink, deleteButton);
            }

            actionsCell.append(actions);
            row.append(actionsCell);
            tableBody.append(row);
        }
    }

    async function searchTasks(page = 1) {
        if (searchController) {
            searchController.abort();
        }

        const controller = new AbortController();
        searchController = controller;
        const params = new URLSearchParams({
            search: searchInput.value,
            page: String(page),
        });

        try {
            const response = await fetch(`${tasksUrl}?${params}`, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Search request failed with status ${response.status}`);
            }

            const pageData = await response.json();

            if (!Array.isArray(pageData.data)) {
                throw new Error("Search response did not contain a task list");
            }

            if (pageData.data.length === 0 && pageData.current_page > pageData.last_page) {
                await searchTasks(pageData.last_page);

                return;
            }

            renderTable(pageData.data);
            renderPagination(pageData);
        } catch (error) {
            if (error.name === "AbortError") {
                return;
            }

            console.error(error);
            showTableMessage("Unable to load tasks");
        } finally {
            if (searchController === controller) {
                searchController = null;
            }
        }
    }

    function closeModal() {
        if (deleteLoadController) {
            deleteLoadController.abort();
            deleteLoadController = null;
        }

        modal.classList.remove("open");
        modal.setAttribute("aria-hidden", "true");
        modalBody.replaceChildren();
        previouslyFocusedElement?.focus();
    }

    async function openDeleteModal(button) {
        if (deleteLoadController) {
            deleteLoadController.abort();
        }

        const controller = new AbortController();
        deleteLoadController = controller;
        previouslyFocusedElement = document.activeElement;
        modalTitle.textContent = "Confirm Deletion?";
        modalBody.textContent = "Loading...";
        modal.classList.add("open");
        modal.setAttribute("aria-hidden", "false");
        modalCloseButton.focus();

        try {
            const response = await fetch(taskUrl(button.dataset.deleteTaskId, "/delete"), {
                headers: {
                    Accept: "text/html",
                    "X-Requested-With": "XMLHttpRequest",
                },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Confirmation request failed with status ${response.status}`);
            }

            const confirmationHtml = await response.text();

            if (deleteLoadController === controller) {
                modalBody.innerHTML = confirmationHtml;
            }
        } catch (error) {
            if (error.name === "AbortError") {
                return;
            }

            console.error(error);
            modalBody.textContent = "Failed to load content. Please try again.";
        }
    }

    async function confirmDelete(form, button) {
        const taskId = form.dataset.taskId;
        const originalButtonText = button.textContent;
        const token = form.querySelector('input[name="_token"]').value;

        button.disabled = true;
        button.textContent = "Deleting...";

        try {
            const response = await fetch(form.action, {
                method: "DELETE",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
            });

            if (!response.ok) {
                throw new Error(`Delete request failed with status ${response.status}`);
            }

            const deleteButton = Array.from(
                taskList.querySelectorAll("[data-delete-task-id]"),
            ).find((candidate) => candidate.dataset.deleteTaskId === taskId);

            deleteButton?.closest("tr")?.remove();

            if (!tableBody.querySelector("[data-task-row]")) {
                renderTable([]);
            }

            await searchTasks(currentPage);
            closeModal();
        } catch (error) {
            console.error(error);
            window.alert("Could not delete the task. Please try again.");
        } finally {
            button.disabled = false;
            button.textContent = originalButtonText;
        }
    }

    searchInput.addEventListener("input", () => {
        window.clearTimeout(searchTimeoutId);

        if (searchController) {
            searchController.abort();
        }

        searchTimeoutId = window.setTimeout(() => searchTasks(1), 300);
    });

    taskList.addEventListener("click", (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const pageLink = event.target.closest("[data-page]");

        if (pageLink && taskList.contains(pageLink)) {
            event.preventDefault();

            if (pageLink.getAttribute("aria-disabled") === "true") {
                return;
            }

            const page = Number(pageLink.dataset.page);

            if (Number.isInteger(page) && page > 0) {
                searchTasks(page);
            }

            return;
        }

        const button = event.target.closest("[data-delete-task-id]");

        if (button && taskList.contains(button)) {
            openDeleteModal(button);
        }
    });

    modalBody.addEventListener("submit", (event) => {
        if (!(event.target instanceof HTMLFormElement) || event.target.id !== "delete-confirmation") {
            return;
        }

        event.preventDefault();

        const button = event.target.querySelector("#delete-button");

        if (button) {
            confirmDelete(event.target, button);
        }
    });

    document.addEventListener("click", (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.closest(".modal-close, [data-modal-close]") || event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal.classList.contains("open")) {
            closeModal();
        }
    });
}
