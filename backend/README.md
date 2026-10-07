# WrenchOS backend

Laravel API для WrenchOS. Установка, роли, создание администратора, миграции, резервные копии и развёртывание описаны в [основном README](../README.md).

```sh
composer install
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Создать администратора: `php artisan wrench:admin admin@example.com`.

Проверки: `php artisan test --compact`.
