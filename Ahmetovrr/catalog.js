document.addEventListener("DOMContentLoaded", function () {

    // Получаем карточки новостей
    const cards = document.querySelectorAll(".card");

    // Получаем элементы управления
    const visibleCount = document.querySelector("#visible-count");
    const toggleButton = document.querySelector("#toggle-descriptions");

    // Находим все краткие описания
    const descriptions = document.querySelectorAll(".card-description");

    // Проверяем, существуют ли необходимые элементы
    if (!visibleCount || !toggleButton) {
        return;
    }

    // Подсчитываем количество видимых карточек
    function updateVisibleCount() {

        let count = 0;

        cards.forEach(function (card) {

            const isVisible =
                !card.hidden &&
                getComputedStyle(card).display !== "none" &&
                getComputedStyle(card).visibility !== "hidden";

            if (isVisible) {
                count++;
            }
        });

        // Выводим результат через textContent
        visibleCount.textContent = count;
    }

    // Состояние отображения описаний
    let descriptionsVisible = true;

    // Обработчик нажатия кнопки
    toggleButton.addEventListener("click", function () {

        descriptionsVisible = !descriptionsVisible;

        descriptions.forEach(function (description) {
            description.hidden = !descriptionsVisible;
        });

        // Меняем подпись кнопки
        if (descriptionsVisible) {
            toggleButton.textContent = "Скрыть описания";
        } else {
            toggleButton.textContent = "Показать описания";
        }
    });

    // Первоначальный подсчёт карточек
    updateVisibleCount();

});