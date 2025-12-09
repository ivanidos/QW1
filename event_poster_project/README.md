# Афиша мероприятий

Проект веб-приложения для отображения афиши мероприятий с возможностью добавления, редактирования и удаления событий.

## Структура проекта

```
event_poster_project/
├── backend/                 # Бэкенд приложения (PHP)
│   ├── config/              # Конфигурационные файлы
│   ├── controllers/         # Контроллеры
│   ├── models/              # Модели данных
│   ├── routes/              # Роутинг
│   └── index.php            # Главная точка входа
├── frontend/                # Фронтенд приложения
│   ├── css/                 # Стили
│   ├── js/                  # JavaScript файлы
│   ├── images/              # Изображения
│   └── index.html           # Главная страница
└── database/                # Файлы базы данных (если используется SQLite)
```

## Технологии

- Backend: PHP 8+
- Frontend: HTML, CSS, JavaScript
- Database: MySQL или SQLite
- Server: Apache или Nginx