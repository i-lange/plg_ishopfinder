# AGENTS.md

## Назначение проекта

`plg_ishopfinder` - устанавливаемое расширение, плагин для CMS Joomla 6. Плагин позволяет компоненту поиска проиндексировать товары из каталога com_ishop.



## Связанные проекты и расширения
Данный плагин разрабатывается для интернет-магазина на Joomla.
Собранный production-ready проект это magazin-gefest-new.local, он доступен:
- в окружении Windows путь к директории проекта: "c:\OSPanel\home\magazin-gefest-new.local\"
- в окружении WSL путь к директории проекта: "mnt/c/OSPanel/home/magazin-gefest-new.local"
- на локальном сервере (сервер всегда запущен по-умолчанию) панель администратора доступна по адресу: https://magazin-gefest-new.local/administrator/
- на локальном сервере (сервер всегда запущен по-умолчанию) фронтенд сайта доступен по адресу: https://magazin-gefest-new.local

Расширения, которые работают вместе в рамках magazin-gefest-new.local:
- com_ishop (в окружении Windows путь "c:\OSPanel\home\com_ishop\") это компонент Joomla непосредственно интернет-магазина.
- com_ishopintegro (в окружении Windows путь "c:\OSPanel\home\com_ishopintegro\") это компонент Joomla для интернет-магазина com_ishop со сторонними сервисами, для обмена данными.
- mod_ishop_cart (в окружении Windows путь "c:\OSPanel\home\mod_ishop_cart\") это модуль Joomla для реализации функций корзины пользователя.
- mod_ishop_compare (в окружении Windows путь "c:\OSPanel\home\mod_ishop_compare\") это модуль Joomla для реализации функций сравнения товаров.
- mod_ishop_filter (в окружении Windows путь "c:\OSPanel\home\mod_ishop_filter\") это модуль Joomla для реализации фильтрации товаров в категории по параметрам.
- mod_ishop_zone (в окружении Windows путь "c:\OSPanel\home\mod_ishop_zone\") это модуль Joomla для реализации выбора подходящей зоны доставки (местоположения) пользователем.
- plg_ishopfinder (в окружении Windows путь "c:\OSPanel\home\plg_ishopfinder\") это плагин Joomla для индексации товаров в штатном поиск CMS Joomla.
- plg_ishopintegrocron (в окружении Windows путь "c:\OSPanel\home\plg_ishopintegrocron\") это плагин Joomla для запуска некоторых методов com_ishopintegro из планировщика задач CMS Joomla.
- tpl_itheme (в окружении Windows путь "c:\OSPanel\home\tpl_itheme\") это шаблон Joomla который используется на всей клиентской части сайта
- plg_ithemecsscompiler (в окружении Windows путь "c:\OSPanel\home\plg_ithemecsscompiler\") это плагин Joomla который добавляет в шаблон tpl_itheme возможность компилировать стили прямо из административной панели Joomla

При внесении изменений в проект нужно держать во внимании данный контекст. Все эти расширения дополняют друг друга и имеют некоторые зависимости одно от другого!

## Официальный контекст Joomla 6

При изменениях сверяйтесь с официальной документацией Joomla, особенно:

- Getting Started: https://manual.joomla.org/docs/get-started/
- Technical Requirements: https://manual.joomla.org/docs/get-started/technical-requirements/
- Templates: https://manual.joomla.org/docs/building-extensions/templates/
- Template Details File: https://manual.joomla.org/docs/building-extensions/templates/template-details-file/
- How Plugins Work: https://manual.joomla.org/docs/building-extensions/plugins/how-plugins-work/
- Web Asset Manager: https://manual.joomla.org/docs/general-concepts/web-asset-manager/


## Стек и окружение

- Joomla CMS 6.x, `method="upgrade"`.
- PHP 8.3+; для Joomla 6.x ориентируйтесь на актуальные требования официальной документации.
- Для вывода html по-умолчанию используются подходы Bootstrap 5.3.

## Команды

- `pnpm install` - установить JS-зависимости по `pnpm-lock.yaml`.
- `pnpm test` - сейчас заглушка `No automated tests yet`.
- `pnpm zip` - `pnpm build` и создание установочного архива `tpl_itheme-{version}.zip`.

## Проверка перед сдачей

Минимальный набор:

- `pnpm build`
- `pnpm test`
- `pnpm zip`

Если Node.js недоступен, явно сообщите, что команды не запускались из-за окружения. 
Для функциональной проверки установите zip в Joomla 6 по адресу https://magazin-gefest-new.local/administrator/index.php?option=com_installer&view=install и проверьте как минимум главную, категорию, карточку товара, корзину, checkout, поиск, логин, 403/404 и offline page.

## Ограничения и известные состояния

- Это не полный сайт Joomla, а только плагин, устанавливаемый как расширение. Корневые PHP-файлы нельзя полноценно запускать вне Joomla application context.
- Автоматических тестов пока нет; `pnpm test` является заглушкой.
