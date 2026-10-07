# WrenchOS frontend

Vue-интерфейс WrenchOS. Полное описание возможностей и запуска — в [основном README](../README.md).

```sh
npm ci
npm run dev -- --host 127.0.0.1
```

Запросы `/api` и `/sanctum` проксируются на backend, порт 8000. Отдельный `.env` для локального запуска не требуется.

```sh
npm test
npx eslint .
npx oxlint .
npm run build
```
