document.addEventListener('DOMContentLoaded', function() {
    const eventsContainer = document.getElementById('eventsContainer');
    const eventForm = document.getElementById('eventForm');
    const eventDataForm = document.getElementById('eventDataForm');
    const showFormBtn = document.getElementById('showFormBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const formTitle = document.getElementById('formTitle');
    
    let editingId = null;

    // Загрузка всех мероприятий при загрузке страницы
    loadEvents();

    // Показать форму для добавления нового мероприятия
    showFormBtn.addEventListener('click', function() {
        resetForm();
        formTitle.textContent = 'Добавить новое мероприятие';
        eventForm.classList.remove('hidden');
        editingId = null;
    });

    // Отмена действия в форме
    cancelBtn.addEventListener('click', function() {
        eventForm.classList.add('hidden');
        resetForm();
    });

    // Отправка формы
    eventDataForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            title: document.getElementById('title').value,
            description: document.getElementById('description').value,
            date_event: document.getElementById('date_event').value,
            location: document.getElementById('location').value,
            image_url: document.getElementById('image_url').value || null
        };

        if (editingId) {
            updateEvent(editingId, formData);
        } else {
            addEvent(formData);
        }
    });

    // Функция для загрузки всех мероприятий
    function loadEvents() {
        eventsContainer.innerHTML = '<div class="loading">Загрузка мероприятий...</div>';
        
        fetch('../backend/index.php/events')
            .then(response => response.json())
            .then(events => {
                eventsContainer.innerHTML = '';
                
                if (events.length === 0) {
                    eventsContainer.innerHTML = '<p class="no-events">Нет запланированных мероприятий</p>';
                    return;
                }
                
                events.forEach(event => {
                    const eventCard = createEventCard(event);
                    eventsContainer.appendChild(eventCard);
                });
            })
            .catch(error => {
                console.error('Ошибка при загрузке мероприятий:', error);
                eventsContainer.innerHTML = '<div class="error">Ошибка при загрузке мероприятий</div>';
            });
    }

    // Функция для создания карточки мероприятия
    function createEventCard(event) {
        const eventCard = document.createElement('div');
        eventCard.className = 'event-card';
        eventCard.dataset.id = event.id;

        // Форматирование даты
        const eventDate = new Date(event.date_event);
        const formattedDate = eventDate.toLocaleString('ru-RU', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        eventCard.innerHTML = `
            <div class="event-actions">
                <button class="edit-btn" onclick="editEvent(${event.id})">Изменить</button>
                <button class="delete-btn" onclick="deleteEvent(${event.id})">Удалить</button>
            </div>
            ${event.image_url ? `<img src="${event.image_url}" alt="${event.title}" class="image">` : ''}
            <h3>${event.title}</h3>
            <div class="date">${formattedDate}</div>
            <div class="location">Место: ${event.location}</div>
            <div class="description">${event.description}</div>
        `;

        return eventCard;
    }

    // Функция для добавления нового мероприятия
    function addEvent(data) {
        fetch('../backend/index.php/events', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.message) {
                alert(result.message);
                eventForm.classList.add('hidden');
                resetForm();
                loadEvents();
            } else {
                alert('Ошибка при добавлении мероприятия: ' + (result.error || 'Неизвестная ошибка'));
            }
        })
        .catch(error => {
            console.error('Ошибка при добавлении мероприятия:', error);
            alert('Ошибка при добавлении мероприятия');
        });
    }

    // Функция для обновления мероприятия
    function updateEvent(id, data) {
        fetch(`../backend/index.php/events/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.message) {
                alert(result.message);
                eventForm.classList.add('hidden');
                resetForm();
                loadEvents();
            } else {
                alert('Ошибка при обновлении мероприятия: ' + (result.error || 'Неизвестная ошибка'));
            }
        })
        .catch(error => {
            console.error('Ошибка при обновлении мероприятия:', error);
            alert('Ошибка при обновлении мероприятия');
        });
    }

    // Функция для удаления мероприятия
    window.deleteEvent = function(id) {
        if (confirm('Вы уверены, что хотите удалить это мероприятие?')) {
            fetch(`../backend/index.php/events/${id}`, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(result => {
                if (result.message) {
                    alert(result.message);
                    loadEvents();
                } else {
                    alert('Ошибка при удалении мероприятия: ' + (result.error || 'Неизвестная ошибка'));
                }
            })
            .catch(error => {
                console.error('Ошибка при удалении мероприятия:', error);
                alert('Ошибка при удалении мероприятия');
            });
        }
    };

    // Функция для редактирования мероприятия
    window.editEvent = function(id) {
        fetch(`../backend/index.php/events/${id}`)
            .then(response => response.json())
            .then(event => {
                document.getElementById('eventId').value = event.id;
                document.getElementById('title').value = event.title;
                document.getElementById('description').value = event.description;
                
                // Преобразование даты в формат, подходящий для datetime-local
                const eventDate = new Date(event.date_event);
                const formattedDateTime = eventDate.toISOString().slice(0, 16);
                
                document.getElementById('date_event').value = formattedDateTime;
                document.getElementById('location').value = event.location;
                document.getElementById('image_url').value = event.image_url || '';
                
                formTitle.textContent = 'Редактировать мероприятие';
                eventForm.classList.remove('hidden');
                editingId = id;
            })
            .catch(error => {
                console.error('Ошибка при загрузке мероприятия для редактирования:', error);
                alert('Ошибка при загрузке мероприятия для редактирования');
            });
    };

    // Сброс формы
    function resetForm() {
        eventDataForm.reset();
        document.getElementById('eventId').value = '';
    }
});