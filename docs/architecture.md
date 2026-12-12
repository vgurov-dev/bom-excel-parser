# Устройство стенда: bom-excel-parser

> Разбор оптовых спецификаций (BOM) из Excel и CSV: нормализация артикулов, сопоставление с каталогом и подбор аналогов.

## 1. Цель

Превратить грязную оптовую спецификацию (Excel, CSV, разные кодировки и заголовки) в размеченный список строк со статусами и кандидатами, понятный менеджеру и пригодный для выгрузки.

## 2. Состав

Сервисы docker compose: `app`, `worker`, `postgres (pg_trgm)`, `redis`, `manticore (profile)`, `node`.

Каталоги приложения:

- `app/Bom`
- `app/Actions`
- `app/Jobs`
- `resources/js/Pages` (Bom/Upload, Bom/Columns, Bom/Result)
- `tests/Fixtures` (синтетические файлы)

## 3. Схема данных

```text
catalog_items(id, sku, sku_norm, name, brand_code, category_code, specs jsonb, price numeric(12,2), stock_qty int)
      sku: GT-######; GIN(sku_norm gin_trgm_ops); GIN(name gin_trgm_ops)
catalog_aliases(id, item_id, alias, alias_norm)                  GIN(alias_norm gin_trgm_ops)
bom_uploads(id, filename, size_bytes, sheet, encoding, delimiter, header_row, column_map jsonb,
            status, rows_total, rows_matched, rows_ambiguous, rows_unmatched, created_at)
      status: uploaded | parsing | parsed | failed
bom_lines(id, upload_id, row_no, raw jsonb, sku_raw, sku_norm, name_raw, qty, unit,
          match_status, matched_item_id, score numeric(4,3), candidates jsonb)
      match_status: matched | ambiguous | unmatched; unique(upload_id, row_no)
      candidates: [{item_id, sku, score, reason}] (до 5 штук)
catalog_analogs(item_id, analog_item_id, specs_matched, specs_total)   PK(item_id, analog_item_id)
```

## 4. Индексы, очереди и инфраструктура

- Правило сопоставления: точное совпадение `sku_norm` или `alias_norm` даёт `matched` (score 1.0); иначе кандидаты по триграммам, порог 0.55; если у лучшего кандидата отрыв от второго меньше 0.1, статус `ambiguous`; кандидатов нет, статус `unmatched`.
- Файл до 10 МБ и до 20 000 строк; большие файлы разбираются заданием в очереди `bom`, прогресс читается опросом.
- Интерфейс `CatalogMatcher` с двумя реализациями: `PgTrgmMatcher` (по умолчанию) и `ManticoreMatcher` (профиль compose `manticore`).
- Сервисы docker compose: `app`, `worker`, `postgres`, `redis`, `manticore` (профиль), `node`.

## 5. Основные сценарии

1. Загрузка `.xlsx`, `.xls` и `.csv`: автоопределение кодировки (UTF-8, Windows-1251) и разделителя, выбор листа.
2. Сопоставление колонок: распознавание заголовков по синонимам («Артикул», «Наименование», «Кол-во», «Ед.») и ручная правка.
3. Нормализация артикулов: регистр, пробелы и дефисы, префиксы, кириллические двойники латинских букв.
4. Статусы строк `matched`, `ambiguous`, `unmatched` с кандидатами и оценкой близости.
5. Подбор аналогов по совпадению параметров, оценка «k из n».
6. Экспорт результата в Excel: цветовая разметка статусов, лист со сводкой.

## 6. Критерии приёмки

- AC-1. Один и тот же состав строк в `.xlsx`, `.csv` UTF-8 и `.csv` Windows-1251 даёт одинаковые результаты.
- AC-2. Артикулы `gt-000123`, `GT 000123` и `ГТ–000123` нормализуются в одно значение и дают `matched`.
- AC-3. Строка с двумя близкими кандидатами получает `ambiguous` и список кандидатов, строка без кандидатов получает `unmatched`.
- AC-4. Файл с пустыми строками, объединёнными ячейками и лишней шапкой разбирается; нераспознанные колонки показываются пользователю.
- AC-5. Файл больше лимита или неподдерживаемого формата отклоняется с понятной ошибкой, без падения.
- AC-6. Счётчики загрузки сходятся: `matched + ambiguous + unmatched = rows_total`.
- AC-7. Экспорт содержит все строки, статус, найденный артикул, кандидатов и лист «Сводка» с теми же счётчиками.
- AC-8. Подбор аналогов возвращает позиции той же категории с `specs_matched` и `specs_total`.

Результаты проверки критериев записываются сюда после этапа 4 (таблица «критерий, результат, дата»).

## 7. Экраны и формы

- `/bom`: загрузка (перетаскивание файла), выбор листа, предпросмотр первых 20 строк.
- Шаг «Колонки»: сопоставление заголовков, подсказки, кнопка «Разобрать».
- `/bom/{id}`: итоговая панель по статусам, таблица строк с фильтром по статусу, подробности строки (кандидаты, аналоги), кнопка «Выгрузить в Excel».
- Состояния: пустой файл, неверный формат, превышение лимита, идёт разбор, ошибка разбора.

Для всех экранов: состояния empty, loading, error, long; брейкпоинт 600 px; тексты нейтральные.

## Токены бренда P7 (gurov.tech)

Источник: дизайн-система стендов gurov.tech. Использовать только эти значения, новых цветов не добавлять.

| Токен | Значение | Назначение |
|---|---|---|
| `--gt-pine` | `#1D3A2D` | основной цвет: шапка, основные кнопки, статус «выполнено» |
| `--gt-brass` | `#A07C34` | акцент: фокус, выбранный элемент, текущий шаг |
| `--gt-brass-text` | `#8B6A28` | brass для текста и тонких линий на светлом фоне |
| `--gt-surface` | `#F2F4F3` | поверхность карточек, форм и блоков |
| `--gt-line` | `#DCE0DE` | границы и разделители |
| `--gt-error` | `#D1451B` | ошибки |
| `--gt-warning` | `#8A6A00` | предупреждения |
| `--gt-veil` | `rgba(22,32,27,.46)` | вуаль под модальными окнами |

Шрифты: IBM Plex Sans 400 и 600, IBM Plex Mono 400 для артикулов и кодов. Радиусы 4 px (карточки, поля) и 2 px (бейджи, метки). Тени не используются. Брейкпоинт 600 px.

```css
:root {
  --gt-pine: #1D3A2D;
  --gt-brass: #A07C34;
  --gt-brass-text: #8B6A28;
  --gt-surface: #F2F4F3;
  --gt-line: #DCE0DE;
  --gt-error: #D1451B;
  --gt-warning: #8A6A00;
  --gt-veil: rgba(22, 32, 27, .46);
  --gt-radius: 4px;
  --gt-radius-sm: 2px;
  --gt-font: 'IBM Plex Sans', system-ui, sans-serif;
  --gt-font-mono: 'IBM Plex Mono', ui-monospace, monospace;
}
```

Применение в этом репозитории: Статусы строк: `matched` в pine, `ambiguous` в `--gt-warning`, `unmatched` в `--gt-error`, выбранная строка с акцентом brass; таблицы с границей `--gt-line` и без теней. Тот же набор цветов используется в Excel-экспорте.

Контраст текста и интерактивных элементов не ниже WCAG AA; состояние фокуса видно без цвета (контур 2 px).

## 8. Ограничения

- Данные только синтетические (артикулы `GT-######`, марки А/Б/В, покупатель «ООО «Демо-Опт»», учётки `@demo.gurov.tech`).
- Секреты не хранятся в репозитории; `.env.example` содержит плейсхолдеры.
- Демонстрационные стенды работают без индексации поисковиками: `X-Robots-Tag: noindex, nofollow` и `robots.txt` с `Disallow: /`.
