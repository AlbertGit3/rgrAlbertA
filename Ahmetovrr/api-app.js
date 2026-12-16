document.addEventListener("DOMContentLoaded", function () {

    const apiUrl = "api-news.php";
    const status = document.querySelector("#api-status");
    const list = document.querySelector("#api-list");
    const loadButton = document.querySelector("#load-news");
    const addForm = document.querySelector("#add-news-form");

    const csrfToken = addForm.querySelector('input[name="csrf"]').value;

    async function sendRequest(url, options = {}) {
        const response = await fetch(url, options);
        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error("Сервер вернул некорректный JSON.");
        }
        if (!response.ok || result.success !== true) {
            const message = result.error?.message || "Не удалось выполнить запрос.";
            throw new Error(message);
        }
        return result;
    }

    function showStatus(message) {
        status.textContent = message;
    }

    function renderNews(news) {
        list.replaceChildren();
        if (news.length === 0) {
            const emptyMessage = document.createElement("p");
            emptyMessage.textContent = "Список новостей пуст.";
            list.append(emptyMessage);
            return;
        }
        news.forEach(function (item) {
            const article = document.createElement("article");
            article.className = "card";

            const sport = document.createElement("span");
            sport.className = "tag";
            sport.textContent = item.sport;

            const title = document.createElement("h2");
            title.textContent = item.title;

            const date = document.createElement("p");
            date.className = "meta";
            date.textContent = item.created_at;

            const content = document.createElement("p");
            content.textContent = item.content;

            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.textContent = "Удалить";
            deleteButton.addEventListener("click", function () {
                deleteNews(item.id);
            });

            article.append(sport, title, date, content, deleteButton);
            list.append(article);
        });
    }

    async function loadNews() {
        showStatus("Загрузка новостей...");
        loadButton.disabled = true;
        try {
            const result = await sendRequest(apiUrl);
            renderNews(result.data);
            showStatus("Новости успешно загружены. Всего записей: " + result.count);
        } catch (error) {
            showStatus("Ошибка: " + error.message);
        } finally {
            loadButton.disabled = false;
        }
    }

    addForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        const submitButton = addForm.querySelector('button[type="submit"]');
        const formData = new FormData(addForm);
        formData.append("action", "create");
        submitButton.disabled = true;
        showStatus("Добавление записи...");
        try {
            const result = await sendRequest(apiUrl, {
                method: "POST",
                body: formData
            });
            showStatus(result.message);
            addForm.reset();
            await loadNews();
        } catch (error) {
            showStatus("Ошибка: " + error.message);
        } finally {
            submitButton.disabled = false;
        }
    });

    async function deleteNews(id) {
        const confirmed = confirm("Вы действительно хотите удалить эту запись?");
        if (!confirmed) return;
        const formData = new FormData();
        formData.append("action", "delete");
        formData.append("id", id);
        formData.append("csrf", csrfToken);
        showStatus("Удаление записи...");
        try {
            const result = await sendRequest(apiUrl, {
                method: "POST",
                body: formData
            });
            showStatus(result.message);
            await loadNews();
        } catch (error) {
            showStatus("Ошибка: " + error.message);
        }
    }

    loadButton.addEventListener("click", loadNews);
    loadNews();
});